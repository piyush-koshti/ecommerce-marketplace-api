<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Http\Controllers\Controller;
use App\Models\SellerAccount;
use App\Support\Api\ApiResponse;
use App\Support\CsvCell;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function show(Request $request, SellerAccount $sellerAccount, string $report): JsonResponse|StreamedResponse
    {
        $seller = $sellerAccount->id;
        abort_unless($sellerAccount->status === 'approved' && $request->user()->hasVerifiedEmail() &&
            $sellerAccount->users()->whereKey($request->user()->id)->wherePivot('status', 'active')->wherePivot('membership_role', 'owner')->exists(), 404);
        $dates = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d'], 'format' => ['nullable', 'in:csv'], 'page' => ['sometimes', 'integer', 'min:1']]);
        $groups = DB::table('seller_orders as s')->where('s.seller_account_id', $seller);
        $stock = DB::table('seller_offers as o')->join('inventory_items as i', 'i.seller_offer_id', '=', 'o.id')->where('o.seller_account_id', $seller);
        [$query,$date,$key] = match ($report) {
            'settlements' => [$groups->join('seller_ledger as l', 'l.seller_order_id', '=', 's.id')->join('orders as parent', 'parent.id', '=', 's.order_id')->where('l.seller_account_id', $seller)
                ->select('s.seller_order_number', 's.status as fulfilment', 'parent.payment_method', 'parent.payment_status', 'l.hold_days', 'l.created_at')
                ->selectSub(DB::table('shipments')->whereColumn('seller_order_id', 's.id')->selectRaw('MAX(delivered_at)'), 'delivered_at')
                ->selectSub(DB::table('cod_collections')->whereColumn('seller_order_id', 's.id')->select('amount_minor'), 'collected_minor')
                ->whereNull('l.order_adjustment_id')->where('l.event_key', 'like', 'order-%')
                ->selectSub(DB::table('seller_ledger as entries')->whereColumn('entries.seller_order_id', 's.id')->where('entries.seller_account_id', $seller)->selectRaw('SUM(amount_minor-commission_minor)'), 'net_minor'), 'l.created_at', 'l.id'],
            'commissions' => [$groups->join('seller_ledger as l', 'l.seller_order_id', '=', 's.id')->where('l.seller_account_id', $seller)->select('s.seller_order_number', 'l.event_key', 'l.created_at', 'l.amount_minor', 'l.commission_minor', 'l.lines as calculation'), 'l.created_at', 'l.id'],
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
        if (! empty($dates['from'])) {
            $query->where($date, '>=', $dates['from']);
        }
        if (! empty($dates['to'])) {
            $query->where($date, '<', Carbon::parse($dates['to'])->addDay());
        }
        $query->orderByDesc($key);
        if (($dates['format'] ?? null) !== 'csv') {
            return ApiResponse::success($query->paginate(25))->header('Cache-Control', 'private, no-store');
        }

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'wb');
            $first = true;
            foreach ($query->lazy(500) as $row) {
                if ($first) {
                    fputcsv($out, array_keys((array) $row), ',', '"', '');
                    $first = false;
                }
                $values = array_map(CsvCell::format(...), (array) $row);
                fputcsv($out, $values, ',', '"', '');
            }
            fclose($out);
        }, $report.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
