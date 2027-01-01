<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\V1\Admin\ProductModerationController;
use App\Http\Controllers\Api\V1\Admin\SellerReviewController;
use App\Http\Controllers\Api\V1\Orders\OrderController;
use App\Http\Controllers\Api\V1\Orders\ReturnController;
use App\Http\Controllers\Api\V1\Seller\FinanceController;
use App\Http\Controllers\Api\V1\Shopping\ReviewController;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerAccount;
use App\Models\SellerOffer;
use App\Models\SellerOrder;
use App\Services\Checkout\ParcelTracking;
use App\Services\Checkout\Replacements;
use App\Services\MarketplaceExport;
use App\Services\Payments\RazorpayGateway;
use App\Services\Payments\RazorpayWebhooks;
use App\Services\ReportFilters;
use App\Services\SellerFinance;
use App\Support\AdminPagination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReviewController extends Controller
{
    public function ratings(Request $request): View
    {
        $filters = $request->validate(['product_id' => 'nullable|integer|min:1', 'user_id' => 'nullable|integer|min:1', 'rating' => 'nullable|integer|between:1,5', 'sort' => 'nullable|in:newest,oldest,highest,lowest', 'status' => 'nullable|in:pending,approved,hidden,rejected']);
        $sort = $filters['sort'] ?? 'newest';
        unset($filters['sort']);
        $query = DB::table('product_reviews as r')->join('products as p', 'p.id', '=', 'r.product_id');
        foreach (array_filter($filters) as $field => $value) {
            $query->where('r.'.$field, $value);
        }
        if (in_array($sort, ['highest', 'lowest'], true)) {
            $query->orderBy('r.rating', $sort === 'highest' ? 'desc' : 'asc');
        }
        $reviews = $query->orderBy('r.id', $sort === 'oldest' ? 'asc' : 'desc')->paginate(AdminPagination::size(), ['r.*', 'p.name'])->withQueryString();
        $events = DB::table('catalogue_moderation_events')->whereIn('product_review_id', $reviews->pluck('id'))->latest('id')->get()->groupBy('product_review_id');

        return view('admin.ratings', compact('reviews', 'events'));
    }

    public function moderateRating(Request $request, int $review, ReviewController $controller): RedirectResponse
    {
        $request->validate(['revision' => 'required|string|size:64', 'reason' => 'required|string|max:500']);
        DB::transaction(function () use ($request, $review, $controller): void {
            $controller->moderate($request, $review);
            $this->audit($request, 'review_id', $review, $request->input('status'));
        });

        return back()->with('status', 'Review decision recorded.');
    }

    public function moderateOffer(Request $request, int $offer): RedirectResponse
    {
        $data = $request->validate(['status' => 'required|in:suspended,inactive', 'reason' => 'required|string|max:500']);
        DB::transaction(function () use ($request, $offer, $data): void {
            $row = SellerOffer::lockForUpdate()->findOrFail($offer);
            abort_if($request->user()->sellerAccounts()->whereKey($row->seller_account_id)->exists(), 403);
            abort_unless($row->status === ($data['status'] === 'suspended' ? 'active' : 'suspended'), 409);
            DB::table('catalogue_moderation_events')->insert($data + ['actor_id' => $request->user()->id, 'seller_offer_id' => $offer, 'previous' => $row->status, 'created_at' => now()]);
            $row->update(['status' => $data['status']]);
            $this->audit($request, 'offer_id', $offer, $data['status']);
        });

        return back()->with('status', 'Offer decision recorded.');
    }

    public function publishNote(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:1000'], 'publish' => ['accepted']]);
        DB::transaction(function () use ($request, $order, $data): void {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            abort_if(! $locked->user_id || $locked->user_id === $request->user()->id, 409);
            DB::table('order_customer_notes')->insert(['order_id' => $locked->id, 'author_id' => $request->user()->id, 'body' => $data['body'], 'created_at' => now()]);
            $this->audit($request, 'order_id', $locked->id, 'published');
        });

        return back()->with('status', 'Note published to the customer account.');
    }

    public function cancel(Request $request, SellerOrder $group, OrderController $orders): RedirectResponse
    {
        $request->validate(['current_password' => 'required|current_password:web']);
        abort_if($request->user()->sellerAccounts()->whereKey($group->seller_account_id)->exists() || $group->order->user_id === $request->user()->id, 403);
        DB::transaction(function () use ($group, $request, $orders): void {
            Order::lockForUpdate()->findOrFail($group->order_id);
            $group = SellerOrder::lockForUpdate()->findOrFail($group->id);
            abort_unless($group->status === 'cancellation_requested', 409);
            $orders->adminCancellation($request, $group);
            $this->audit($request, 'seller_order_id', $group->id, $request->input('status'));
        });

        return back()->with('status', 'Cancellation reviewed.');
    }

    public function decideCase(Request $request, int $adjustment, ReturnController $returns, RazorpayGateway $gateway, RazorpayWebhooks $webhooks): RedirectResponse
    {
        $request->validate(['current_password' => 'required|current_password:web', 'status' => 'required|in:accepted,declined,received,refund_pending,approved,refunded']);
        $case = DB::table('order_adjustments')->where('id', $adjustment)->firstOrFail();
        $group = SellerOrder::findOrFail($case->seller_order_id);
        abort_if($case->requested_by === $request->user()->id || $group->order->user_id === $request->user()->id || $request->user()->sellerAccounts()->whereKey($group->seller_account_id)->exists(), 403);
        abort_if($case->payment_intent_id && $request->input('status') === 'refunded', 409, 'Use verified provider reconciliation.');
        DB::transaction(function () use ($returns, $request, $adjustment, $gateway, $webhooks): void {
            $result = $returns->update($request, $adjustment, $gateway, $webhooks);
            $this->audit($request, 'adjustment_id', $adjustment, $result->getData(true)['data']['status']);
        });

        return back()->with('status', 'Case review recorded.');
    }

    public function commission(Request $request, SellerAccount $seller, FinanceController $finance): RedirectResponse
    {
        $data = $request->validate(['current_password' => 'required|current_password:web', 'latest_rule' => 'required|integer|min:0']);
        DB::transaction(function () use ($request, $seller, $finance, $data): void {
            $account = SellerAccount::lockForUpdate()->findOrFail($seller->id);
            abort_if($account->users()->whereKey($request->user()->id)->exists(), 403);
            $latest = DB::table('commission_rules')->where('seller_account_id', $seller->id)->latest('id')->value('id');
            abort_unless((int) $latest === (int) $data['latest_rule'], 409, 'Commission rules changed. Refresh before submitting.');
            $request->merge(['seller_account_id' => $seller->id]);
            $result = $finance->rule($request)->getData(true);
            $this->audit($request, 'commission_rule_id', $result['data']['id'], 'created');
        });

        return back()->with('status', 'Rule recorded for future sales.');
    }

    public function balance(SellerAccount $seller, SellerFinance $finance): View
    {
        $issues = [];
        $balance = $finance->balance($seller->id, $issues);
        $history = DB::table('commission_rules')->where('seller_account_id', $seller->id);
        $latestRule = (int) (clone $history)->max('id');
        $rules = $history->orderBy('id', AdminPagination::direction())->paginate(AdminPagination::size())->withQueryString();

        $payouts = auth()->user()->hasAdminPermission('payouts.view')
            ? DB::table('seller_payouts')->where('seller_account_id', $seller->id)->orderBy('id', AdminPagination::direction())
                ->paginate(AdminPagination::size(), ['id', 'request_key', 'amount_minor', 'status'], 'payout_page')->withQueryString()
            : null;

        return view('admin.balance', compact('seller', 'balance', 'issues', 'rules', 'latestRule', 'payouts'));
    }

    public function sellerGroup(Request $request, ?int $seller = null): RedirectResponse
    {
        $request->validate(['current_password' => 'required|current_password:web']);
        DB::transaction(function () use ($request, $seller): void {
            if ($seller === null) {
                $data = $request->validate(['name' => 'required|string|max:100|unique:seller_groups,name']);
                $id = DB::table('seller_groups')->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
                $this->audit($request, 'seller_group_id', $id, 'created');

                return;
            }
            $data = $request->validate(['group_id' => 'present|nullable|integer|exists:seller_groups,id', 'revision' => 'required|integer|min:0']);
            SellerAccount::lockForUpdate()->findOrFail($seller);
            abort_if($request->user()->sellerAccounts()->whereKey($seller)->exists(), 403);
            $key = ['seller_account_id' => $seller];
            $old = DB::table('seller_group_memberships')->where($key)->lockForUpdate()->first();
            abort_if(($old->revision ?? 0) !== (int) $data['revision'], 409);
            $group = $data['group_id'] ?? null;
            DB::table('seller_group_memberships')->updateOrInsert($key, [
                'seller_group_id' => $group, 'revision' => $data['revision'] + 1,
                'created_at' => $old->created_at ?? now(), 'updated_at' => now(),
            ]);
            $this->audit($request, 'seller_account_id', $seller, ($old->seller_group_id ?? 'none').' to '.($group ?? 'none'));
        });

        return ($seller === null ? to_route('admin.sellers') : back())->with('status', 'Seller grouping saved.');
    }

    public function sellers(Request $request): View
    {
        $query = SellerAccount::with(['users:id,name'])->withCount('offers');
        $request->validate(['group' => 'nullable|integer|exists:seller_groups,id']);
        if ($request->filled('group')) {
            $query->whereIn('id', DB::table('seller_group_memberships')->where('seller_group_id', $request->integer('group'))->select('seller_account_id'));
        }
        if ($request->filled('search')) {
            $search = $request->validate(['search' => 'required|string|max:150'])['search'];
            $query->where(function (Builder $query) use ($search): void {
                $query->where('legal_business_name', 'like', '%'.$search.'%')->orWhere('display_name', 'like', '%'.$search.'%');
            });
        }

        return $this->listing($request, $query, 'sellers');
    }

    private function catalogueQuery(Request $request): Builder
    {
        $query = Product::with(['category', 'brand', 'variants.offers', 'media']);
        $actor = $request->user();
        if (($actor->hasRole('super_admin') || $actor->hasRole('warehouse_fulfilment')) && $actor->hasAdminPermission('inventory.view')) {
            $query->with('variants.offers.inventory:id,seller_offer_id,quantity_on_hand,quantity_reserved,quantity_damaged');
        }

        return $query;
    }

    public function showProductReview(Request $request, int $product): View
    {
        $record = $this->catalogueQuery($request)->findOrFail($product);
        $reviews = DB::table('marketplace_audits')->whereIn('action', ['admin.product.review', 'admin.product.bulk'])
            ->where('entities->product_id', $product)->latest('id')->get(['actor_id', 'transition', 'created_at']);

        return view('admin.product-review', [
            'record' => $record, 'history' => $reviews, 'section' => 'products',
            'canReview' => $request->user()->hasAdminPermission('products.approve'),
        ]);
    }

    public function products(Request $request): View|StreamedResponse
    {
        $query = $this->catalogueQuery($request);
        $filters = $request->validate([
            'product_id' => 'nullable|integer|min:1', 'variant_id' => 'nullable|integer|min:1',
            'category' => 'nullable|integer|min:1', 'brand' => 'nullable|integer|min:1',
            'seller' => 'nullable|integer|min:1', 'sku' => 'nullable|string|max:180',
            'barcode' => 'nullable|string|max:100', 'sort' => 'nullable|in:newest,oldest,name,reverse',
        ]);
        foreach (['category', 'brand'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field.'_id', $filters[$field]);
            }
        }
        if (isset($filters['product_id'])) {
            $query->whereKey($filters['product_id']);
        }
        if ($request->anyFilled(['seller', 'sku', 'barcode', 'variant_id'])) {
            $query->whereHas('variants', function (Builder $variants) use ($filters): void {
                if (isset($filters['variant_id'])) {
                    $variants->whereKey($filters['variant_id']);
                }
                if (isset($filters['barcode'])) {
                    $variants->where('barcode', $filters['barcode']);
                }
                if (isset($filters['seller']) || isset($filters['sku'])) {
                    $variants->whereHas('offers', function (Builder $offers) use ($filters): void {
                        if (isset($filters['seller'])) {
                            $offers->where('seller_account_id', $filters['seller']);
                        }
                        if (isset($filters['sku'])) {
                            $offers->where('seller_sku', $filters['sku']);
                        }
                    });
                }
            });
        }
        match ($filters['sort'] ?? 'newest') {
            'name' => $query->orderBy('name'),
            'reverse' => $query->orderByDesc('name'),
            'oldest' => $query->orderBy('id'),
            default => null,
        };
        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->validate(['search' => 'required|string|max:220'])['search'].'%');
        }

        if ($request->filled('format')) {
            abort_unless($request->user()->hasAdminPermission('reports.view'), 403);
            $export = $request->validate(['format' => 'required|in:csv,xlsx', 'status' => 'nullable|string|max:40']);
            if (isset($export['status'])) {
                $query->where('status', $export['status']);
            }
            $columns = ['id', 'name', 'slug', 'category_id', 'brand_id', 'status', 'meta_title', 'meta_description'];
            DB::table('marketplace_audits')->insert(['actor_id' => $request->user()->id, 'action' => 'admin.products.export', 'method' => 'GET', 'entities' => json_encode(['format' => $export['format'], 'seller_id' => $filters['seller'] ?? null, 'filters' => array_keys($filters + $export)], JSON_THROW_ON_ERROR), 'response_status' => 200, 'created_at' => now()]);

            return app(MarketplaceExport::class)->download($query->reorder()->select($columns)->toBase(), $columns, 'marketplace-products', $export['format']);
        }

        return $this->listing($request, $query, 'products');
    }

    public function tracking(Request $request, SellerOrder $group, int $parcel, ParcelTracking $tracking): RedirectResponse
    {
        $tracking->correct($request, $group, $parcel, true);

        return to_route('admin.orders', ['split' => $group->seller_order_number])->with('status', 'Parcel tracking saved.');
    }

    public function approveReplacement(Request $request, int $replacement, Replacements $service): RedirectResponse
    {
        $request->validate(['current_password' => 'required|current_password:web']);
        $service->approve($request->user(), $replacement);

        return back()->with('status', 'Synthetic replacement approved for seller fulfilment.');
    }

    public function showOrder(Request $request, Order $order): View
    {
        $order->load('user:id,name,email');
        $order->load(['sellerOrders.items.variant.product.media', 'sellerOrders.shipments.items', 'histories', 'paymentIntents:id,order_id,provider,status,amount,amount_minor,currency,created_at,provider_payment_id,method,captured_at,failed_at,authorized_at,attempt_id']);
        $label = AdminOrderStatusController::registry()[$order->status] ?? null;
        $extra = ['record' => $order, 'statusLabel' => ($label['active'] ?? false) ? $label['label'] : str($order->status)->headline()];
        $extra['canDocument'] = $request->user()->hasAdminPermission('orders.manage') && ($request->user()->hasRole('super_admin') || $request->user()->hasRole('operations_admin'));
        if ($extra['canDocument']) {
            app(Replacements::class)->describe($order->sellerOrders);
        }
        $canReadNotes = $request->user()->roles()->whereIn('roles.name', ['super_admin', 'operations_admin', 'support_agent'])->exists();
        $extra['publishedNotes'] = $canReadNotes ? DB::table('order_customer_notes')->whereIn('order_id', [$order->id])->latest('id')->get()->groupBy('order_id') : null;
        $extra['notes'] = $canReadNotes ? DB::table('admin_notes')->whereIn('order_id', [$order->id])->latest('id')->get()->groupBy('order_id') : null;
        $cases = DB::table('order_adjustments')->whereIn('seller_order_id', $order->sellerOrders->pluck('id'))->select(['id', 'seller_order_id', 'kind', 'status', 'amount_minor', 'created_at', 'payment_intent_id'])->selectRaw('evidence IS NOT NULL as has_evidence')->get();
        $extra['restored'] = DB::table('stock_movements')->where('reference_type', 'order_adjustment')
            ->whereIn('movement_type', ['order_cancel_restore', 'return_restore'])
            ->whereIn('reference_id', $cases->pluck('id')->map(fn (int $id): string => (string) $id))->groupBy('reference_id')->selectRaw('reference_id, SUM(quantity_change) as units')->pluck('units', 'reference_id');
        $extra['adjustments'] = $cases->groupBy('seller_order_id');
        $extra['events'] = DB::table('adjustment_events')->whereIn('order_adjustment_id', $cases->pluck('id'))->orderBy('id')->get(['order_adjustment_id', 'created_at', 'status'])->groupBy('order_adjustment_id');

        return view('admin.order', $extra);
    }

    public function orders(Request $request): View|StreamedResponse
    {
        if ($request->query('returns') === 'open') {
            $records = DB::table('order_adjustments as cases')
                ->join('seller_orders as sales', 'sales.id', '=', 'cases.seller_order_id')
                ->where('cases.kind', 'return')->whereNotIn('cases.status', ['declined', 'refunded', 'adjusted'])
                ->latest('cases.id')->paginate(AdminPagination::size(), ['cases.id', 'cases.status', 'sales.order_id', 'sales.seller_order_number'])->withQueryString();

            return view('admin.review', ['section' => 'returns', 'records' => $records]);
        }
        $request->validate(['seller_account_id' => 'nullable|integer|min:1', 'status' => ['nullable', Rule::in(AdminOrderStatusController::STATES)]]);
        $filters = $request->validate(['search' => 'nullable|string|max:100', 'customer' => 'nullable|integer|min:1', 'seller' => 'nullable|integer|min:1', 'tracking' => 'nullable|string|max:150', 'split' => 'nullable|string|max:50', 'payment' => 'nullable|string|max:40', 'from' => 'nullable|date_format:Y-m-d', 'until' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')]]);
        $request->validate(['sort' => 'nullable|in:newest,oldest,total,number']);
        $query = Order::with('user:id,name')->withCount('sellerOrders');
        if ($request->filled('seller_account_id')) {
            $query->whereIn('id', ReportFilters::exclusiveOrders($request->integer('seller_account_id')));
        }
        match ($request->input('sort')) {
            'oldest' => $query->orderBy('id'),
            'total' => $query->orderByDesc('grand_total'),
            'number' => $query->orderBy('order_number'),
            default => null,
        };
        if (isset($filters['search'])) {
            $query->where(function (Builder $orders) use ($filters): void {
                $orders->where('order_number', 'like', '%'.$filters['search'].'%')->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', '%'.$filters['search'].'%'));
            });
        }
        if (isset($filters['customer'])) {
            $query->where('user_id', $filters['customer']);
        }
        if (isset($filters['seller']) || isset($filters['tracking']) || isset($filters['split'])) {
            $query->whereHas('sellerOrders', function (Builder $group) use ($filters): void {
                if (isset($filters['seller'])) {
                    $group->where('seller_account_id', $filters['seller']);
                }
                if (isset($filters['split'])) {
                    $group->where('seller_order_number', $filters['split']);
                }
                if (isset($filters['tracking'])) {
                    $group->whereHas('shipments', fn (Builder $shipment) => $shipment->where('tracking_number', $filters['tracking']));
                }
            });
        }
        if (isset($filters['payment'])) {
            $query->where('payment_status', $filters['payment']);
        }
        if (isset($filters['from'])) {
            $query->where('created_at', '>=', $filters['from']);
        }
        if (isset($filters['until'])) {
            $query->where('created_at', '<', $request->date('until')->addDay());
        }

        if ($request->filled('format')) {
            abort_unless($request->user()->hasAdminPermission('finance.view') && $request->user()->hasAdminPermission('reports.view'), 403);
            $export = $request->validate(['format' => 'required|in:csv,xlsx', 'status' => 'nullable|string|max:40']);
            if (isset($export['status'])) {
                $query->where('status', $export['status']);
            }
            $columns = ['id', 'order_number', 'created_at', 'status', 'payment_status', 'currency', 'subtotal', 'discount_total', 'tax_total', 'shipping_total', 'grand_total'];
            DB::table('marketplace_audits')->insert(['actor_id' => $request->user()->id, 'action' => 'admin.orders.export', 'method' => 'GET', 'entities' => json_encode(['format' => $export['format'], 'seller_id' => $filters['seller'] ?? null, 'filters' => array_keys($filters + $export)], JSON_THROW_ON_ERROR), 'response_status' => 200, 'created_at' => now()]);

            return app(MarketplaceExport::class)->download($query->select($columns)->toBase(), $columns, 'marketplace-orders', $export['format']);
        }

        return $this->listing($request, $query, 'orders');
    }

    private function listing(Request $request, Builder $query, string $section): View
    {
        $filters = $request->validate(['status' => 'nullable|string|max:40', 'search' => 'nullable|string|max:220']);
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if ($section === 'sellers') {
            $query->orderBy('id', AdminPagination::direction());
        } elseif ($request->input('sort') !== 'oldest') {
            $query->latest('id');
        }
        $records = $query->paginate(AdminPagination::size())->withQueryString();
        $extra = [];
        if ($section === 'products') {
            $extra['categoryOptions'] = Category::orderBy('name')->pluck('name', 'id');
            $extra['brandOptions'] = Brand::orderBy('name')->pluck('name', 'id');
        }
        if ($section === 'sellers') {
            $extra['reviews'] = DB::table('marketplace_audits')->where('action', 'admin.seller.review')
                ->whereIn('entities->seller_account_id', $records->getCollection()->modelKeys())->latest('id')
                ->get(['actor_id', 'transition', 'created_at', 'entities'])->groupBy(fn (object $row) => json_decode($row->entities, true)['seller_account_id']);
        }
        if ($section === 'orders') {
            $extra['orderLabels'] = AdminOrderStatusController::registry();
            $extra['payments'] = Order::distinct()->orderBy('payment_status')->pluck('payment_status');
        }
        if ($section === 'sellers') {
            $extra['canFinance'] = $request->user()->hasAdminPermission('finance.view');
            $ids = $records->getCollection()->modelKeys();
            $extra['sellerGroups'] = DB::table('seller_groups')->orderBy('name')->pluck('name', 'id');
            $extra['memberships'] = DB::table('seller_group_memberships')->whereIn('seller_account_id', $ids)->get()->keyBy('seller_account_id');
            $extra['profiles'] = DB::table('seller_profiles')->whereIn('seller_account_id', $ids)->latest('id')->get(['id', 'seller_account_id', 'status', 'reviewed_at', 'reviewed_by', 'reason', 'created_at'])->groupBy('seller_account_id');
            $extra['performance'] = DB::table('seller_orders')->whereIn('seller_account_id', $ids)
                ->selectRaw('seller_account_id, status, count(*) as orders')->groupBy('seller_account_id', 'status')->get()->groupBy('seller_account_id');
            $extra['returnCounts'] = DB::table('order_adjustments as cases')->join('seller_orders as sales', 'sales.id', '=', 'cases.seller_order_id')
                ->whereIn('sales.seller_account_id', $ids)->where('cases.kind', 'return')->groupBy('sales.seller_account_id')
                ->selectRaw('sales.seller_account_id, count(distinct cases.seller_order_id) as affected')->pluck('affected', 'seller_account_id');
        }

        return view('admin.review', $extra + ['section' => $section, 'records' => $records, 'canReview' => $request->user()->hasAdminPermission($section.'.approve'), 'canSuspend' => $request->user()->hasAdminPermission('sellers.suspend')]);
    }

    public function reviewSeller(Request $request, int $seller, SellerReviewController $reviews): RedirectResponse
    {
        $data = $request->validate(['decision' => 'required|in:approved,rejected,suspended', 'reason' => 'required|string|max:500']);
        $status = $data['decision'];
        if ($status === 'suspended') {
            abort_unless($request->user()->hasAdminPermission('sellers.suspend'), 403);
        }
        DB::transaction(function () use ($request, $reviews, $seller, $status, $data): void {
            $account = SellerAccount::lockForUpdate()->findOrFail($seller);
            abort_if($account->users()->whereKey($request->user()->id)->exists(), 403);
            $request->merge(['reviewer_note' => $data['reason']]);
            match ($status) {
                'approved' => $reviews->approve($request, $account),
                'rejected' => $reviews->reject($request, $account),
                'suspended' => $reviews->suspend($request, $account),
            };
            $account->fresh()->update(['reviewer_note' => $data['reason']]);
            $this->audit($request, 'seller_account_id', $seller, $status);
        });

        return back()->with('status', 'Seller review recorded.');
    }

    public function featureCategory(Request $request, int $category): RedirectResponse
    {
        $fields = $this->placement($request);
        DB::transaction(function () use ($request, $category, $fields): void {
            $item = Category::lockForUpdate()->findOrFail($category);
            abort_unless($item->is_active && ! $item->parent_id, 409);
            $item->forceFill($fields)->save();
            $this->audit($request, 'category_id', $category, $fields['featured_position'] ? 'featured' : 'unfeatured');
        });

        return back()->with('status', 'Category placement updated.');
    }

    /** @return array{featured_position:int|string|null, featured_from:?string, featured_until:?string} */
    private function placement(Request $request): array
    {
        $fields = $request->validate(['featured_position' => 'present|nullable|integer|min:1|max:100000', 'featured_from' => 'nullable|date_format:Y-m-d\TH:i', 'featured_until' => ['nullable', 'date_format:Y-m-d\TH:i', Rule::when($request->filled('featured_from'), 'after:featured_from')]]);

        if ($fields['featured_position'] === null) {
            return ['featured_position' => null, 'featured_from' => null, 'featured_until' => null];
        }

        return $fields + ['featured_from' => null, 'featured_until' => null];
    }

    private const METADATA_RULES = ['meta_title' => 'present|nullable|string|max:160', 'meta_description' => 'present|nullable|string|max:320'];

    public function metadata(Request $request, int $product): RedirectResponse
    {
        return $this->saveMetadata($request, [$product => $request->validate(self::METADATA_RULES)]);
    }

    public function importMetadata(Request $request): RedirectResponse
    {
        $request->validate(['sheet' => 'required|file|extensions:csv|mimes:csv,txt|max:256']);
        $file = $request->file('sheet')->openFile();
        $rows = [];
        $header = $file->fgetcsv(',', '"', '');
        $columns = ['id', 'meta_title', 'meta_description'];
        if ($header !== $columns && $header !== [...$columns, 'description']) {
            return back()->withErrors(['sheet' => 'Expected id,meta_title,meta_description with an optional final description column.']);
        }
        while (! $file->eof()) {
            $row = $file->fgetcsv(',', '"', '');
            if ($row === false || $row === [null]) {
                continue;
            }
            if (count($row) !== count($header) || count($rows) >= 100 || ! preg_match('/^[1-9][0-9]{0,17}$/D', $row[0]) || isset($rows[$row[0]]) || ! mb_check_encoding($row, 'UTF-8') || str_contains(implode('', $row), "\0")) {
                return back()->withErrors(['sheet' => 'Use up to 100 UTF-8 rows matching the header with unique positive product IDs.']);
            }
            $rows[$row[0]] = ['meta_title' => trim($row[1]) === '' ? null : trim($row[1]), 'meta_description' => trim($row[2]) === '' ? null : trim($row[2])];
            if (isset($row[3])) {
                $rows[$row[0]]['description'] = trim($row[3]) === '' ? null : trim($row[3]);
            }
        }
        validator(['rows' => $rows], ['rows' => 'required|array|min:1', 'rows.*.meta_title' => self::METADATA_RULES['meta_title'], 'rows.*.meta_description' => self::METADATA_RULES['meta_description'], 'rows.*.description' => 'sometimes|nullable|string|max:50000'])->validate();

        return $this->saveMetadata($request, $rows);
    }

    /** @param array<int,array{meta_title:?string,meta_description:?string,description?:?string}> $rows */
    private function saveMetadata(Request $request, array $rows): RedirectResponse
    {
        DB::transaction(function () use ($request, $rows): void {
            $products = Product::whereKey(array_keys($rows))->orderBy('id')->lockForUpdate()->get();
            abort_unless($products->count() === count($rows), 404);
            $memberships = $request->user()->sellerAccounts()->get()->modelKeys();
            foreach ($products as $item) {
                abort_unless($item->status === 'approved', 409);
                abort_if($item->created_by === $request->user()->id || in_array($item->created_by_seller_account_id, $memberships, true), 403);
                $item->forceFill($rows[$item->id])->save();
                $this->audit($request, 'product_id', $item->id, 'metadata');
            }
        });

        return back()->with('status', 'Product metadata saved.');
    }

    public function feature(Request $request, int $product): RedirectResponse
    {
        $fields = $this->placement($request);
        DB::transaction(function () use ($request, $product, $fields): void {
            $item = Product::lockForUpdate()->findOrFail($product);
            abort_unless($item->status === 'approved', 409);
            abort_if($item->created_by === $request->user()->id || $request->user()->sellerAccounts()->whereKey($item->created_by_seller_account_id)->exists(), 403);
            $item->forceFill($fields)->save();
            $this->audit($request, 'product_id', $product, $fields['featured_position'] ? 'featured' : 'unfeatured');
        });

        return back()->with('status', 'Homepage placement updated.');
    }

    public function bulkReview(Request $request, ProductModerationController $reviews): RedirectResponse
    {
        $data = $request->validate(['products' => 'required|array|min:1|max:15', 'products.*' => 'required|integer|min:1|distinct', 'decision' => 'required|in:approved,rejected', 'reason' => 'required_if:decision,rejected|nullable|string|max:500']);
        $ids = array_map('intval', $data['products']);
        sort($ids);
        DB::transaction(function () use ($ids, $reviews, $request, $data): void {
            foreach ($ids as $id) {
                $this->moderate($request, $id, $reviews, $data['decision']);
            }
        }, 3);

        return back()->with('status', 'Selected product reviews recorded.');
    }

    public function reviewProduct(Request $request, int $product, ProductModerationController $reviews): RedirectResponse
    {
        $data = $request->validate(['decision' => 'required|in:approved,rejected,inactive,archived', 'reason' => 'required_unless:decision,approved|nullable|string|max:500']);
        DB::transaction(fn () => $this->moderate($request, $product, $reviews, $data['decision']));

        return back()->with('status', 'Product review recorded.');
    }

    private function moderate(Request $request, int $product, ProductModerationController $reviews, string $status): void
    {
        $item = Product::lockForUpdate()->findOrFail($product);
        abort_if($item->created_by === $request->user()->id || $request->user()->sellerAccounts()->whereKey($item->created_by_seller_account_id)->exists(), 403);
        if (in_array($status, ['inactive', 'archived'], true)) {
            abort_unless($item->status === 'approved', 409);
            $request->merge(['status' => $status]);
            $reviews->setStatus($request, $item);
        } elseif ($status === 'approved') {
            $reviews->approve($request, $item);
        } else {
            $reviews->reject($request, $item);
        }
        $this->audit($request, 'product_id', $product, $status);
    }

    private function audit(Request $request, string $key, int $id, string $status): void
    {
        DB::table('marketplace_audits')->insert(['actor_id' => $request->user()->id, 'action' => $request->route()->getName(), 'method' => 'POST', 'entities' => json_encode([$key => $id], JSON_THROW_ON_ERROR), 'transition' => $status, 'response_status' => 302, 'created_at' => now()]);
    }
}
