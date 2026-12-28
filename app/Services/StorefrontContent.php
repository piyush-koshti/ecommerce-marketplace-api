<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class StorefrontContent
{
    public const PAGES = ['about-us' => 'About us', 'contact-us' => 'Contact us', 'privacy-policy' => 'Privacy policy', 'terms-and-conditions' => 'Terms and conditions', 'shipping-policy' => 'Shipping policy', 'return-and-refund-policy' => 'Return and refund policy'];

    /** @return array<string,string|bool|int|null> */
    public function settings(): array
    {
        $attributes = request()->attributes;
        if (! $attributes->has('marketplace_preferences')) {
            $settings = Schema::hasTable('marketplace_preferences') ? DB::table('marketplace_preferences')->latest('id')->value('settings') : null;
            $attributes->set('marketplace_preferences', $settings ? json_decode($settings, true, flags: JSON_THROW_ON_ERROR) : []);
        }

        return $attributes->get('marketplace_preferences');
    }

    /** @param Collection<int, Product> $products */
    public function attachProductImages(Collection $products): void
    {
        $visible = $products->where('status', 'approved');
        $visible->load(['media' => fn ($query) => $query->where('disk', 'public')->orderBy('id')->limit(1)]);
        foreach ($visible as $product) {
            $image = $product->media->first();
            $product->setAttribute('image_url', $image ? Storage::disk('public')->url($image->path) : null);
            $product->unsetRelation('media');
        }
    }

    public function published(string $kind): Builder
    {
        $at = now();

        return DB::table('storefront_content')->where('kind', $kind)->where('active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $at))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $at))
            ->orderBy('position')->orderBy('id');
    }
}
