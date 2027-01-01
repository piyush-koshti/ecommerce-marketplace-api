<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\StorefrontContent;
use App\Services\StorefrontSeo;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DiscoveryController extends Controller
{
    private function available(): Builder
    {
        return Product::query()->where('status', 'approved')
            ->whereHas('category', fn (Builder $category) => $category->where('is_active', true))
            ->where(fn (Builder $q) => $q->whereNull('brand_id')->orWhereHas('brand', fn (Builder $brand) => $brand->where('is_active', true)))
            ->whereHas('variants', fn ($v) => $v->where('is_active', true)->whereHas('offers', fn ($o) => $o->where('status', 'active')
                ->whereHas('sellerAccount', fn ($s) => $s->where('status', 'approved'))
                ->whereHas('inventory', fn ($i) => $i->whereRaw('quantity_on_hand > quantity_reserved + quantity_damaged'))))
            ->with(['category:id,name,slug', 'brand:id,name,slug', 'media' => fn ($media) => $media->where('disk', 'public')->whereIn('mime_type', ['image/jpeg', 'image/webp', 'image/png'])->select('id', 'product_id', 'disk', 'path', 'mime_type', 'alt_text', 'sort_order'),
                'variants' => fn ($v) => $v->where('is_active', true)->with(['offers' => fn ($o) => $o->where('status', 'active')
                    ->whereHas('sellerAccount', fn ($s) => $s->where('status', 'approved'))
                    ->whereHas('inventory', fn ($i) => $i->whereRaw('quantity_on_hand > quantity_reserved + quantity_damaged'))
                    ->with(['sellerAccount', 'inventory'])])]);
    }

    public function robots(): Response
    {
        $rules = StorefrontSeo::indexable()
            ? file_get_contents(resource_path('robots-production.txt'))."\nSitemap: ".StorefrontSeo::url(route('storefront.sitemap'))
            : "User-agent: *\nDisallow: /\n";

        return response($rules, 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    public function sitemap(): StreamedResponse
    {
        return response()->stream(function (): void {
            echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
            $emit = static function (string $url): void {
                echo '<url><loc>'.htmlspecialchars(StorefrontSeo::url($url), ENT_XML1, 'UTF-8').'</loc></url>';
            };
            $emit(route('storefront.home'));
            $emit(route('storefront.catalog'));
            if (Schema::hasTable('storefront_content')) {
                $content = app(StorefrontContent::class);
                foreach ($content->published('page')->pluck('slug') as $slug) {
                    $emit(route('storefront.page', $slug));
                }
                if ($content->published('faq')->exists()) {
                    $emit(route('storefront.faq'));
                }
            }
            foreach (Category::where('is_active', true)->select('id', 'slug')->lazyById() as $category) {
                $emit(route('storefront.category', $category->slug));
            }
            foreach (Brand::where('is_active', true)->whereIn('id', $this->available()->withoutEagerLoads()->select('brand_id'))->select('id', 'slug')->lazyById() as $brand) {
                $emit(route('storefront.brand', $brand->slug));
            }
            foreach ($this->available()->withoutEagerLoads()->select('id', 'slug')->lazyById() as $product) {
                $emit(route('storefront.product', $product->slug));
            }
            echo '</urlset>';
        }, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function brand(Request $request, Brand $brand): View
    {
        abort_unless($brand->is_active, 404);

        return $this->index($request, null, $brand);
    }

    public function index(Request $request, ?Category $category = null, ?Brand $listingBrand = null): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'], 'category_id' => ['nullable', 'integer', 'min:1'],
            'brand_id' => ['nullable', 'integer', 'min:1'], 'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'gte:min_price'], 'sort' => ['nullable', 'in:latest,price_asc,price_desc,name_asc,name_desc'],
            'view' => ['nullable', 'in:grid,list'],
        ]);
        if ($listingBrand) {
            $filters['brand_id'] = $listingBrand->id;
        }
        if ($category) {
            abort_unless($category->is_active, 404);
            $filters['category_id'] = $category->id;
        }
        $query = $this->available();
        if (! empty($filters['q'])) {
            $query->where(fn ($b) => $b->where('name', 'like', '%'.$filters['q'].'%')->orWhere('description', 'like', '%'.$filters['q'].'%'));
        }
        if (! empty($filters['category_id'])) {
            $query->whereHas('category', fn ($c) => $c->where('id', $filters['category_id'])->orWhere('parent_id', $filters['category_id']));
        }
        if (! empty($filters['brand_id'])) {
            $query->where('brand_id', $filters['brand_id']);
        }
        if (isset($filters['min_price']) || isset($filters['max_price'])) {
            $query->whereHas('variants', fn ($variant) => $variant->where('is_active', true)
                ->whereHas('offers', function ($o) use ($filters) {
                    $o->where('status', 'active')->whereHas('sellerAccount', fn ($s) => $s->where('status', 'approved'))
                        ->whereHas('inventory', fn ($i) => $i->whereRaw('quantity_on_hand > quantity_reserved + quantity_damaged'));
                    if (isset($filters['min_price'])) {
                        $o->where('price', '>=', $filters['min_price']);
                    }
                    if (isset($filters['max_price'])) {
                        $o->where('price', '<=', $filters['max_price']);
                    }
                }));
        }
        $sort = $filters['sort'] ?? 'latest';
        if (str_starts_with($sort, 'name_')) {
            $query->orderBy('name', str_ends_with($sort, 'asc') ? 'asc' : 'desc');
        } elseif ($sort === 'price_asc' || $sort === 'price_desc') {
            $query->orderBy(DB::table('seller_offers')->join('product_variants', 'product_variants.id', '=', 'seller_offers.product_variant_id')
                ->join('seller_accounts', 'seller_accounts.id', '=', 'seller_offers.seller_account_id')
                ->join('inventory_items', 'inventory_items.seller_offer_id', '=', 'seller_offers.id')
                ->whereColumn('product_variants.product_id', 'products.id')->where('product_variants.is_active', true)
                ->where('seller_offers.status', 'active')->where('seller_accounts.status', 'approved')
                ->whereRaw('inventory_items.quantity_on_hand > inventory_items.quantity_reserved + inventory_items.quantity_damaged')
                ->selectRaw('MIN(seller_offers.price)'), $sort === 'price_asc' ? 'asc' : 'desc');
        } else {
            $query->latest('approved_at');
        }

        $category ??= isset($filters['category_id']) ? Category::where('is_active', true)->find($filters['category_id']) : null;

        return view('storefront.catalog.index', [
            'category' => $category,
            'listingBrand' => $listingBrand,
            'products' => $query->latest('id')->paginate(12)->withQueryString(),
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'filters' => $filters, 'viewMode' => $filters['view'] ?? 'grid',
        ]);
    }

    public function show(string $slug): View|RedirectResponse
    {
        $product = $this->available()->where('slug', $slug)->first();
        if (! $product) {
            abort_if(Product::where('slug', $slug)->exists(), 404);
            $entry = DB::table('marketplace_audits')->where('action', 'admin.product.update')->where('entities->previous_slug', $slug)->latest('id')->value('entities');
            abort_unless($entry, 404);
            $current = $this->available()->withoutEagerLoads()->findOrFail(json_decode($entry, true, flags: JSON_THROW_ON_ERROR)['product_id']);

            return redirect()->route('storefront.product', $current->slug, 301);
        }
        $related = $this->available()->where('category_id', $product->category_id)->where('id', '!=', $product->id)->limit(4)->get();

        $published = DB::table('product_reviews')->where('product_id', $product->id)->where('status', 'approved');
        $rating = (clone $published)->selectRaw('COUNT(*) as total, AVG(rating) as average')->first();
        $reviews = $published->orderByDesc('id')->simplePaginate(10, ['body', 'rating', 'updated_at'], 'reviews');

        $sellers = $product->variants->flatMap->offers->pluck('seller_account_id')->unique();
        $latest = DB::table('seller_profiles')->where('status', 'approved')->whereIn('seller_account_id', $sellers)->selectRaw('MAX(id)')->groupBy('seller_account_id');
        $stores = [];
        foreach (DB::table('seller_profiles')->whereIn('id', $latest)->get() as $record) {
            $details = json_decode(Crypt::decryptString($record->details), true, flags: JSON_THROW_ON_ERROR);
            if (! empty($details['show_store'])) {
                $stores[] = ['name' => $details['display_name'], 'description' => $details['store_description'] ?? '', 'logo' => ! empty($details['logo']) ? route('storefront.store.logo', [$record->seller_account_id, $record->id], false) : null];
            }
        }

        return view('storefront.catalog.show', compact('product', 'related', 'rating', 'reviews', 'stores'));
    }

    public function auth(string $page): View
    {
        abort_unless(in_array($page, ['login', 'register', 'forgot-password', 'reset-password', 'verify-email', 'verify-otp'], true), 404);

        return view('storefront.auth.'.$page);
    }

    public function account(): View
    {
        return view('storefront.account.index');
    }

    public function cart(): View
    {
        return view('storefront.shopping.cart');
    }

    public function wishlist(): View
    {
        return view('storefront.shopping.wishlist');
    }
}
