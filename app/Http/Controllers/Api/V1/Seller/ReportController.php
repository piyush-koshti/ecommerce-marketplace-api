<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Http\Controllers\Controller;
use App\Models\SellerAccount;
use App\Services\FinancialTotals;
use App\Services\MarketplaceExport;
use App\Services\ReportFilters;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function show(Request $request, SellerAccount $sellerAccount, string $report): JsonResponse|StreamedResponse
    {
        $seller = $sellerAccount->id;
        abort_unless($sellerAccount->status === 'approved' && $request->user()->hasVerifiedEmail() &&
            $sellerAccount->users()->whereKey($request->user()->id)->wherePivot('status', 'active')->wherePivot('membership_role', 'owner')->exists(), 404);
        $dates = $request->validate([...ReportFilters::dates($request, 'to'), 'seller_account_id' => ['nullable', 'integer', Rule::in([$seller])], 'format' => ['nullable', 'in:csv,xlsx'], 'totals' => 'nullable|boolean', 'status' => 'nullable|string|max:40', 'page' => ['sometimes', 'integer', 'min:1']]);
        $groups = DB::table('seller_orders as s')->where('s.seller_account_id', $seller);
        $stock = DB::table('seller_offers as o')->join('inventory_items as i', 'i.seller_offer_id', '=', 'o.id')->where('o.seller_account_id', $seller);
        [$query,$date,$key] = match ($report) {
            'settlement-batches' => [DB::table('seller_settlements')->where('seller_account_id', $seller)->select('id', 'status', 'net_minor', 'created_at', 'updated_at'), 'created_at', 'id'],
            'reconciliation' => [$groups->join('seller_ledger as l', 'l.seller_order_id', '=', 's.id')->where('l.seller_account_id', $seller)
                ->leftJoin('settlement_entries as e', 'e.claimed_ledger_id', '=', 'l.id')
                ->leftJoin('seller_settlements as b', function ($join) use ($seller): void {
                    $join->on('b.id', '=', 'e.seller_settlement_id')->where('b.seller_account_id', $seller);
                })->select('s.seller_order_number', 'l.event_key', 'l.amount_minor', 'l.commission_minor', 'b.id as statement_id', 'l.created_at')
                ->selectRaw("l.amount_minor-l.commission_minor as net_minor, CASE WHEN l.commission_minor IS NULL OR (e.claimed_ledger_id IS NOT NULL AND (b.id IS NULL OR e.ledger_id<>l.id)) THEN 'review' ELSE COALESCE(b.status,'unclaimed') END AS reconciliation"), 'l.created_at', 'l.id'],
            'settlements' => [$groups->join('seller_ledger as l', 'l.seller_order_id', '=', 's.id')->join('orders as parent', 'parent.id', '=', 's.order_id')->where('l.seller_account_id', $seller)
                ->select('s.seller_order_number', 's.status as fulfilment', 'parent.payment_method', 'parent.payment_status', 'l.hold_days', 'l.created_at')
                ->selectSub(DB::table('shipments')->whereColumn('seller_order_id', 's.id')->selectRaw('MAX(delivered_at)'), 'delivered_at')
                ->selectSub(DB::table('cod_collections')->whereColumn('seller_order_id', 's.id')->select('amount_minor'), 'collected_minor')
                ->whereNull('l.order_adjustment_id')->where('l.event_key', 'like', 'order-%')
                ->selectSub(DB::table('seller_ledger as entries')->whereColumn('entries.seller_order_id', 's.id')->where('entries.seller_account_id', $seller)->selectRaw('SUM(amount_minor-commission_minor)'), 'net_minor'), 'l.created_at', 'l.id'],
            'commissions' => [$groups->join('seller_ledger as l', 'l.seller_order_id', '=', 's.id')->where('l.seller_account_id', $seller)->select('s.seller_order_number', 'l.event_key', 'l.created_at', 'l.amount_minor', 'l.commission_minor', 'l.lines as calculation')->selectRaw('l.amount_minor-l.commission_minor as net_minor'), 'l.created_at', 'l.id'],
            'sales' => [$groups->join('seller_ledger as l', 'l.seller_order_id', '=', 's.id')->where('l.seller_account_id', $seller)
                ->select('s.seller_order_number', 'l.created_at', 'l.event_key', 'l.amount_minor', 'l.commission_minor', 'l.hold_days')->selectRaw('l.amount_minor-l.commission_minor as net_minor'), 'l.created_at', 'l.id'],
            'orders' => [$groups->select('s.seller_order_number', 's.status', 's.created_at'), 's.created_at', 's.id'],
            'products' => [$groups->join('order_items as t', 't.seller_order_id', '=', 's.id')->whereNotIn('s.status', ['expired', 'pending_payment'])
                ->select('t.seller_sku', 't.product_name')->selectRaw('SUM(t.quantity) as units_ordered, SUM(t.line_total) as ordered_gross')->groupBy('t.seller_sku', 't.product_name'), 's.created_at', 't.seller_sku'],
            'returns','refunds' => [$groups->join('order_adjustments as a', 'a.seller_order_id', '=', 's.id')
                ->when($report === 'returns', fn ($q) => $q->where('a.kind', 'return'), fn ($q) => $q->whereIn('a.status', ['refund_pending', 'approved', 'refund_denied', 'refunded']))
                ->select('s.seller_order_number', 'a.kind', 'a.amount_minor', 'a.status', 'a.created_at'), 'a.created_at', 'a.id'],
            'catalogue' => [$stock->join('product_variants as v', 'v.id', '=', 'o.product_variant_id')->join('products as p', 'p.id', '=', 'v.product_id')
                ->select('o.seller_sku', 'o.price', 'i.quantity_on_hand', 'p.name', 'p.slug', 'p.category_id', 'p.brand_id', 'p.description', 'v.name as variant', 'v.attribute_values', 'o.condition', 'o.status', 'p.status as product_status', 'o.updated_at'), 'o.updated_at', 'o.id'],
            'inventory' => [$stock->select('o.seller_sku', 'o.price', 'o.status', 'i.quantity_on_hand', 'i.quantity_reserved', 'i.quantity_damaged', 'i.low_stock_threshold', 'i.updated_at'), 'i.updated_at', 'i.id'],
            'movements' => [$stock->join('stock_movements as m', 'm.inventory_item_id', '=', 'i.id')->select('o.seller_sku', 'm.created_at', 'm.movement_type', 'm.quantity_before', 'm.quantity_after', 'm.reason'), 'm.created_at', 'm.id'],
            'payouts' => [DB::table('seller_payouts')->where('seller_account_id', $seller)->select('id', 'amount_minor', 'status', 'created_at'), 'created_at', 'id'],
            'coupons' => [DB::table('coupon_redemptions as r')->join('checkout_rules as c', 'c.id', '=', 'r.checkout_rule_id')->join('seller_orders as s', 's.order_id', '=', 'r.order_id')
                ->where('c.scope', $seller)->where('s.seller_account_id', $seller)->select('c.code', 's.seller_order_number', 'r.created_at'), 'r.created_at', 'r.id'],
            default => abort(404),
        };
        ReportFilters::period($query, $request, $date, 'to');
        if (isset($dates['status'])) {
            abort_unless(in_array($report, ['payouts', 'settlement-batches', 'orders', 'refunds', 'returns'], true), 422, 'Status is unavailable for this report.');
            $query->where(in_array($report, ['returns', 'refunds'], true) ? 'a.status' : 'status', $dates['status']);
        }
        $query->orderByDesc($key);
        if ($report === 'products') {
            $query->orderBy('t.product_name');
        }
        $totals = FinancialTotals::forReport(match ($report) {
            'commissions' => 'commissions-earned',
            'settlements' => 'settlement-eligibility',
            default => $report,
        });
        if (! isset($dates['format'])) {
            if ($totals) {
                foreach ((clone $query)->lazy(500) as $row) {
                    $totals->add($row);
                }
            }
            $page = $query->paginate(25)->withQueryString();

            return ApiResponse::success($page->toArray() + ['totals' => $totals?->rows()])->header('Cache-Control', 'private, no-store');
        }

        $export = app(MarketplaceExport::class);
        $rows = $this->exportRows($query->lazy(500), $request->boolean('totals') ? $totals : null);

        return $export->stream($rows, $report, $dates['format']);
    }

    /** @param iterable<object> $records
     * @return \Generator<int,list<mixed>>
     */
    private function exportRows(iterable $records, ?FinancialTotals $totals): \Generator
    {
        $columns = [];
        foreach ($records as $row) {
            if (! $columns) {
                $columns = array_keys((array) $row);
                yield $columns;
            }
            $totals?->add($row);
            yield array_values((array) $row);
        }
        if (! $columns) {
            yield ['No matching records'];
        } elseif ($totals) {
            yield from $totals->footers($columns);
        }
    }
}
