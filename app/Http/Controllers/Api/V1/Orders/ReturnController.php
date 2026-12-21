<?php

namespace App\Http\Controllers\Api\V1\Orders;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentIntent;
use App\Models\SellerOrder;
use App\Services\Checkout\CheckoutPricing;
use App\Services\Checkout\OrderAdjustments;
use App\Services\Payments\RazorpayGateway;
use App\Services\Payments\RazorpayPayments;
use App\Services\Payments\RazorpayWebhooks;
use App\Support\Api\ApiResponse;
use App\Support\ReturnReasons;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ReturnController extends Controller
{
    public function __construct(private OrderAdjustments $adjustments) {}

    private function admin(Request $request): bool
    {
        return $request->user()->hasRole('super_admin') || $request->user()->hasRole('operations_admin');
    }

    /** @return array<int,int> */
    private function sellers(Request $request): array
    {
        $ids = $request->user()->managedOrderAccounts();
        abort_unless($ids || $request->user()->hasPermissionTo('orders.manage'), 403);

        return $ids;
    }

    public function collectCod(Request $request, SellerOrder $sellerOrder): JsonResponse
    {
        $data = $request->validate(['reference' => ['required', 'alpha_dash:ascii', 'max:100', 'unique:cod_collections,reference'], 'amount' => ['required', 'string', 'regex:/^\\d{1,10}\\.\\d{2}$/D']]);
        DB::transaction(function () use ($request, $sellerOrder, $data): void {
            $order = Order::lockForUpdate()->findOrFail($sellerOrder->order_id);
            $group = SellerOrder::lockForUpdate()->findOrFail($sellerOrder->id);
            abort_unless($order->payment_method === 'cod' && $order->payment_status === 'pending' && $group->status === 'delivered', 409);
            $this->adjustments->describe($order);
            $due = $order->sellerOrders->find($group->id)->collection_due;
            abort_unless(! $order->pricing_review_required && $due === $data['amount'] && $due !== '0.00', 409, 'Reported collection does not match the remaining amount.');
            DB::table('cod_collections')->insert(['seller_order_id' => $group->id, 'actor_id' => $request->user()->id,
                'reference' => $data['reference'], 'amount_minor' => CheckoutPricing::minor($due), 'created_at' => now()]);
            if ($due === $order->collection_due) {
                Order::whereKey($order->id)->update(['payment_status' => 'paid']);
            }
        }, 3);

        return ApiResponse::success(['recorded' => true], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $admin = $this->admin($request);
        $query = DB::table('order_adjustments as a')->join('seller_orders as s', 's.id', '=', 'a.seller_order_id')
            ->select('a.id', 'a.kind', 'a.status', 'a.amount_minor', 'a.lines', 'a.created_at', 's.seller_order_number', 'a.seller_order_id')
            ->selectRaw('a.evidence IS NOT NULL AS has_evidence, a.payment_intent_id IS NOT NULL AS prepaid')
            ->where(function ($query): void {
                $query->where('a.kind', 'return')->orWhereNotNull('a.payment_intent_id');
            });
        if (! $admin) {
            $query->whereIn('s.seller_account_id', $this->sellers($request));
        }
        $page = $query->latest('a.id')->paginate(20);
        $events = DB::table('adjustment_events')->whereIn('order_adjustment_id', $page->pluck('id'))->orderBy('id')->get(['order_adjustment_id', 'status', 'reason', 'created_at'])->groupBy('order_adjustment_id');
        $items = OrderItem::whereIn('seller_order_id', $page->pluck('seller_order_id'))->get()->keyBy('id');
        $collections = DB::table('cod_collections')->whereIn('seller_order_id', $page->pluck('seller_order_id'))->get()->keyBy('seller_order_id');
        $submissions = $admin ? DB::table('refund_submissions')->whereIn('order_adjustment_id', $page->pluck('id'))->get(['order_adjustment_id', 'status', 'provider_reference'])->keyBy('order_adjustment_id') : collect();
        foreach ($page as $row) {
            $row->submission = $submissions->get($row->id);
            $row->can_submit_test_refund = $admin && $row->prepaid && $row->status === 'approved' && ! $row->submission && config('razorpay.submit_test_refunds') && app(RazorpayGateway::class)->available();
            $row->collected = $row->prepaid || $collections->has($row->seller_order_id);
            $row->history = $events->get($row->id);
            $row->lines = collect(json_decode($row->lines, true))->map(fn (array $line, int $id): array => ['name' => $items[$id]->product_name, 'quantity' => $line['quantity']])->values();
        }

        return ApiResponse::success(['admin' => $admin, 'requests' => $page])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, OrderItem $item): JsonResponse
    {
        $actor = $request->user()->id;
        abort_unless($item->sellerOrder->order->user_id === $actor, 404);
        $reasons = ReturnReasons::active();
        $code = $request->validate(['reason_code' => ['sometimes', 'required', 'string', Rule::in(array_keys($reasons))]])['reason_code'] ?? null;
        $required = $code === null || $reasons[$code]['details'];
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:1000'], 'reason' => [$required ? 'required' : 'nullable', 'string', $code ? 'max:450' : 'max:500'],
            'evidence' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:4096', 'dimensions:max_width=5000,max_height=5000']]);
        if ($code !== null) {
            $data['reason'] = '['.$code.'] '.$reasons[$code]['label'].($request->filled('reason') ? ' - '.$data['reason'] : '');
        }
        $path = $request->file('evidence')?->store('returns', 'local');
        abort_if($path === false, 503, 'Evidence could not be stored.');
        try {
            $id = DB::transaction(function () use ($item, $actor, $data, $path): int {
                $order = Order::where('user_id', $actor)->lockForUpdate()->findOrFail($item->sellerOrder->order_id);
                $group = $order->sellerOrders()->lockForUpdate()->findOrFail($item->seller_order_id);
                abort_unless($this->adjustments->returnDeadline($group, $item)?->isFuture(), 409, 'This item is outside its return policy.');

                return $this->adjustments->open($order, $group, [$item->id => $data['quantity']], $actor, $data['reason'], 'return', $path);
            }, 3);
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return ApiResponse::success(['id' => $id, 'status' => 'requested'], 201);
    }

    public function evidence(Request $request, int $adjustment): StreamedResponse
    {
        $row = DB::table('order_adjustments')->whereNotNull('evidence')->find($adjustment);
        abort_unless($row, 404);
        if ($row->requested_by !== $request->user()->id && ! $this->admin($request)) {
            abort_unless(SellerOrder::whereIn('seller_account_id', $this->sellers($request))->whereKey($row->seller_order_id)->exists(), 404);
        }

        return Storage::disk('local')->download($row->evidence, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function submitTestRefund(Request $request, int $adjustment, RazorpayGateway $gateway): JsonResponse
    {
        abort_unless(config('razorpay.submit_test_refunds') && $gateway->available(), 503, 'Test refunds are disabled.');
        [$intent,$amount,$key] = DB::transaction(function () use ($request, $adjustment): array {
            $row = DB::table('order_adjustments')->lockForUpdate()->find($adjustment);
            abort_unless($row && $row->status === 'approved' && $row->payment_intent_id && ! $row->refund_reference && $row->amount_minor > 0, 409);
            $group = SellerOrder::findOrFail($row->seller_order_id);
            abort_if($group->sellerAccount->users()->whereKey($request->user()->id)->exists() || $request->user()->id === $row->requested_by, 403);
            $intent = PaymentIntent::where('order_id', $group->order_id)->lockForUpdate()->findOrFail($row->payment_intent_id);
            abort_unless($intent->captured_at && $intent->environment === 'test' && $intent->currency === 'INR' && RazorpayPayments::providerId($intent->provider_payment_id, 'pay'), 409);
            abort_if(DB::table('refund_submissions')->where('order_adjustment_id', $row->id)->exists(), 409, 'Check the existing submission before reconciling.');
            $prior = $intent->transactions()->where('transaction_type', 'refund')->whereIn('status', ['pending', 'processed'])->get();
            $known = DB::table('order_adjustments')->where('payment_intent_id', $intent->id)->where('status', 'refunded')->pluck('amount_minor', 'refund_reference');
            abort_if($known->count() !== $prior->count() || $prior->contains(fn ($tx): bool => $tx->status !== 'processed' || $known->get($tx->provider_transaction_id) !== CheckoutPricing::minor((string) $tx->amount)) || $known->sum() + $row->amount_minor > $intent->amount_minor, 409, 'Capture or previous refunds need reconciliation.');
            $key = (string) Str::uuid();
            DB::table('refund_submissions')->insert(['actor_id' => $request->user()->id, 'order_adjustment_id' => $row->id, 'amount_minor' => $row->amount_minor, 'request_key' => $key, 'status' => 'submitting', 'created_at' => now(), 'updated_at' => now()]);

            return [$intent, $row->amount_minor, $key];
        }, 3);
        $submission = DB::table('refund_submissions')->where('request_key', $key);
        try {
            $result = $gateway->submitTestRefund($intent, $amount, $key);
            abort_unless(RazorpayPayments::providerId($result['id'] ?? null, 'rfnd') && ($result['payment_id'] ?? null) === $intent->provider_payment_id && ($result['amount'] ?? null) === $amount && ($result['currency'] ?? null) === 'INR' && in_array($result['status'] ?? null, ['pending', 'processed', 'failed'], true), 409, 'Refund response requires review.');
            $submission->update(['provider_reference' => $result['id'], 'status' => $result['status'], 'updated_at' => now()]);
        } catch (Throwable $error) {
            $submission->update(['status' => 'review', 'updated_at' => now()]);
            throw $error;
        }

        return ApiResponse::success(['reference' => $result['id'], 'status' => $result['status']], 201);
    }

    public function update(Request $request, int $adjustment, RazorpayGateway $gateway, RazorpayWebhooks $webhooks): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:accepted,declined,received,refund_pending,approved,refunded'],
            'reason' => ['required', 'string', 'max:500'], 'restock' => ['sometimes', 'boolean'],
            'reference' => ['required_if:status,refunded', 'string', 'max:100', 'alpha_dash:ascii']]);
        $actor = $request->user()->id;
        $admin = $this->admin($request);
        $row = DB::table('order_adjustments')->find($adjustment);
        abort_unless($row, 404);
        $group = SellerOrder::findOrFail($row->seller_order_id);
        if (! $admin) {
            abort_unless(in_array($group->seller_account_id, $this->sellers($request), true), 404);
        }
        $next = $data['status'];
        $reference = $data['reference'] ?? null;
        $refund = null;
        if ($next === 'refunded') {
            abort_unless($admin, 403);
            abort_unless($row->status === 'approved', 409);
            if ($row->payment_intent_id) {
                abort_unless(RazorpayPayments::providerId($reference, 'rfnd'), 422);
                $refund = $gateway->refund($reference);
            }
        }
        $next = DB::transaction(function () use ($adjustment, $data, $admin, $group, $actor, $next, $reference, $refund, $webhooks): string {
            $order = Order::lockForUpdate()->findOrFail($group->order_id);
            $locked = SellerOrder::lockForUpdate()->findOrFail($group->id);
            $row = DB::table('order_adjustments')->lockForUpdate()->find($adjustment);
            $allowed = match ($row->status) {
                'requested' => $row->kind === 'return' ? ['accepted', 'declined'] : [],
                'accepted' => ['received'],
                'received' => ['refund_pending', 'declined'],
                'refund_pending' => ['approved', 'declined'],
                'approved' => ['refunded'],
                default => [],
            };
            abort_unless(in_array($next, $allowed, true), 409, 'Invalid adjustment transition.');
            if (in_array($row->status, ['refund_pending', 'approved'], true)) {
                abort_unless($admin, 403);
                if ($row->status === 'refund_pending' && $next === 'declined') {
                    $next = 'refund_denied';
                }
            }
            if ($next === 'approved' && ! $row->payment_intent_id) {
                abort_unless(config('marketplace.cod.refunds') === 'manual' && DB::table('cod_collections')->where('seller_order_id', $group->id)->exists(), 409, 'Verified COD collection and manual refunds are required.');
            }
            if ($next === 'refunded') {
                $submitted = DB::table('refund_submissions')->where('order_adjustment_id', $adjustment)->lockForUpdate()->first();
                abort_if($submitted && ($submitted->status === 'submitting' || ($submitted->provider_reference && $submitted->provider_reference !== $reference)), 409, 'Review the submitted refund reference.');
                abort_if(DB::table('order_adjustments')->where('refund_reference', $reference)->exists(), 409);
                if ($row->payment_intent_id) {
                    $intent = PaymentIntent::where('order_id', $order->id)->lockForUpdate()->findOrFail($row->payment_intent_id);
                    abort_unless(($refund['payment_id'] ?? null) === $intent->provider_payment_id && ($refund['amount'] ?? null) === $row->amount_minor
                        && ($refund['status'] ?? null) === 'processed', 409, 'Refund does not match the approved amount.');
                    $webhooks->recordRefund($reference, $refund);
                    abort_unless($intent->transactions()->where('provider_transaction_id', $reference)->where('status', 'processed')->where('transaction_type', 'refund')->exists(), 409);
                } else {
                    abort_unless(config('marketplace.cod.refunds') === 'manual' && DB::table('cod_collections')->where('seller_order_id', $group->id)->exists(), 409);
                }
                if ($submitted) {
                    DB::table('refund_submissions')->where('id', $submitted->id)->update(['provider_reference' => $reference, 'status' => 'reconciled', 'updated_at' => now()]);
                }
                DB::table('order_adjustments')->where('id', $adjustment)->update(['refund_reference' => $reference]);
            }
            if ($next === 'refund_pending' && ($data['restock'] ?? false)) {
                foreach (json_decode($row->lines, true) as $id => $line) {
                    $item = $locked->items()->findOrFail($id);
                    $stock = InventoryItem::where('seller_offer_id', $item->seller_offer_id)->lockForUpdate()->firstOrFail();
                    $this->adjustments->restore($stock, $line['quantity'], $actor, $row->id, 'return_restore');
                }
            }
            $this->adjustments->record($adjustment, $actor, $next, $data['reason']);

            return $next;
        }, 3);

        return ApiResponse::success(['id' => $adjustment, 'status' => $next]);
    }
}
