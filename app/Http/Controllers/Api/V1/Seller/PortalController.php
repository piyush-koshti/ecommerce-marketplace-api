<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Http\Controllers\Controller;
use App\Models\CheckoutRule;
use App\Models\SellerAccount;
use App\Models\SellerOrder;
use App\Services\Checkout\CheckoutPricing;
use App\Services\Checkout\HistoricalPricing;
use App\Services\Checkout\OrderAdjustments;
use App\Services\Checkout\Replacements;
use App\Services\OrderEmail;
use App\Services\OrderNotices;
use App\Support\Api\ApiResponse;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PortalController extends Controller
{
    private function member(Request $request, SellerAccount $seller, bool $owner = false): bool
    {
        $user = $request->user();
        $membership = $user->sellerAccounts()->whereKey($seller->id)->wherePivot('status', 'active')->firstOrFail();
        abort_unless($user->hasVerifiedEmail() && $seller->status !== 'suspended', 403);
        $owns = $membership->pivot->membership_role === 'owner';
        abort_if($owner && ! $owns, 403);

        return $owns;
    }

    private function profiles(int $seller): Builder
    {
        return DB::table('seller_profiles')->where('seller_account_id', $seller)->latest('id');
    }

    public function submit(Request $request, SellerAccount $sellerAccount): JsonResponse
    {
        $this->member($request, $sellerAccount, true);
        $rules = ['display_name' => ['required', 'string', 'max:200'], 'contact_email' => ['required', 'email:rfc', 'max:255'],
            'contact_mobile' => ['required', 'regex:/^[0-9]{10,15}$/D'], 'address' => ['required', 'string', 'max:500'],
            'store_description' => ['nullable', 'string', 'max:500'], 'show_store' => ['sometimes', 'boolean'],
            'gstin' => [config('marketplace.onboarding.gst') ? 'required' : 'nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][A-Z0-9]Z[A-Z0-9]$/D'],
            'bank_account' => ['required', 'string', 'regex:/^[0-9]{6,24}$/D'], 'ifsc' => ['required', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/D'],
            'holder' => ['required', 'string', 'max:120'], 'logo' => ['nullable', 'image', 'mimes:png,jpeg,webp', 'max:1024', 'dimensions:max_width=2000,max_height=2000'],
            'document' => [config('marketplace.onboarding.document') ? 'required' : 'nullable', 'file', 'mimes:jpg,png,pdf', 'max:4096']];
        $data = $request->validate($rules);
        unset($data['document'],$data['logo']);
        $id = DB::transaction(function () use ($sellerAccount, $data, $request): int {
            $seller = SellerAccount::lockForUpdate()->findOrFail($sellerAccount->id);
            $this->member($request, $seller, true);
            abort_if($this->profiles($seller->id)->where('status', 'pending')->exists(), 409, 'A submission is under review.');
            foreach (['document', 'logo'] as $field) {
                $data[$field] = $request->file($field)?->store('seller-files', 'local');
                abort_if($data[$field] === false, 503, 'Upload failed.');
            }

            if ($seller->status === 'rejected') {
                $seller->update(['status' => 'pending_review']);
            }

            return DB::table('seller_profiles')->insertGetId(['seller_account_id' => $seller->id, 'submitted_by' => $request->user()->id,
                'details' => Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR)), 'status' => 'pending', 'created_at' => now()]);
        });

        return ApiResponse::success(['id' => $id], 201);
    }

    private function masked(object $profile): array
    {
        $details = json_decode(Crypt::decryptString($profile->details), true, flags: JSON_THROW_ON_ERROR);
        $details['bank_account'] = '****'.substr($details['bank_account'], -4);
        $details['gstin'] = ! empty($details['gstin']) ? '****'.substr($details['gstin'], -4) : null;
        foreach (['document', 'logo'] as $field) {
            $details[$field] = (bool) $details[$field];
        }

        return ['id' => $profile->id, 'seller_account_id' => $profile->seller_account_id, 'status' => $profile->status, 'created_at' => $profile->created_at, 'reason' => $profile->reason] + $details;
    }

    public function file(Request $request, SellerAccount $sellerAccount, int $profile, string $field): StreamedResponse
    {
        if (! $request->user()->hasRole('super_admin') && ! $request->user()->hasRole('operations_admin')) {
            $this->member($request, $sellerAccount, true);
        }
        abort_unless(in_array($field, ['document', 'logo'], true), 404);
        $row = $this->profiles($sellerAccount->id)->where('id', $profile)->firstOrFail();
        $path = json_decode(Crypt::decryptString($row->details), true, flags: JSON_THROW_ON_ERROR)[$field] ?? null;
        abort_unless($path, 404);

        return Storage::disk('local')->download($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function logo(int $seller, int $profile): StreamedResponse
    {
        abort_unless(SellerAccount::whereKey($seller)->where('status', 'approved')->exists(), 404);
        $record = $this->profiles($seller)->where('status', 'approved')->firstOrFail();
        abort_unless($profile === $record->id, 404);
        $details = json_decode(Crypt::decryptString($record->details), true, flags: JSON_THROW_ON_ERROR);
        abort_unless(! empty($details['show_store']) && ! empty($details['logo']), 404);

        return Storage::disk('local')->response($details['logo'], null, ['Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function pending(): JsonResponse
    {
        $page = DB::table('seller_profiles')->where('status', 'pending')->orderBy('id')->paginate(20);

        return ApiResponse::success($page->through($this->masked(...)))->header('Cache-Control', 'private, no-store');
    }

    public function review(Request $request, int $profile): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected'], 'reason' => ['required_if:status,rejected', 'nullable', 'string', 'max:500']]);
        DB::transaction(function () use ($request, $profile, $data): void {
            $id = DB::table('seller_profiles')->where('id', $profile)->firstOrFail()->seller_account_id;
            $seller = SellerAccount::lockForUpdate()->findOrFail($id);
            abort_if($seller->status === 'suspended' || $seller->users()->whereKey($request->user()->id)->exists(), 403);
            $row = $this->profiles($id)->where('id', $profile)->lockForUpdate()->firstOrFail();
            abort_unless($row->status === 'pending', 409);
            $details = json_decode(Crypt::decryptString($row->details), true, flags: JSON_THROW_ON_ERROR);
            if ($data['status'] === 'approved') {
                abort_if((config('marketplace.onboarding.gst') && empty($details['gstin'])) || (config('marketplace.onboarding.document') && empty($details['document'])), 409, 'Current onboarding requirements are not met.');
                abort_if(! empty($details['document']) && ! Storage::disk('local')->exists($details['document']), 409, 'Proof is unavailable.');
            }
            $review = ['reviewed_by' => $request->user()->id, 'reviewed_at' => now()];
            DB::table('seller_profiles')->where('id', $row->id)->update($data + $review);
            if ($data['status'] === 'approved') {
                if (! empty($details['gstin'])) {
                    CheckoutRule::updateOrCreate(['type' => 'seller_gst', 'scope' => $id, 'code' => 'profile'], ['settings' => ['gstin' => $details['gstin'], 'legal_name' => $seller->legal_business_name, 'state_code' => substr($details['gstin'], 0, 2), 'address' => $details['address']]]);
                }
                $seller->update($review + ['status' => 'approved', 'reviewer_note' => null, 'display_name' => $details['display_name'], 'contact_email' => $details['contact_email'], 'contact_mobile' => $details['contact_mobile']]);
            } elseif ($seller->status !== 'approved') {
                $seller->update($review + ['status' => 'rejected', 'reviewer_note' => $data['reason']]);
            }
            app(OrderNotices::class)->queue($row->submitted_by, 'profile-'.$profile, 'account', [':status' => $data['status']], true);
        }, 3);

        return ApiResponse::success($data);
    }

    public function emailStyle(Request $request, SellerAccount $sellerAccount): JsonResponse
    {
        $this->member($request, $sellerAccount, true);
        abort_unless($sellerAccount->status === 'approved', 403);
        $data = $request->validate(['style' => 'required|in:platform,branded,fulfilment', 'revision' => 'required|integer|min:0', 'recipient' => 'prohibited', 'body' => 'prohibited', 'attachments' => 'prohibited']);
        $id = DB::transaction(function () use ($data, $sellerAccount, $request): int {
            $seller = SellerAccount::lockForUpdate()->findOrFail($sellerAccount->id);
            $this->member($request, $seller, true);
            abort_unless($seller->status === 'approved', 403);
            $topic = 'seller_style_'.$seller->id;
            $current = DB::table('notice_templates')->where('topic', $topic)->latest('id')->value('id');
            abort_unless((int) $current === (int) $data['revision'], 409);
            $id = DB::table('notice_templates')->insertGetId(['topic' => $topic, 'channel' => 'email', 'body' => $data['style'], 'active' => $data['style'] !== 'platform', 'actor_id' => $request->user()->id, 'created_at' => now()]);
            DB::table('marketplace_audits')->insert(['actor_id' => $request->user()->id, 'action' => 'seller.email.style', 'method' => 'POST', 'entities' => json_encode(['seller_account_id' => $seller->id, 'template_id' => $id], JSON_THROW_ON_ERROR), 'response_status' => 200, 'created_at' => now()]);

            return $id;
        });

        return ApiResponse::success(['revision' => $id]);
    }

    public function show(Request $request, SellerAccount $sellerAccount, HistoricalPricing $pricing): JsonResponse
    {
        $owner = $this->member($request, $sellerAccount);
        $filters = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])], 'q' => ['nullable', 'string', 'max:80'], 'status' => ['nullable', 'alpha_dash:ascii', 'max:30']]);
        $seller = $sellerAccount->id;
        $result = ['owner' => $owner, 'status' => $sellerAccount->status];
        if ($owner) {
            if ($sellerAccount->status === 'approved') {
                $style = DB::table('notice_templates')->where('topic', 'seller_style_'.$seller)->latest('id')->first();
                $result['email_style'] = ['style' => $style->body ?? 'platform', 'revision' => $style->id ?? 0, 'choices' => OrderEmail::styles($sellerAccount)];
            }
            $result['profiles'] = $this->profiles($seller)->limit(10)->get()->map($this->masked(...));
            $result['staff'] = $sellerAccount->users()->wherePivot('membership_role', 'staff')->get(['users.id', 'users.name']);
        }
        if ($sellerAccount->status !== 'approved') {
            return ApiResponse::success($result);
        }
        $inventory = $owner || $request->user()->canForSeller($seller, 'inventory.view') || $request->user()->canForSeller($seller, 'inventory.manage');
        $ordersAllowed = $owner || $request->user()->canForSeller($seller, 'orders.view') || $request->user()->canForSeller($seller, 'orders.manage');
        $result['manage_orders'] = $request->user()->canForSeller($seller, 'orders.manage');
        $result['manage_inventory'] = $request->user()->canForSeller($seller, 'inventory.manage');
        $result['counts'] = [];
        if ($inventory) {
            $offers = $sellerAccount->offers()->with('inventory', 'variant.product')->orderBy('id');
            $stocks = DB::table('inventory_items as i')->join('seller_offers as o', 'o.id', '=', 'i.seller_offer_id')->join('product_variants as v', 'v.id', '=', 'o.product_variant_id')
                ->where('o.seller_account_id', $seller)->where('o.status', 'active')->where('v.is_active', true);
            $available = '(quantity_on_hand - quantity_reserved - quantity_damaged)';
            $result['inventory'] = $stocks->selectRaw("COUNT(DISTINCT v.product_id) AS products, COALESCE(SUM($available),0) AS available, COUNT(CASE WHEN $available<=0 THEN 1 END) AS empty_count, COUNT(CASE WHEN $available>0 AND $available<=low_stock_threshold THEN 1 END) AS low")->first();
            $result['offers'] = $offers->paginate(15, ['*'], 'stock_page')->through(fn ($offer): array => [
                'id' => $offer->id, 'sku' => $offer->seller_sku, 'name' => $offer->variant->product->name, 'price' => $offer->price, 'status' => $offer->status,
                'available' => $offer->inventory?->available_quantity, 'reserved' => $offer->inventory?->quantity_reserved, 'threshold' => $offer->inventory?->low_stock_threshold]);
        }
        if (! $ordersAllowed) {
            return ApiResponse::success($result)->header('Cache-Control', 'private, no-store');
        }
        $orders = SellerOrder::where('seller_account_id', $seller);
        if (! empty($filters['from'])) {
            $orders->where('created_at', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $orders->where('created_at', '<', Carbon::parse($filters['to'])->addDay());
        }
        $result['counts'] = (clone $orders)->selectRaw('status,COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $result['counts'] = $result['counts']->all() + array_fill_keys(['pending_payment', 'confirmed', 'accepted', 'processing', 'packed', 'shipped', 'delivered', 'cancelled', 'cancellation_requested'], 0);
        $result['returned_orders'] = DB::table('order_adjustments')->whereIn('seller_order_id', (clone $orders)->select('id'))->where('kind', 'return')->whereIn('status', ['received', 'refund_pending', 'approved', 'refunded'])->distinct()->count('seller_order_id');
        if ($owner) {
            $sales = ['gross' => 0, 'discount' => 0, 'tax' => 0, 'shipping' => 0, 'booked' => 0, 'commission' => 0, 'net' => 0, 'refunds' => 0, 'cancelled' => 0, 'review' => 0];
            $trend = $products = [];
            (clone $orders)->whereHas('order.histories', fn ($query) => $query->where('to_status', 'confirmed'))->with('order.sellerOrders.items')
                ->chunkById(100, function ($groups) use (&$sales, &$trend, &$products, $pricing): void {
                    $rows = DB::table('order_adjustments')->whereIn('seller_order_id', $groups->modelKeys())->whereIn('status', ['adjusted', 'refunded', 'refund_pending', 'approved', 'refund_denied'])->get()->groupBy('seller_order_id');
                    $ledger = DB::table('seller_ledger')->whereIn('seller_order_id', $groups->modelKeys())->get()->groupBy('seller_order_id');
                    foreach ($groups as $group) {
                        $order = $group->order;
                        try {
                            $price = $pricing->groups($order)[$group->id];
                        } catch (HttpException $error) {
                            $sales['review']++;

                            continue;
                        }
                        $seller = $group->seller_account_id;
                        $entries = $ledger->get($group->id, collect())->where('seller_account_id', $seller);
                        if (! $entries->contains('event_key', 'order-'.$group->id) || $entries->contains(fn (object $entry): bool => $entry->commission_minor === null)) {
                            $sales['review']++;
                        } else {
                            $sales['commission'] += $entries->sum('commission_minor');
                            $sales['net'] += $entries->sum('amount_minor') - $entries->sum('commission_minor');
                        }
                        $day = $order->placed_at->toDateString();
                        $lines = collect($order->pricing_snapshot['lines'])->where('seller_account_id', $seller);
                        $delivery = $order->pricing_snapshot['deliveries'][$seller];
                        $sales['shipping'] += CheckoutPricing::minor($delivery['charge']);
                        foreach (['cgst', 'sgst', 'utgst', 'igst'] as $key) {
                            $sales['tax'] += CheckoutPricing::minor($delivery[$key]) + $lines->sum(fn ($line) => CheckoutPricing::minor($line[$key]));
                        }
                        foreach ($lines as $line) {
                            $sales['gross'] += CheckoutPricing::minor($line['gross']);
                            $sales['discount'] += CheckoutPricing::minor($line['discount']);
                        }
                        foreach ($order->sellerOrders->find($group->id)->items as $item) {
                            $products[$item->product_name] = ($products[$item->product_name] ?? 0) + $item->quantity;
                        }
                        $sales['booked'] += $price['amount'];
                        $trend[$day] = ($trend[$day] ?? 0) + $price['amount'];
                        foreach ($rows->get($group->id, []) as $row) {
                            if ($row->kind === 'cancel') {
                                $sales['cancelled'] += $row->amount_minor;
                            } elseif ($row->status === 'refunded') {
                                $sales['refunds'] += $row->amount_minor;
                            }
                        }
                    }
                });
            if ($sales['review']) {
                $sales['commission'] = $sales['net'] = null;
            }
            ksort($trend);
            arsort($products);
            $result += ['sales' => $sales, 'trend' => $trend, 'products' => array_slice($products, 0, 10, true)];
        }
        if (! empty($filters['q'])) {
            $orders->where('seller_order_number', 'like', '%'.$filters['q'].'%');
        }
        if (! empty($filters['status'])) {
            $orders->where('status', $filters['status']);
        }
        $result['orders'] = $orders->with('items:id,seller_order_id,seller_offer_id,product_name,variant_name,seller_sku,quantity', 'shipments.items', 'order:id,shipping_address_snapshot')->latest('id')->paginate(15);
        $page = $result['orders']->getCollection();
        if ($result['manage_orders']) {
            app(Replacements::class)->describe($page);
        }
        $adjustments = DB::table('order_adjustments')->whereIn('seller_order_id', $page->modelKeys())
            ->where(fn ($cases) => $cases->where('kind', 'cancel')->orWhere('status', 'refunded'))
            ->get(['id', 'seller_order_id', 'kind', 'status', 'lines'])->groupBy('seller_order_id');
        $confirmed = $owner ? DB::table('order_status_history')->whereIn('order_id', $page->pluck('order_id'))->where('to_status', 'confirmed')->pluck('order_id')->flip() : collect();
        $history = DB::table('order_status_history')->whereIn('seller_order_id', $result['orders']->getCollection()->modelKeys())->orderBy('id')->get(['seller_order_id', 'to_status', 'reason', 'created_at'])->groupBy('seller_order_id');
        foreach ($result['orders'] as $group) {
            $group->setAttribute('timeline', $history->get($group->id, collect()));
            if ($result['manage_orders'] && in_array($group->status, ['confirmed', 'accepted', 'processing', 'packed', 'shipped'], true)) {
                $group->setAttribute('destination', array_intersect_key($group->order->shipping_address_snapshot ?? [], array_flip(['recipient_name', 'mobile', 'address_line_1', 'address_line_2', 'city', 'state', 'postal_code', 'country', 'pin_code'])));
            }
            $group->unsetRelation('order');
            $packed = $group->shipments->flatMap->items->groupBy('order_item_id');
            $cases = $adjustments->get($group->id, collect());
            if ($owner && $confirmed->has($group->order_id)) {
                $group->setAttribute('documents', ['invoice' => true, 'credits' => $cases->whereIn('status', ['adjusted', 'refunded'])->pluck('id')->values()]);
            }
            $used = app(OrderAdjustments::class)->quantities($cases->where('kind', 'cancel'));
            foreach ($group->items as $item) {
                $item->setAttribute('remaining_quantity', $item->quantity - ($used[$item->id] ?? 0));
                $item->makeHidden('seller_offer_id');
                $item->setAttribute('unpacked', $item->remaining_quantity - $packed->get($item->id, collect())->sum('quantity'));
            }
        }

        return ApiResponse::success($result)->header('Cache-Control', 'private, no-store');
    }
}
