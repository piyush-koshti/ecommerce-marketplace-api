<?php

namespace App\Http\Controllers\Api\V1\Shopping;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\SellerOffer;
use App\Models\User;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CartController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $cart = $this->resolveCart($request, $request->user() !== null);
        $payload = $cart?->load(['items.offer.variant.product', 'items.offer.sellerAccount', 'items.offer.inventory']);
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
        $offer = SellerOffer::with(['variant.product', 'sellerAccount', 'inventory'])->findOrFail($data['seller_offer_id']);
        abort_unless($this->offerIsPurchasable($offer), 422, 'This offer is not currently available.');
        $cart = $this->resolveCart($request, true);
        $item = DB::transaction(function () use ($cart, $offer, $data) {
            Cart::active()->lockForUpdate()->findOrFail($cart->id);
            $item = CartItem::firstOrNew(['cart_id' => $cart->id, 'seller_offer_id' => $offer->id]);
            $newQuantity = (int) $item->quantity + $data['quantity'];
            abort_if($newQuantity > 1000, 422, 'Cart quantity limit exceeded.');
            abort_if(! $offer->inventory || ($offer->inventory->quantity_on_hand - $offer->inventory->quantity_reserved - $offer->inventory->quantity_damaged) < $newQuantity, 422, 'Insufficient available stock.');
            $item->quantity = $newQuantity;
            $item->save();

            return $item->load('offer.variant.product');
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

        return ApiResponse::success($item->fresh('offer.variant.product'));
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
