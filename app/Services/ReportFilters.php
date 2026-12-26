<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder as ModelQuery;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class ReportFilters
{
    /** @return array<string,list<mixed>> */
    public static function dates(Request $request, string $end = 'until'): array
    {
        return ['from' => ['nullable', 'date_format:Y-m-d'], $end => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')]];
    }

    public static function period(Builder|ModelQuery $query, Request $request, string $column = 'created_at', string $end = 'until', ?string $timezone = null): void
    {
        if ($request->filled('from')) {
            $query->where($column, '>=', $request->date('from', '!Y-m-d', $timezone)->startOfDay()->setTimezone(config('app.timezone')));
        }
        if ($request->filled($end)) {
            $query->where($column, '<', $request->date($end, '!Y-m-d', $timezone)->addDay()->startOfDay()->setTimezone(config('app.timezone')));
        }
    }

    /** @return list<int> */
    public static function categoryIds(int $category): array
    {
        $children = DB::table('categories')->get(['id', 'parent_id'])->groupBy('parent_id');
        $queue = [$category];
        $ids = [];
        while ($queue) {
            $id = array_pop($queue);
            if (isset($ids[$id])) {
                continue;
            }
            $ids[$id] = $id;
            foreach ($children->get($id, []) as $child) {
                $queue[] = $child->id;
            }
        }

        return array_values($ids);
    }

    public static function exclusiveOrders(int $seller): Builder
    {
        return DB::table('seller_orders')->select('order_id')->groupBy('order_id')
            ->havingRaw('MIN(seller_account_id)=? AND MAX(seller_account_id)=?', [$seller, $seller]);
    }
}
