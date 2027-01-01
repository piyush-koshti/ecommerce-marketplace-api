<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\SellerOffer;
use App\Services\MarketplaceExport;
use App\Services\ReportFilters;
use App\Support\AdminPagination;
use App\Support\MarketplaceLabels;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminInventoryController extends Controller
{
    public function adjust(Request $request, SellerOffer $offer): RedirectResponse
    {
        $data = $request->validate(['current_password' => 'required|current_password:web', 'quantity_change' => 'required|integer|not_in:0|between:-1000000,1000000', 'reason' => 'required|string|max:500', 'reference_id' => 'required|uuid', 'version' => 'required|integer|min:0']);
        abort_if($request->user()->sellerAccounts()->whereKey($offer->seller_account_id)->exists(), 403);
        DB::transaction(function () use ($request, $offer, $data): void {
            $item = InventoryItem::adjustStock($offer, $request->user(), ['quantity_change' => $data['quantity_change'], 'reason' => $data['reason'], 'reference_type' => 'admin_correction', 'reference_id' => strtolower($data['reference_id'])], (int) $data['version']);
            DB::table('marketplace_audits')->insert(['action' => 'admin.inventory.adjust', 'actor_id' => $request->user()->id, 'method' => 'POST', 'entities' => json_encode(['inventory_item_id' => $item->id, 'seller_offer_id' => $offer->id, 'movement_id' => $item->movements()->max('id')], JSON_THROW_ON_ERROR), 'response_status' => 302, 'created_at' => now()]);
        }, 3);

        return back()->with('status', 'Inventory correction recorded.');
    }

    public function index(Request $request): View|StreamedResponse
    {
        $filters = $request->validate([...ReportFilters::dates($request), 'category_id' => 'nullable|integer|min:1|exists:categories,id', 'seller_account_id' => 'nullable|integer|min:1', 'product_id' => 'nullable|integer|min:1', 'product_variant_id' => 'nullable|integer|min:1', 'seller_offer_id' => 'nullable|integer|min:1', 'state' => 'nullable|in:threshold,low,empty,available,review', 'movements' => 'nullable|boolean', 'format' => 'nullable|in:csv,xlsx']);
        $stock = InventoryItem::query()->join('seller_offers as o', 'o.id', '=', 'inventory_items.seller_offer_id')
            ->join('product_variants as v', 'v.id', '=', 'o.product_variant_id')
            ->leftJoin('products as p', 'p.id', '=', 'v.product_id')
            ->leftJoin('seller_accounts as seller', 'seller.id', '=', 'o.seller_account_id')
            ->select(['p.name as product_name', 'v.name as variant_name', DB::raw("COALESCE(NULLIF(seller.display_name, ''), seller.legal_business_name) as seller_name"), 'inventory_items.id', 'o.seller_account_id', 'v.product_id', 'o.product_variant_id', 'seller_offer_id', 'o.seller_sku', 'quantity_on_hand', 'quantity_reserved', 'quantity_damaged', 'low_stock_threshold'])
            ->withReconciliation();
        ReportFilters::period($stock, $request, 'inventory_items.updated_at');
        if ($request->filled('category_id')) {
            $stock->whereIn('p.category_id', ReportFilters::categoryIds($request->integer('category_id')));
        }
        $available = 'CAST(quantity_on_hand AS SIGNED) - CAST(quantity_reserved AS SIGNED) - CAST(quantity_damaged AS SIGNED)';
        $checked = DB::query()->fromSub($stock, 'stock')
            ->selectRaw("stock.*, CASE WHEN $available > 0 THEN $available ELSE 0 END as available, CASE WHEN active_holds <> quantity_reserved OR $available < 0 OR COALESCE(last_count,0) <> quantity_on_hand THEN 1 ELSE 0 END as discrepancy");
        $query = DB::query()->fromSub($checked, 'checked_stock');
        $fields = ['seller_account_id', 'product_id', 'product_variant_id', 'seller_offer_id'];
        foreach ($fields as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        match ($filters['state'] ?? null) {
            'threshold' => $query->whereColumn('available', '<=', 'low_stock_threshold'),
            'low' => $query->where('available', '>', 0)->whereColumn('available', '<=', 'low_stock_threshold'),
            'available' => $query->where('available', '>', 0),
            'empty' => $query->where('available', 0),
            'review' => $query->where('discrepancy', 1),
            default => null,
        };
        if (isset($filters['format'])) {
            DB::table('marketplace_audits')->insert(['action' => 'admin.inventory.export', 'actor_id' => $request->user()->id, 'method' => 'GET', 'entities' => json_encode(array_intersect_key($filters, array_flip([...$fields, 'category_id', 'movements', 'state', 'from', 'until'])), JSON_THROW_ON_ERROR), 'response_status' => 200, 'created_at' => now()]);

            if ($request->boolean('movements')) {
                $history = DB::table('stock_movements')->whereIn('inventory_item_id', $query->select('id'));

                return app(MarketplaceExport::class)->download($history, ['id', 'inventory_item_id', 'created_at', 'movement_type', 'quantity_before', 'quantity_after'], 'stock-movements', $filters['format']);
            }

            return app(MarketplaceExport::class)->download($query, ['id', 'seller_account_id', 'product_id', 'product_variant_id', 'seller_offer_id', 'seller_sku', 'quantity_on_hand', 'quantity_reserved', 'quantity_damaged', 'low_stock_threshold', 'active_holds', 'last_count', 'available', 'discrepancy'], 'inventory', $filters['format']);
        }
        $items = $query->orderBy('id', AdminPagination::direction())->paginate(AdminPagination::size())->withQueryString();
        $movements = null;
        $version = null;
        if (isset($filters['seller_offer_id']) && $items->isNotEmpty()) {
            $version = InventoryItem::whereKey($items->first()->id)->where('quantity_on_hand', $items->first()->quantity_on_hand)->value('lock_version');
            $movements = DB::table('stock_movements')->where('inventory_item_id', $items->first()->id)->orderBy('id', AdminPagination::direction())->paginate(AdminPagination::size(), ['created_at', 'movement_type', 'quantity_before', 'quantity_after'], 'history')->withQueryString();
        }

        $stockLabels = MarketplaceLabels::display(true);

        return view('admin.inventory', compact('stockLabels', 'items', 'fields', 'movements', 'version'));
    }
}
