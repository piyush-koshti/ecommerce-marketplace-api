<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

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
            ->withCount(['children' => fn (Builder $query) => $query->where('is_active', true)])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit(10)
            ->get();

        $brands = Brand::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'slug']);

        $products = $this->availableProductsQuery($search, $categoryId)
            ->latest('approved_at')
            ->limit(8)
            ->get();

        $newArrivals = $this->availableProductsQuery($search, $categoryId)
            ->latest('created_at')
            ->limit(4)
            ->get();

        return view('storefront.home', [
            'categories' => $categories,
            'categoryCollections' => ($search === '' && ! $categoryId) ? $categories->take(4)->map(fn ($category) => ['category' => $category, 'products' => $this->availableProductsQuery('', null)->whereHas('category', fn ($q) => $q->where('id', $category->id)->orWhere('parent_id', $category->id))->latest('approved_at')->limit(4)->get()]) : collect(),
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
        $query = Product::query()
            ->where('status', 'approved')
            ->whereHas('variants', fn (Builder $variant) => $variant
                ->where('is_active', true)
                ->whereHas('offers', fn (Builder $offer) => $offer
                    ->where('status', 'active')
                    ->whereHas('sellerAccount', fn (Builder $seller) => $seller->where('status', 'approved'))
                    ->whereHas('inventory', fn (Builder $inventory) => $inventory->whereRaw(
                        'quantity_on_hand > quantity_reserved + quantity_damaged'
                    ))))
            ->with([
                'category:id,name,slug',
                'brand:id,name,slug',
                'media:id,product_id,disk,path,alt_text,sort_order',
                'variants' => fn ($variant) => $variant
                    ->where('is_active', true)
                    ->with(['offers' => fn ($offer) => $offer
                        ->where('status', 'active')
                        ->whereHas('sellerAccount', fn (Builder $seller) => $seller->where('status', 'approved'))
                        ->whereHas('inventory', fn (Builder $inventory) => $inventory->whereRaw(
                            'quantity_on_hand > quantity_reserved + quantity_damaged'
                        ))
                        ->with('inventory')]),
            ]);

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
