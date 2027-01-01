<?php

namespace App\Http\Controllers\Api\V1\Orders;

use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\OrderHistoryRequest;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\SellerOrder;
use App\Services\Checkout\CheckoutPricing;
use App\Services\Checkout\HistoricalPricing;
use App\Services\Checkout\OrderAdjustments;
use App\Services\Checkout\ParcelTracking;
use App\Services\Checkout\Replacements;
use App\Services\OrderNotices;
use App\Support\Api\ApiResponse;
use App\Support\IsolatedSimulation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\HttpException;

class OrderController extends Controller
{
    public function __construct(private OrderAdjustments $adjustments) {}

    public function index(OrderHistoryRequest $request): JsonResponse
    {
        $orders = Order::where('user_id', $request->user()->id)->with('sellerOrders.items.variant.product.media');
        if ($request->filled('status')) {
            $orders->where('status', $request->validated('status'));
        }
        if ($request->filled('q')) {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $request->validated('q')).'%';
            $orders->where(function ($query) use ($pattern): void {
                $query->whereRaw("order_number LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('sellerOrders.items', fn ($items) => $items->whereRaw("product_name LIKE ? ESCAPE '!'", [$pattern]));
            });
        }

        $results = $orders->latest()->orderByDesc('id')->paginate(20)->appends($request->safe()->only(['q', 'status']));
        $this->attachProducts($results->items());

        return ApiResponse::success($results)->header('Cache-Control', 'private, no-store');
    }

    private function attachProducts(array $orders): void
    {
        $items = collect($orders)->pluck('sellerOrders')->collapse()->pluck('items')->collapse();
        $slugs = Product::storefrontQuery()->whereKey($items->pluck('variant.product_id')->filter()->unique()->all())->pluck('slug', 'id');
        foreach ($items as $item) {
            $slug = $slugs->get($item->variant?->product_id);
            $item->setAttribute('product_url', $slug ? route('storefront.product', $slug) : null);
            $item->setAttribute('thumbnail_url', $item->thumbnailUrl());
            $item->unsetRelation('variant');
        }
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 404);

        $order->load(['sellerOrders.items.variant.product.media', 'sellerOrders.shipments.items', 'histories',
            'paymentIntents:id,order_id,method,status,amount,currency,created_at,captured_at,provider_payment_id']);
        $this->attachProducts([$order]);
        $order->histories->each->setVisible(['seller_order_id', 'from_status', 'to_status', 'created_at']);
        $order->setAttribute('included_gst', $order->includedGst());
        $this->adjustments->describe($order);
        app(Replacements::class)->describe($order->sellerOrders, true);
        foreach ($order->sellerOrders as $group) {
            $group->setAttribute('can_cancel', ! $order->pricing_review_required && $this->canCancel($order, $group));
        }

        $order->setAttribute('customer_notes', DB::table('order_customer_notes')->where('order_id', $order->id)->latest('id')->get(['body', 'created_at']));

        return ApiResponse::success($order)->header('Cache-Control', 'private, no-store');
    }

    public function sellerIndex(Request $request, int $sellerAccount): JsonResponse
    {
        $this->assertSellerMember($request, $sellerAccount);

        $orders = SellerOrder::where('seller_account_id', $sellerAccount)->with(['items', 'order.sellerOrders.items'])->latest()->paginate(20);
        $ids = $orders->getCollection()->modelKeys();
        $cancelled = DB::table('order_adjustments')->whereIn('seller_order_id', $ids)->where('kind', 'cancel')->whereNotIn('status', ['requested', 'declined'])->get()->groupBy('seller_order_id');
        $collected = DB::table('cod_collections')->whereIn('seller_order_id', $ids)->get()->keyBy('seller_order_id');
        $manage = $request->user()->canForSeller($sellerAccount, 'orders.manage');
        if ($manage) {
            app(Replacements::class)->describe($orders->getCollection());
        }
        $orders->through(function (SellerOrder $sellerOrder) use ($cancelled, $collected, $manage): SellerOrder {
            $rows = $cancelled->get($sellerOrder->id, collect());
            $used = $this->adjustments->quantities($rows);
            foreach ($sellerOrder->items as $item) {
                $item->setAttribute('remaining_quantity', $item->quantity - ($used[$item->id] ?? 0));
            }
            $order = $sellerOrder->order;
            if ($order->payment_method === 'cod' && $order->payment_status === 'pending') {
                try {
                    $price = app(HistoricalPricing::class)->groups($order)[$sellerOrder->id];
                    $amount = $price['amount'] - $rows->sum('amount_minor') - ($collected->get($sellerOrder->id)?->amount_minor ?? 0);
                    abort_if($amount < 0 || ($sellerOrder->status === 'cancelled' && $amount !== 0), 409);
                    $sellerOrder->setAttribute('collection_due', CheckoutPricing::decimal($amount));
                } catch (HttpException $error) {
                    $sellerOrder->setAttribute('pricing_review_required', true);
                }
            }
            $order->unsetRelation('sellerOrders')->setVisible(['order_number', 'status', 'payment_method', 'placed_at']);
            if ($manage && in_array($sellerOrder->status, ['confirmed', 'accepted', 'processing', 'packed', 'shipped'], true)) {
                $order->makeVisible('shipping_address_snapshot');
            }
            $sellerOrder->items->each->makeHidden('tax_snapshot');

            return $sellerOrder;
        });

        return ApiResponse::success($orders);
    }

    public function requestReplacement(Request $request, int $item, Replacements $service): JsonResponse
    {
        $data = $request->validate(['quantity' => 'required|integer|min:1']);
        $id = $service->request($request->user(), $item, (int) $data['quantity']);

        return ApiResponse::success(['id' => $id, 'status' => 'requested'], 201);
    }

    public function shipReplacement(Request $request, int $sellerAccount, int $replacement, Replacements $service): JsonResponse
    {
        IsolatedSimulation::ensure();
        abort_unless(in_array($sellerAccount, $request->user()->managedOrderAccounts(), true), 403);
        DB::table('replacements as r')->join('order_items as i', 'i.id', '=', 'r.order_item_id')
            ->join('seller_orders as g', 'g.id', '=', 'i.seller_order_id')->where('g.seller_account_id', $sellerAccount)
            ->where('r.id', $replacement)->firstOrFail(['r.id']);
        $data = $request->validate(['reference' => ['required', 'string', 'regex:/^QA-[A-Z0-9-]{1,77}$/D']]);
        $service->ship($request->user(), $replacement, $data['reference']);

        return ApiResponse::success(['id' => $replacement, 'status' => 'replacement_sent']);
    }

    public function cancellations(Request $request): JsonResponse
    {
        $user = $request->user();
        $admin = $user->hasRole('super_admin') || $user->hasRole('operations_admin');
        $groups = SellerOrder::query()->where('status', 'cancellation_requested')
            ->select(['id', 'seller_account_id', 'seller_order_number', 'updated_at'])
            ->addSelect(['reason' => OrderStatusHistory::select('reason')
                ->whereColumn('seller_order_id', 'seller_orders.id')
                ->where('to_status', 'cancellation_requested')->latest('id')->limit(1)])
            ->with('items:id,seller_order_id,product_name,variant_name,quantity');
        if (! $admin) {
            $ids = $user->managedOrderAccounts();
            abort_unless($ids || $user->hasPermissionTo('orders.manage'), 403);
            $groups->whereIn('seller_account_id', $ids);
        }

        $page = $groups->oldest('updated_at')->orderBy('id')->paginate(20);
        $pending = DB::table('order_adjustments')->whereIn('seller_order_id', $page->getCollection()->modelKeys())->where('kind', 'cancel')->where('status', 'requested')->get()->keyBy('seller_order_id');
        foreach ($page as $group) {
            $row = $pending->get($group->id);
            $group->setAttribute('requested_lines', $row ? json_decode($row->lines, true) : null);
            $group->setAttribute('adjustment_amount', $row ? CheckoutPricing::decimal($row->amount_minor) : null);
        }

        return ApiResponse::success(['admin' => $admin, 'requests' => $page])
            ->header('Cache-Control', 'private, no-store');
    }

    public function requestCancellation(Request $request, SellerOrder $sellerOrder): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500'], 'quantities' => ['sometimes', 'array', 'min:1'], 'quantities.*' => ['integer', 'min:0', 'max:1000']]);
        $event = DB::transaction(function () use ($request, $sellerOrder, $data): OrderStatusHistory {
            $order = Order::where('user_id', $request->user()->id)->lockForUpdate()->findOrFail($sellerOrder->order_id);
            $group = $order->sellerOrders()->lockForUpdate()->findOrFail($sellerOrder->id);
            abort_unless($this->canCancel($order, $group), 409, 'Cancellation is unavailable for this shipment.');
            $this->adjustments->open($order, $group, $data['quantities'] ?? null, $request->user()->id, $data['reason']);
            $from = $group->status;
            $group->update(['status' => 'cancellation_requested']);

            return $order->histories()->create([
                'seller_order_id' => $group->id, 'actor_id' => $request->user()->id,
                'from_status' => $from, 'to_status' => $group->status,
                'source' => 'customer', 'reason' => $data['reason'],
            ]);
        }, 3);

        return ApiResponse::success($event, 201);
    }

    private function canCancel(Order $order, SellerOrder $group): bool
    {
        return (($order->payment_method === 'cod' && $order->payment_status === 'pending') || ($order->payment_method === 'online' && in_array($order->payment_status, ['paid', 'partially_refunded'], true)))
            && in_array($group->status, ['confirmed', 'accepted', 'processing'], true)
            && in_array($group->status, config('marketplace.cancellation_statuses'), true)
            && $group->shipments->isEmpty();
    }

    public function adminCancellation(Request $request, SellerOrder $sellerOrder): JsonResponse
    {
        $request->validate(['status' => ['required', Rule::in(['cancelled', 'declined'])], 'reason' => ['required', 'string', 'max:500']]);

        return $this->transition($request, $sellerOrder, 'admin');
    }

    public function sellerStatus(Request $request, int $sellerAccount, SellerOrder $sellerOrder): JsonResponse
    {
        $this->assertSellerMember($request, $sellerAccount, true);
        abort_unless((int) $sellerOrder->seller_account_id === $sellerAccount, 404);

        return $this->transition($request, $sellerOrder, 'seller');
    }

    private function transition(Request $request, SellerOrder $sellerOrder, string $source): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'processing', 'packed', 'shipped', 'delivered', 'cancelled', 'declined'])],
            'reason' => ['required_if:status,declined', 'nullable', 'string', 'max:500'],
        ]);

        $updated = DB::transaction(function () use ($sellerOrder, $data, $request, $source) {
            // Lock the parent first so updates to different seller groups of the same order serialize.
            $parentOrder = Order::query()->lockForUpdate()->findOrFail($sellerOrder->order_id);
            $lockedSellerOrder = SellerOrder::query()->lockForUpdate()->findOrFail($sellerOrder->id);

            $allowed = [
                'cancellation_requested' => ['cancelled', 'declined'],
                'confirmed' => ['accepted', 'cancelled'],
                'accepted' => ['processing', 'cancelled'],
                'processing' => ['packed', 'cancelled'],
                'packed' => ['shipped'],
                'shipped' => ['delivered'],
                'delivered' => [],
                'cancelled' => [],
            ];

            abort_unless(in_array($data['status'], $allowed[$lockedSellerOrder->status] ?? [], true), 409, 'Invalid seller order status transition.');
            if (in_array($data['status'], ['declined', 'cancelled'], true)) {
                abort_unless($lockedSellerOrder->status === 'cancellation_requested' || $this->canCancel($parentOrder, $lockedSellerOrder), 409);
                $data['status'] = $this->adjustments->decide($parentOrder, $lockedSellerOrder, $request->user()->id, $data['status'], $data['reason'] ?? 'Seller cancellation');
            }

            if ($data['status'] === 'shipped') {
                abort_unless($lockedSellerOrder->shipments()->exists() && ! array_filter($this->unpacked($lockedSellerOrder)), 409, 'Assign all remaining units to parcels before dispatch.');
            }

            $from = $lockedSellerOrder->status;
            $lockedSellerOrder->update(['status' => $data['status']]);

            if ($data['status'] === 'shipped') {
                $lockedSellerOrder->shipments()->where('status', 'created')->update(['status' => 'in_transit', 'shipped_at' => now()]);
            }

            if ($data['status'] === 'delivered') {
                $lockedSellerOrder->shipments()->update(['status' => 'delivered', 'delivered_at' => now()]);
            }

            $history = $parentOrder->histories()->create([
                'seller_order_id' => $lockedSellerOrder->id,
                'actor_id' => $request->user()->id,
                'from_status' => $from,
                'to_status' => $data['status'],
                'source' => $source,
                'reason' => $data['reason'] ?? null,
            ]);

            $sellerOrders = SellerOrder::query()->where('order_id', $parentOrder->id)->get();
            $nextParentStatus = null;

            if ($sellerOrders->every(fn (SellerOrder $group): bool => $group->status === 'delivered')) {
                $nextParentStatus = 'delivered';
            } elseif ($sellerOrders->every(fn (SellerOrder $group): bool => $group->status === 'cancelled')) {
                $nextParentStatus = 'cancelled';
            }

            if (! $nextParentStatus && $sellerOrders->every(fn (SellerOrder $group): bool => in_array($group->status, ['delivered', 'cancelled'], true))) {
                $nextParentStatus = 'partially_delivered';
            }
            if ($nextParentStatus !== null && $parentOrder->status !== $nextParentStatus) {
                $previous = $parentOrder->status;
                $parentOrder->update(['status' => $nextParentStatus]);
                $parentOrder->histories()->create([
                    'actor_id' => $request->user()->id,
                    'from_status' => $previous,
                    'to_status' => $nextParentStatus,
                    'source' => 'system',
                    'reason' => $nextParentStatus === 'delivered'
                        ? 'All seller fulfilment groups delivered.'
                        : ($nextParentStatus === 'partially_delivered' ? 'Remaining groups delivered after cancellation.' : 'All seller fulfilment groups cancelled.'),
                ]);
            }

            if ($parentOrder->user_id) {
                app(OrderNotices::class)->queue($parentOrder->user_id, 'history-'.$history->id, 'order', [':number' => $lockedSellerOrder->seller_order_number, ':status' => $data['status']], true);
            }

            return $lockedSellerOrder->fresh(['items']);
        }, 3);

        return ApiResponse::success($updated);
    }

    public function dispatchParcel(Request $request, int $sellerAccount, SellerOrder $sellerOrder, int $parcel): JsonResponse
    {
        $this->assertSellerMember($request, $sellerAccount, true);
        abort_unless((int) $sellerOrder->seller_account_id === $sellerAccount, 404);

        return DB::transaction(function () use ($request, $sellerOrder, $parcel): JsonResponse {
            $order = Order::query()->lockForUpdate()->findOrFail($sellerOrder->order_id);
            $group = SellerOrder::query()->lockForUpdate()->findOrFail($sellerOrder->id);
            $shipment = $group->shipments()->lockForUpdate()->findOrFail($parcel);
            abort_unless($group->status === 'packed' && $shipment->status === 'created', 409);
            abort_unless(array_filter($this->unpacked($group)) || $group->shipments()->where('status', 'created')->count() > 1, 409, 'Use Mark shipped for the final dispatch.');
            $shipment->update(['status' => 'in_transit', 'shipped_at' => now()]);
            $history = $order->histories()->create([
                'seller_order_id' => $group->id, 'actor_id' => $request->user()->id,
                'from_status' => 'packed', 'to_status' => 'parcel_shipped', 'source' => 'seller',
                'reason' => 'Parcel #'.$shipment->id.' dispatched',
            ]);
            if ($order->user_id) {
                app(OrderNotices::class)->queue($order->user_id, 'history-'.$history->id, 'order', [':number' => $group->seller_order_number, ':status' => 'partially shipped'], true);
            }

            return ApiResponse::success($shipment);
        }, 3);
    }

    public function tracking(Request $request, int $sellerAccount, SellerOrder $sellerOrder, int $parcel, ParcelTracking $tracking): JsonResponse
    {
        $this->assertSellerMember($request, $sellerAccount, true);
        abort_unless((int) $sellerOrder->seller_account_id === $sellerAccount, 404);

        return ApiResponse::success($tracking->correct($request, $sellerOrder, $parcel, false));
    }

    public function createShipment(Request $request, int $sellerAccount, SellerOrder $sellerOrder): JsonResponse
    {
        $this->assertSellerMember($request, $sellerAccount, true);
        abort_unless((int) $sellerOrder->seller_account_id === $sellerAccount, 404);

        $data = $request->validate([
            ...ParcelTracking::rules(false),
            'quantities' => ['sometimes', 'array', 'min:1', 'max:1000'],
            'quantities.*' => ['integer', 'min:0'],
        ]);

        $shipment = DB::transaction(function () use ($sellerOrder, $data) {
            $lockedSellerOrder = SellerOrder::query()->lockForUpdate()->findOrFail($sellerOrder->id);
            abort_unless($lockedSellerOrder->status === 'packed', 409, 'Only packed seller orders can be shipped.');
            $remaining = $this->unpacked($lockedSellerOrder);
            abort_unless(array_filter($remaining), 409, 'All units have been packed.');
            $quantities = $data['quantities'] ?? $remaining;
            abort_if(array_diff_key($quantities, $remaining) || ! array_filter($quantities), 422, 'Select units from this seller order.');
            ParcelTracking::ensureAvailable($lockedSellerOrder, $data['carrier_name'], $data['tracking_number'] ?? null);

            $shipment = $lockedSellerOrder->shipments()->create([
                'carrier_name' => $data['carrier_name'],
                'tracking_number' => $data['tracking_number'] ?? null,
                'status' => 'created',
            ]);

            foreach ($quantities as $id => $units) {
                abort_if($units > $remaining[$id], 422, 'Quantity exceeds unpacked units.');
                if (! $units) {
                    continue;
                }
                $shipment->items()->create([
                    'order_item_id' => $id,
                    'quantity' => $units,
                ]);
            }

            return $shipment;
        }, 3);

        return ApiResponse::success($shipment->load('items'), 201);
    }

    /** @return array<int,int> */
    private function unpacked(SellerOrder $group): array
    {
        $used = $this->adjustments->quantities($this->adjustments->rows($group)->where('kind', 'cancel'));
        $packed = $group->shipments()->with('items')->get()->flatMap->items->groupBy('order_item_id');
        $remaining = [];
        foreach ($group->items as $item) {
            $remaining[$item->id] = $item->quantity - ($used[$item->id] ?? 0) - $packed->get($item->id, collect())->sum('quantity');
            abort_if($remaining[$item->id] < 0, 409, 'Shipment quantities require review.');
        }

        return $remaining;
    }

    private function assertSellerMember(Request $request, int $sellerId, bool $manage = false): void
    {
        abort_unless($request->user()->sellerAccounts()->where('seller_accounts.id', $sellerId)->where('seller_accounts.status', 'approved')->wherePivot('status', 'active')->exists(), 404);
        abort_unless($manage ? $request->user()->canForSeller($sellerId, 'orders.manage') : ($request->user()->canForSeller($sellerId, 'orders.view') || $request->user()->canForSeller($sellerId, 'orders.manage')), 403);
    }
}
