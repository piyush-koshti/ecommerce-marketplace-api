<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    public const CUSTOMER_COLUMNS = [
        'id', 'category_id', 'brand_id', 'name', 'slug', 'description', 'tax_classification_code',
        'status', 'created_at', 'updated_at', 'featured_position', 'featured_from', 'featured_until',
        'meta_title', 'meta_description',
    ];

    public static function storefrontQuery(): Builder
    {
        return self::query()->where('status', 'approved')
            ->whereHas('category', fn (Builder $category) => $category->where('is_active', true))
            ->where(fn (Builder $q) => $q->whereNull('brand_id')->orWhereHas('brand', fn (Builder $brand) => $brand->where('is_active', true)))
            ->whereHas('variants', fn ($v) => $v->where('is_active', true)->whereHas('offers', fn ($o) => $o->where('status', 'active')
                ->whereHas('sellerAccount', fn ($s) => $s->where('status', 'approved'))
                ->whereHas('inventory', fn ($i) => $i->whereRaw('quantity_on_hand > quantity_reserved + quantity_damaged'))));
    }

    protected $fillable = [
        'created_by_seller_account_id', 'category_id', 'brand_id', 'created_by',
        'approved_by', 'name', 'slug', 'description', 'tax_classification_code',
        'status', 'moderation_note', 'submitted_at', 'approved_at',
    ];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'approved_at' => 'datetime', 'featured_from' => 'datetime', 'featured_until' => 'datetime'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(ProductMedia::class)->orderBy('sort_order');
    }
}
