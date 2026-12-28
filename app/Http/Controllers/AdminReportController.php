<?php

namespace App\Http\Controllers;

use App\Services\MarketplaceExport;
use App\Services\ReportFilters;
use App\Support\AdminPagination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    private const GROUPS = [
        'sales' => ['DATE(o.created_at)' => 'sales_day'],
        'orders' => ['o.order_number' => 'order_number', 's.seller_order_number' => 'seller_order', 's.status' => 'status'],
        'products' => ['p.id' => 'product_id', 'p.name' => 'product'],
        'categories' => ['c.id' => 'category_id', 'c.name' => 'category'],
        'sellers' => ['s.seller_account_id' => 'seller_id', 'a.legal_business_name' => 'seller'],
        'coupons' => ['r.checkout_rule_id' => 'rule_id', 'cr.code' => 'coupon'],
        'customers' => ['o.user_id' => 'customer_id'],
        'groups' => ['g.id' => 'group_id', 'g.name' => 'customer_group'],
    ];

    public function index(Request $request, MarketplaceExport $export): View|StreamedResponse
    {
        $groups = self::GROUPS;
        if (! $request->user()->hasAdminPermission('customers.view')) {
            unset($groups['customers'], $groups['groups']);
        }
        $statuses = DB::table('seller_orders')->distinct()->orderBy('status')->pluck('status');
        $request->validate([
            ...ReportFilters::dates($request),
            'report' => ['sometimes', 'string', Rule::in(array_keys($groups))],
            'category_id' => 'nullable|integer|min:1|exists:categories,id',
            'seller_account_id' => 'nullable|integer|min:1',
            'status' => ['nullable', 'string', Rule::in($statuses->all())],
            'sort' => 'sometimes|in:gross,units,orders',
            'direction' => 'sometimes|in:asc,desc',
            'page' => 'sometimes|integer|min:1',
            'format' => 'nullable|in:csv,xlsx',
        ]);
        $report = $request->input('report', 'sales');
        $dimensions = $groups[$report];
        $lines = DB::table('order_items as i')
            ->join('seller_orders as s', 's.id', '=', 'i.seller_order_id')
            ->join('orders as o', 'o.id', '=', 's.order_id')
            ->join('product_variants as v', 'v.id', '=', 'i.product_variant_id')
            ->join('products as p', 'p.id', '=', 'v.product_id')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id');
        if ($report === 'sellers') {
            $lines->join('seller_accounts as a', 'a.id', '=', 's.seller_account_id');
        }
        if ($report === 'coupons') {
            $lines->join('coupon_redemptions as r', 'r.order_id', '=', 'o.id')->join('checkout_rules as cr', 'cr.id', '=', 'r.checkout_rule_id')->whereRaw('(cr.scope=0 OR cr.scope=s.seller_account_id)');
        }
        if (in_array($report, ['customers', 'groups'], true)) {
            $lines->whereNotNull('o.user_id');
        }
        if ($report === 'groups') {
            $lines->leftJoin('customer_memberships as m', 'm.user_id', '=', 'o.user_id')
                ->leftJoin('customer_groups as g', 'g.id', '=', DB::raw('COALESCE(m.group_id, (SELECT id FROM customer_groups WHERE active=1 AND default_slot=1))'));
        }
        ReportFilters::period($lines, $request, 'o.created_at');
        foreach (['seller_account_id', 'status'] as $filter) {
            if ($request->filled($filter)) {
                $lines->where('s.'.$filter, $request->input($filter));
            }
        }
        if ($request->filled('category_id')) {
            $lines->whereIn('p.category_id', ReportFilters::categoryIds($request->integer('category_id')));
        }
        $lines->selectRaw('o.currency, COUNT(DISTINCT o.id) as orders, SUM(i.quantity) as units, ROUND(SUM(i.line_total),2) as gross')->groupBy('o.currency');
        $query = clone $lines;
        foreach ($dimensions as $expression => $alias) {
            $query->selectRaw("$expression as $alias")->groupByRaw($expression);
        }
        $query->orderBy($request->input('sort', 'gross'), $request->input('direction', 'desc'))->orderBy('o.currency');
        foreach ($dimensions as $alias) {
            $query->orderBy($alias);
        }
        $columns = [...array_values($dimensions), 'currency', 'orders', 'units', 'gross'];
        $totals = $lines->orderBy('o.currency')->get();
        if ($request->filled('format')) {
            DB::table('marketplace_audits')->insert(['action' => 'admin.reports.export', 'actor_id' => $request->user()->id, 'method' => 'GET', 'entities' => json_encode(['report' => $report, ...$request->only('from', 'until', 'seller_account_id', 'category_id', 'status', 'format')], JSON_THROW_ON_ERROR), 'response_status' => 200, 'created_at' => now()]);
            $rows = (function () use ($query, $columns, $totals, $dimensions): \Generator {
                yield $columns;
                foreach ($query->lazy(500) as $row) {
                    yield array_map(fn (string $key): mixed => $row->$key, $columns);
                }
                foreach ($totals as $total) {
                    yield ['Total', ...array_fill(0, count($dimensions) - 1, ''), $total->currency, $total->orders, $total->units, $total->gross];
                }
            })();

            return $export->stream($rows, $report, $request->input('format'));
        }
        $categories = DB::table('categories')->orderBy('name')->get(['id', 'name']);
        $rows = $query->paginate(AdminPagination::size())->withQueryString();

        return view('admin.reports', compact('rows', 'columns', 'groups', 'report', 'statuses', 'categories', 'totals'));
    }
}
