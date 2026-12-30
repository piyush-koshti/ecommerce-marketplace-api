<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class AdminPagination
{
    public const SIZES = [10, 25, 50, 100];

    public static function listing(Builder|EloquentBuilder $query, string $labelColumn = 'name'): LengthAwarePaginator
    {
        $filters = request()->validate(['sort' => 'nullable|string|in:name,reverse,newest,oldest']);
        match ($filters['sort'] ?? null) {
            'name' => $query->reorder($labelColumn)->orderBy('id'),
            'reverse' => $query->reorder($labelColumn, 'desc')->orderBy('id'),
            'newest' => $query->reorder('id', 'desc'),
            'oldest' => $query->reorder('id'),
            default => null,
        };

        return $query->paginate(self::size())->withQueryString();
    }

    public static function direction(): string
    {
        return request()->query('sequence') === 'oldest' ? 'asc' : 'desc';
    }

    public static function size(): int
    {
        $size = filter_var(request()->query('per_page'), FILTER_VALIDATE_INT);

        return in_array($size, self::SIZES, true) ? $size : 10;
    }
}
