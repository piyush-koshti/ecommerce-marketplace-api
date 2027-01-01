<?php

namespace App\Http\Controllers\Api\V1\Shopping;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SellerOffer;
use App\Models\User;
use App\Services\Checkout\CheckoutPricing;
use App\Services\StorefrontContent;
use App\Support\Api\ApiResponse;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CartController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $cart = $this->resolveCart($request, $request->user() !== null);
        $payload = $cart?->load(['items.offer.variant.product:'.implode(',', Product::CUSTOMER_COLUMNS), 'items.offer.sellerAccount:id,display_name,slug,status', 'items.offer.inventory']);
        if ($cart && $request->query('presentation') === 'storefront') {
            $subtotal = 0;
            $products = new Collection;
            foreach ($cart->items as $item) {
                $offer = $item->offer;
                $stock = $offer?->inventory;
                $available = $offer && $this->offerIsPurchasable($offer) && $stock
                    && $stock->quantity_on_hand - $stock->quantity_reserved - $stock->quantity_damaged >= $item->quantity;
                $line = $offer ? CheckoutPricing::minor((string) $offer->price) * $item->quantity : null;
                $item->setAttribute('available', $available);
                $item->setAttribute('line_subtotal', $line === null ? null : CheckoutPricing::decimal($line));
                $subtotal = $subtotal !== null && $line !== null ? $subtotal + $line : null;
                if ($product = $offer?->variant?->product) {
                    $products->push($product);
                }
            }
            $cart->setAttribute('items_subtotal', $subtotal === null ? null : CheckoutPricing::decimal($subtotal));
            app(StorefrontContent::class)->attachProductImages($products);
        }
        if ($payload === null && ($request->user() || $request->hasHeader('X-Guest-Cart-Token'))) {
            $payload = ['items' => []];
        }
        $response = ApiResponse::success($payload)->header('Cache-Control', 'private, no-store');

        return $this->withGuestToken($request, $response);
    }

    public function add(Request $request): JsonResponse
    {
        $data = $request->validate([
            'seller_offer_id' => ['required', 'integer', 'exists:seller_offers,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        return $this->addOffer($request, (int) $data['seller_offer_id'], (int) $data['quantity']);
    }

    public function reorder(Request $request, OrderItem $item): JsonResponse
    {
        abort_unless((int) $item->sellerOrder->order->user_id === (int) $request->user()->id, 404);
        abort_unless($item->seller_offer_id, 422, 'This offer is no longer available.');
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:1000']]);

        return $this->addOffer($request, (int) $item->seller_offer_id, (int) $data['quantity'], $item);
    }

    private function addOffer(Request $request, int $offerId, int $quantity, ?OrderItem $original = null): JsonResponse
    {
        $cart = $this->resolveCart($request, true);
        $item = DB::transaction(function () use ($cart, $offerId, $quantity, $original): CartItem {
            Cart::active()->lockForUpdate()->findOrFail($cart->id);
            $offer = SellerOffer::with(['variant.product', 'sellerAccount'])->lockForUpdate()->find($offerId);
            abort_unless($offer, $original ? 422 : 404, 'This offer is no longer available.');
            if ($original) {
                abort_if($offer->price <= 0 || ! Product::storefrontQuery()->whereKey($offer->variant?->product_id)->exists(), 422, 'This product is currently unavailable.');
                abort_if($original->variant_name !== null && $original->variant_name !== $offer->variant?->name, 422, 'The original variant has changed.');
                abort_if($original->seller_sku !== null && $original->seller_sku !== $offer->seller_sku, 422, 'The original SKU is no longer available.');
                abort_unless((int) $offer->seller_account_id === (int) $original->sellerOrder->seller_account_id
                    && (int) $offer->product_variant_id === (int) $original->product_variant_id, 422, 'The original offer has changed.');
            }
            $offer->setRelation('inventory', $offer->inventory()->lockForUpdate()->first());
            abort_unless($this->offerIsPurchasable($offer), 422, 'This offer is not currently available.');
            $item = CartItem::firstOrNew(['cart_id' => $cart->id, 'seller_offer_id' => $offer->id]);
            $newQuantity = (int) $item->quantity + $quantity;
            abort_if($newQuantity > 1000, 422, 'Cart quantity limit exceeded.');
            abort_if(! $offer->inventory || ($offer->inventory->quantity_on_hand - $offer->inventory->quantity_reserved - $offer->inventory->quantity_damaged) < $newQuantity, 422, 'Insufficient available stock.');
            $item->quantity = $newQuantity;
            $item->save();

            return $item->load('offer.variant.product:'.implode(',', Product::CUSTOMER_COLUMNS));
        });

        return $this->withGuestToken($request, ApiResponse::success($item, 201));
    }

    public function update(Request $request, CartItem $item): JsonResponse
    {
        $cart = $this->resolveCart($request, false);
        abort_unless($cart && (int) $item->cart_id === (int) $cart->id, 404);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:1000']]);
        $offer = $item->offer()->with(['variant.product', 'sellerAccount', 'inventory'])->firstOrFail();
        abort_unless($this->offerIsPurchasable($offer), 422);
        abort_if(! $offer->inventory || ($offer->inventory->quantity_on_hand - $offer->inventory->quantity_reserved - $offer->inventory->quantity_damaged) < $data['quantity'], 422, 'Insufficient available stock.');
        DB::transaction(function () use ($cart, $item, $data) {
            Cart::active()->lockForUpdate()->findOrFail($cart->id);
            $cart->items()->findOrFail($item->id)->update($data);
        });

        return ApiResponse::success($item->fresh('offer.variant.product:'.implode(',', Product::CUSTOMER_COLUMNS)));
    }

    public function remove(Request $request, CartItem $item): JsonResponse
    {
        $cart = $this->resolveCart($request, false);
        abort_unless($cart && (int) $item->cart_id === (int) $cart->id, 404);
        DB::transaction(function () use ($cart, $item) {
            Cart::active()->lockForUpdate()->findOrFail($cart->id);
            $cart->items()->findOrFail($item->id)->delete();
        });

        return ApiResponse::success(['message' => 'Cart item removed.']);
    }

    public function mergeGuest(Request $request): JsonResponse
    {
        $data = $request->validate(['guest_token' => ['required', 'string', 'min:32', 'max:128']]);
        $guest = Cart::active()->where('guest_token_hash', hash('sha256', $data['guest_token']))->whereNull('user_id')->first();
        if (! $guest) {
            return ApiResponse::success(['merged' => false]);
        }
        $userCart = $this->customerCart($request->user(), true);
        $merged = DB::transaction(function () use ($guest, $userCart) {
            $carts = Cart::active()->whereKey([$guest->id, $userCart->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if (! $carts->has($guest->id) || ! $carts->has($userCart->id)) {
                return false;
            }
            foreach ($guest->items as $guestItem) {
                $existing = $userCart->items()->where('seller_offer_id', $guestItem->seller_offer_id)->first();
                if ($existing) {
                    $existing->update(['quantity' => min(1000, $existing->quantity + $guestItem->quantity)]);
                } else {
                    $userCart->items()->create(['seller_offer_id' => $guestItem->seller_offer_id, 'quantity' => $guestItem->quantity]);
                }
            }
            $guest->update(['status' => 'converted']);

            return true;
        }, 3);

        return ApiResponse::success(['merged' => $merged, 'cart' => $userCart->fresh('items')]);
    }

    private function ownerKey(Cart $cart): string
    {
        return $cart->user_id ? 'user-'.$cart->user_id : 'guest-'.$cart->id;
    }

    public function lists(Request $request): JsonResponse
    {
        $cart = $this->resolveCart($request, false);
        $rows = $cart ? DB::table('shopping_lists')->where('owner', $this->ownerKey($cart))->latest('id')->get() : collect();
        $products = Product::whereKey($rows->pluck('product_id'))->where('status', 'approved')
            ->with(['brand', 'variants' => fn ($query) => $query->where('is_active', true),
                'variants.offers' => fn ($query) => $query->where('status', 'active')->whereHas('sellerAccount', fn ($seller) => $seller->where('status', 'approved')),
                'variants.offers.inventory'])->get()->keyBy('id');
        app(StorefrontContent::class)->attachProductImages($products);
        $items = $rows->map(function (object $row) use ($products): array {
            $product = $products->get($row->product_id);
            $offers = $product?->variants->flatMap->offers ?? collect();
            if ($row->kind === 'saved') {
                $offers = $offers->where('id', $row->target_id);
            }
            $available = $offers->filter(fn ($offer) => $offer->inventory && $offer->inventory->quantity_on_hand - $offer->inventory->quantity_reserved - $offer->inventory->quantity_damaged >= $row->quantity);

            return [
                'id' => $row->id, 'kind' => $row->kind, 'quantity' => $row->quantity, 'name' => $product?->name,
                'url' => $product ? route('storefront.product', $product->slug, false) : null,
                'image_url' => $product?->image_url, 'brand' => $product?->brand?->name, 'description' => $product?->description,
                'price' => $available->min('price') ?? $offers->min('price'), 'available' => $available->isNotEmpty(),
                'variants' => $product?->variants->map(fn ($v) => ['name' => $v->name, 'attributes' => $v->attribute_values])->values() ?? [],
            ];
        });

        return ApiResponse::success($items)->header('Cache-Control', 'private, no-store');
    }

    public function track(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->status === 'approved', 404);
        $kind = $request->validate(['kind' => ['required', 'in:recent,compare']])['kind'];
        $cart = $this->resolveCart($request, true);
        DB::transaction(function () use ($cart, $kind, $product): void {
            Cart::active()->lockForUpdate()->findOrFail($cart->id);
            $owner = $this->ownerKey($cart);
            $list = DB::table('shopping_lists')->where('owner', $owner)->where('kind', $kind);
            (clone $list)->where('product_id', $product->id)->delete();
            if ($kind === 'compare') {
                abort_if((clone $list)->count() >= 4, 422, 'Compare up to four products.');
                abort_if(Product::whereKey((clone $list)->pluck('product_id'))->where('category_id', '!=', $product->category_id)->exists(), 422, 'Choose products in the same category.');
            }
            DB::table('shopping_lists')->insert(['owner' => $owner, 'kind' => $kind, 'target_id' => $product->id, 'product_id' => $product->id, 'created_at' => now()]);
            if ($kind === 'recent') {
                $keep = (clone $list)->latest('id')->limit(max(1, min(100, (int) config('marketplace.recent_limit'))))->pluck('id');
                $list->whereNotIn('id', $keep)->delete();
            }
        }, 3);

        return $this->withGuestToken($request, ApiResponse::success(['added' => true]));
    }

    public function forget(Request $request, string $kind, ?int $entry = null): JsonResponse
    {
        $cart = $this->resolveCart($request, false);
        abort_unless($cart && in_array($kind, ['saved', 'recent', 'compare'], true), 404);
        $list = DB::table('shopping_lists')->where('owner', $this->ownerKey($cart))->where('kind', $kind);
        if ($entry) {
            $list->where('id', $entry);
        } else {
            abort_unless($kind === 'recent' && $entry === null, 404);
        }
        $list->delete();

        return ApiResponse::success(['removed' => true]);
    }

    public function saveItem(Request $request, CartItem $item): JsonResponse
    {
        $cart = $this->resolveCart($request, false);
        abort_unless($cart && $cart->id === $item->cart_id, 404);
        DB::transaction(function () use ($cart, $item): void {
            Cart::active()->lockForUpdate()->findOrFail($cart->id);
            $line = $cart->items()->lockForUpdate()->findOrFail($item->id);
            $key = ['owner' => $this->ownerKey($cart), 'kind' => 'saved', 'target_id' => $line->seller_offer_id];
            $quantity = (int) DB::table('shopping_lists')->where($key)->value('quantity') + $line->quantity;
            abort_if($quantity > 1000, 422, 'Saved quantity limit exceeded.');
            DB::table('shopping_lists')->updateOrInsert($key, ['quantity' => $quantity, 'product_id' => $line->offer->variant->product_id, 'created_at' => now()]);
            $line->delete();
        }, 3);

        return ApiResponse::success(['saved' => true]);
    }

    public function restoreItem(Request $request, int $entry): JsonResponse
    {
        $cart = $this->resolveCart($request, false);
        abort_unless($cart, 404);

        return DB::transaction(function () use ($cart, $request, $entry): JsonResponse {
            Cart::active()->lockForUpdate()->findOrFail($cart->id);
            $query = DB::table('shopping_lists')->where('id', $entry)->where('kind', 'saved')->where('owner', $this->ownerKey($cart));
            $row = $query->lockForUpdate()->firstOrFail();
            $result = $this->addOffer($request, $row->target_id, $row->quantity);
            $query->delete();

            return $result;
        }, 3);
    }

    private function resolveCart(Request $request, bool $create): ?Cart
    {
        if ($request->user()) {
            return $this->customerCart($request->user(), $create);
        }
        $token = $request->header('X-Guest-Cart-Token', '');
        $cart = preg_match('/^[A-Za-z0-9]{48}$/', $token)
            ? Cart::active()->whereNull('user_id')->where('guest_token_hash', hash('sha256', $token))->first()
            : null;
        if ($cart || ! $create) {
            return $cart;
        }
        $token = Str::random(48);
        $request->attributes->set('new_guest_cart_token', $token);

        return Cart::create(['guest_token_hash' => hash('sha256', $token), 'status' => 'active', 'expires_at' => now()->addDays(30)]);
    }

    private function customerCart(User $user, bool $create): ?Cart
    {
        $active = Cart::active()->where('user_id', $user->id)->orderBy('id');
        $cart = $active->first();
        if ($cart || ! $create) {
            return $cart;
        }

        return DB::transaction(function () use ($user, $active) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            return $active->first() ?? Cart::create(['user_id' => $user->id, 'status' => 'active']);
        }, 3);
    }

    private function withGuestToken(Request $request, JsonResponse $response): JsonResponse
    {
        $token = $request->attributes->get('new_guest_cart_token');
        if ($token) {
            $response->headers->set('X-Guest-Cart-Token', $token);
        }

        return $response;
    }

    private function offerIsPurchasable(SellerOffer $offer): bool
    {
        return $offer->status === 'active'
            && $offer->sellerAccount?->status === 'approved'
            && $offer->variant?->is_active
            && $offer->variant?->product?->status === 'approved';
    }
}
