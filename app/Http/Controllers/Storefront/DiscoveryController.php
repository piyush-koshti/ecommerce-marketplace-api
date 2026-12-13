<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DiscoveryController extends Controller
{
    private function available(): Builder
    {
        return Product::query()->where('status', 'approved')
            ->whereHas('variants', fn ($v) => $v->where('is_active', true)->whereHas('offers', fn ($o) => $o->where('status', 'active')
                ->whereHas('sellerAccount', fn ($s) => $s->where('status', 'approved'))
                ->whereHas('inventory', fn ($i) => $i->whereRaw('quantity_on_hand > quantity_reserved + quantity_damaged'))))
            ->with(['category:id,name,slug', 'brand:id,name,slug', 'media:id,product_id,disk,path,alt_text,sort_order',
                'variants' => fn ($v) => $v->where('is_active', true)->with(['offers' => fn ($o) => $o->where('status', 'active')
                    ->whereHas('sellerAccount', fn ($s) => $s->where('status', 'approved'))
                    ->whereHas('inventory', fn ($i) => $i->whereRaw('quantity_on_hand > quantity_reserved + quantity_damaged'))
                    ->with(['sellerAccount', 'inventory'])])]);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'], 'category_id' => ['nullable', 'integer', 'min:1'],
            'brand_id' => ['nullable', 'integer', 'min:1'], 'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'gte:min_price'], 'sort' => ['nullable', 'in:latest,price_asc,price_desc,name_asc,name_desc'],
            'view' => ['nullable', 'in:grid,list'],
        ]);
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
            $query->whereHas('variants.offers', function ($o) use ($filters) {
                $o->where('status', 'active')->whereHas('sellerAccount', fn ($s) => $s->where('status', 'approved'))
                    ->whereHas('inventory', fn ($i) => $i->whereRaw('quantity_on_hand > quantity_reserved + quantity_damaged'));
                if (isset($filters['min_price'])) {
                    $o->where('price', '>=', $filters['min_price']);
                }
                if (isset($filters['max_price'])) {
                    $o->where('price', '<=', $filters['max_price']);
                }
            });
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

        return view('storefront.catalog.index', [
            'products' => $query->paginate(12)->withQueryString(),
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'filters' => $filters, 'viewMode' => $filters['view'] ?? 'grid',
        ]);
    }

    public function show(string $slug): View
    {
        $product = $this->available()->where('slug', $slug)->firstOrFail();
        $related = $this->available()->where('category_id', $product->category_id)->where('id', '!=', $product->id)->limit(4)->get();

        return view('storefront.catalog.show', compact('product', 'related'));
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
