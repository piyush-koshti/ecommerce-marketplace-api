<?php

namespace App\Http\Controllers\Api\V1\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CatalogController extends Controller
{
    public function categories(): JsonResponse
    {
        return ApiResponse::success(Category::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'parent_id', 'name', 'slug', 'description', 'sort_order']));
    }

    public function brands(): JsonResponse
    {
        return ApiResponse::success(Brand::where('is_active', true)->orderBy('name')->get());
    }

    public function categoryAttributes(Category $category): JsonResponse
    {
        abort_unless($category->is_active, 404);

        return ApiResponse::success($category->attributes()->where('attributes.is_filterable', true)->orderByPivot('sort_order')->get());
    }

    public function products(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:120'],
            'category_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'brand_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'min_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'max_price' => ['sometimes', 'nullable', 'numeric', 'gte:min_price'],
            'sort' => ['sometimes', 'nullable', 'in:latest,price_asc,price_desc,name_asc,name_desc'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:48'],
        ]);

        $query = Product::query()->select(Product::CUSTOMER_COLUMNS)->where('status', 'approved')
            ->whereHas('variants', fn ($v) => $v->where('is_active', true)->whereHas('offers', fn ($o) => $o->where('status', 'active')
                ->whereHas('sellerAccount', fn ($s) => $s->where('status', 'approved'))
                ->whereHas('inventory', fn ($i) => $i->whereRaw('quantity_on_hand > quantity_reserved + quantity_damaged'))))
            ->with(['category:id,name,slug', 'brand:id,name,slug', 'media:id,product_id,disk,path,mime_type,alt_text,sort_order',
                'variants' => fn ($v) => $v->where('is_active', true)->with(['offers' => fn ($o) => $o->where('status', 'active')
                    ->whereHas('sellerAccount', fn ($s) => $s->where('status', 'approved'))
                    ->whereHas('inventory', fn ($i) => $i->whereRaw('quantity_on_hand > quantity_reserved + quantity_damaged'))
                    ->with(['sellerAccount:id,display_name,slug,status', 'inventory'])])]);

        if (! empty($filters['q'])) {
            $term = trim($filters['q']);
            $query->where(fn ($b) => $b->where('name', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%"));
        }
        foreach (['category_id', 'brand_id'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        if (isset($filters['min_price']) || isset($filters['max_price'])) {
            $query->whereHas('variants', fn ($variant) => $variant->where('is_active', true)
                ->whereHas('offers', function ($o) use ($filters) {
                    $o->where('status', 'active')
                        ->whereHas('sellerAccount', fn ($s) => $s->where('status', 'approved'))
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
        if ($sort === 'price_asc' || $sort === 'price_desc') {
            $direction = $sort === 'price_asc' ? 'asc' : 'desc';
            $query->orderBy(
                DB::table('seller_offers')->join('product_variants', 'product_variants.id', '=', 'seller_offers.product_variant_id')
                    ->join('seller_accounts', 'seller_accounts.id', '=', 'seller_offers.seller_account_id')
                    ->join('inventory_items', 'inventory_items.seller_offer_id', '=', 'seller_offers.id')
                    ->whereColumn('product_variants.product_id', 'products.id')
                    ->where('product_variants.is_active', true)->where('seller_offers.status', 'active')
                    ->where('seller_accounts.status', 'approved')
                    ->whereRaw('inventory_items.quantity_on_hand > inventory_items.quantity_reserved + inventory_items.quantity_damaged')
                    ->selectRaw('MIN(seller_offers.price)'), $direction
            );
        } elseif ($sort === 'name_asc' || $sort === 'name_desc') {
            $query->orderBy('name', $sort === 'name_asc' ? 'asc' : 'desc');
        } else {
            $query->latest('approved_at');
        }

        return ApiResponse::success($query->latest('id')->paginate($filters['per_page'] ?? 12)->withQueryString());
    }

    public function show(string $slug): JsonResponse
    {
        $product = Product::query()->select(Product::CUSTOMER_COLUMNS)->where('slug', $slug)->where('status', 'approved')
            ->whereHas('variants', fn ($v) => $v->where('is_active', true)->whereHas('offers', fn ($o) => $o->where('status', 'active')
                ->whereHas('sellerAccount', fn ($s) => $s->where('status', 'approved'))
                ->whereHas('inventory', fn ($i) => $i->whereRaw('quantity_on_hand > quantity_reserved + quantity_damaged'))))
            ->with(['category:id,name,slug', 'brand:id,name,slug', 'media:id,product_id,disk,path,mime_type,alt_text,sort_order',
                'variants' => fn ($v) => $v->where('is_active', true)->with(['offers' => fn ($o) => $o->where('status', 'active')
                    ->whereHas('sellerAccount', fn ($s) => $s->where('status', 'approved'))
                    ->whereHas('inventory', fn ($i) => $i->whereRaw('quantity_on_hand > quantity_reserved + quantity_damaged'))
                    ->with(['sellerAccount:id,display_name,slug,status', 'inventory'])])])->firstOrFail();

        $product->media->each(function ($media) {
            $media->url = Storage::disk($media->disk)->url($media->path);
        });

        return ApiResponse::success($product);
    }
}
