<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\StorefrontContent;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:120'],
            'category_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ]);

        $search = trim((string) ($validated['q'] ?? ''));
        $categoryId = isset($validated['category_id']) ? (int) $validated['category_id'] : null;

        $categories = Category::query()
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->when(Schema::hasColumn('categories', 'featured_position'), fn (Builder $query) => $query
                ->orderByRaw('CASE WHEN featured_position IS NOT NULL AND (featured_from IS NULL OR featured_from <= ?) AND (featured_until IS NULL OR featured_until > ?) THEN featured_position ELSE 100001 END', [now(), now()]))
            ->withCount(['children' => fn (Builder $query) => $query->where('is_active', true)])
            ->orderBy('sort_order')
            ->orderBy('name')->orderBy('id')
            ->limit(10)
            ->get();

        $brands = Brand::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(8)
            ->get();

        $featured = $this->availableProductsQuery($search, $categoryId)
            ->when($search === '' && ! $categoryId && Schema::hasColumn('products', 'featured_position'), fn (Builder $query) => $query
                ->orderByRaw('CASE WHEN featured_position IS NOT NULL AND (featured_from IS NULL OR featured_from <= ?) AND (featured_until IS NULL OR featured_until > ?) THEN featured_position ELSE 100001 END', [now(), now()]))
            ->latest('approved_at')->latest('id');
        $products = (clone $featured)->limit(8)->get();

        $newArrivals = $this->availableProductsQuery($search, $categoryId)
            ->latest('created_at')->latest('id')
            ->limit(4)
            ->get();

        $categoryCollections = ($search === '' && ! $categoryId) ? $categories->take(4)->map(fn (Category $category): array => [
            'category' => $category,
            'products' => (clone $featured)->whereHas('category', fn (Builder $query) => $query
                ->where('id', $category->id)->orWhere('parent_id', $category->id))->limit(4)->get(),
        ]) : collect();

        $cards = $products->concat($newArrivals);
        foreach ($categoryCollections as $collection) {
            $cards = $cards->concat($collection['products']);
        }
        $cards->load([
            'category:id,name,slug',
            'brand:id,name,slug',
            'media:id,product_id,disk,path,mime_type,alt_text,sort_order',
            'variants' => fn ($variant) => $variant
                ->select('id', 'product_id')->where('is_active', true)
                ->with(['offers' => fn ($offer) => $offer
                    ->select('id', 'product_variant_id', 'price')->where('status', 'active')
                    ->whereHas('sellerAccount', fn (Builder $seller) => $seller->where('status', 'approved'))
                    ->whereHas('inventory', fn (Builder $inventory) => $inventory->whereRaw(
                        'quantity_on_hand > quantity_reserved + quantity_damaged'
                    ))]),
        ]);

        return view('storefront.home', [
            'banners' => Schema::hasTable('storefront_content') ? app(StorefrontContent::class)->published('banner')->get() : collect(),
            'categories' => $categories,
            'categoryCollections' => $categoryCollections,
            'brands' => $brands,
            'products' => $products,
            'featuredProducts' => $products,
            'newArrivals' => $newArrivals,
            'search' => $search,
            'selectedCategoryId' => $categoryId,
            'hero' => config('storefront.hero'),
            'promotions' => config('storefront.promotions', []),
        ]);
    }

    private function availableProductsQuery(string $search, ?int $categoryId): Builder
    {
        $query = Product::query()->select('id', 'name', 'slug', 'category_id', 'brand_id')
            ->where('status', 'approved')
            ->whereHas('category', fn (Builder $category) => $category->where('is_active', true))
            ->where(fn (Builder $builder) => $builder->whereNull('brand_id')->orWhereHas('brand', fn (Builder $brand) => $brand->where('is_active', true)))
            ->whereHas('variants', fn (Builder $variant) => $variant
                ->where('is_active', true)
                ->whereHas('offers', fn (Builder $offer) => $offer
                    ->where('status', 'active')
                    ->whereHas('sellerAccount', fn (Builder $seller) => $seller->where('status', 'approved'))
                    ->whereHas('inventory', fn (Builder $inventory) => $inventory->whereRaw(
                        'quantity_on_hand > quantity_reserved + quantity_damaged'
                    ))));

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('name', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            });
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        return $query;
    }
}
