<?php

namespace App\Http\Controllers\Api\V1\Checkout;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CheckoutSession;
use App\Models\Order;
use App\Models\SellerOffer;
use App\Models\SellerOrder;
use App\Services\Checkout\CheckoutAddress;
use App\Services\Checkout\CheckoutPricing;
use App\Services\Checkout\CheckoutQuoteService;
use App\Services\Inventory\StockReservationService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function quote(Request $request, CheckoutQuoteService $quotes, CheckoutAddress $addresses): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'address_id' => ['required_without:shipping', 'prohibits:shipping', 'integer'],
            'billing_address_id' => ['sometimes', 'prohibits:billing', 'integer'],
            'email' => [$user ? 'nullable' : 'required', 'email', 'max:255'],
            'coupon_code' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{1,40}$/'],
            ...$addresses->rules('shipping'),
            ...$addresses->rules('billing'),
        ]);
        $cart = $user
            ? Cart::active()->where('user_id', $user->id)->orderBy('id')->firstOrFail()
            : Cart::active()->whereNull('user_id')->where('guest_token_hash', $this->guestHash($request))->firstOrFail();
        $shipping = $addresses->resolve($request, $data, 'shipping');
        $billing = $addresses->resolve($request, $data, 'billing', $shipping);

        return ApiResponse::success($quotes->create(
            $cart, $user?->id, $data['address_id'] ?? null, $shipping, $billing,
            $user?->email ?? $data['email'], isset($data['coupon_code']) ? strtoupper($data['coupon_code']) : null,
        ), 201)->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, string $checkout): JsonResponse
    {
        $owned = $this->owned($request, $checkout);
        if ($owned->status === 'ordered') {
            return ApiResponse::success(Order::where('checkout_session_id', $owned->id)->with('sellerOrders.items')->firstOrFail())
                ->header('Cache-Control', 'private, no-store');
        }
        abort_unless($owned->status === 'quoted' && $owned->expires_at->isFuture(), 409, 'Checkout quote has expired.');

        return ApiResponse::success($owned->load('items'))->header('Cache-Control', 'private, no-store');
    }

    public function place(Request $request, string $checkout, StockReservationService $reservations, CheckoutPricing $pricing): JsonResponse
    {
        $checkout = $this->owned($request, $checkout);
        $userId = $request->user()?->id;
        $data = $request->validate(['payment_method' => ['required', 'in:online,cod']]);
        abort_unless($checkout->status === 'quoted' && $checkout->expires_at->isFuture(), 409, 'Checkout quote has expired or was already used.');
        if ($data['payment_method'] === 'online') {
            return ApiResponse::error('PAYMENT_PROVIDER_NOT_CONFIGURED', 'Configure and approve a payment provider adapter before accepting online payments.', 503);
        }
        abort_unless((bool) config('marketplace.cod_enabled', false), 422, 'Cash on delivery is not enabled by marketplace policy.');
        $priced = ($checkout->pricing_snapshot['pricing_version'] ?? null) === '2';
        abort_unless($priced, 409, 'Request a new checkout quote.');
        abort_unless(config('marketplace.priced_checkout_placement_enabled'), 503, 'Order placement is unavailable.');

        $order = DB::transaction(function () use ($checkout, $userId, $data, $reservations, $pricing) {
            $cart = Cart::whereKey($checkout->cart_id)->lockForUpdate()->firstOrFail();
            $locked = CheckoutSession::with('items')->lockForUpdate()->findOrFail($checkout->id);
            abort_unless($locked->status === 'quoted' && $locked->expires_at->isFuture(), 409);
            abort_unless($cart->status === 'active' && (! $cart->expires_at || $cart->expires_at->isFuture()), 409, 'The cart is no longer active.');
            $current = $cart->items()->orderBy('seller_offer_id')->pluck('quantity', 'seller_offer_id')->map(fn ($quantity) => (int) $quantity)->all();
            $quoted = $locked->items->sortBy('seller_offer_id')->pluck('quantity', 'seller_offer_id')->map(fn ($quantity) => (int) $quantity)->all();
            abort_unless($current === $quoted, 409, 'The cart changed. Request a new checkout quote.');
            $snapshot = $locked->pricing_snapshot;
            abort_if($snapshot['rules_pending'], 409, 'Shipping or tax rules are incomplete.');
            $order = Order::create([
                'order_number' => 'ORD-'.Str::upper(Str::random(12)), 'user_id' => $userId,
                'checkout_session_id' => $locked->id, 'status' => 'confirmed', 'payment_status' => 'pending',
                'payment_method' => $data['payment_method'], 'currency' => $locked->currency,
                'subtotal' => $locked->subtotal, 'discount_total' => $locked->discount_total,
                'shipping_total' => $locked->shipping_total, 'tax_total' => $locked->tax_total,
                'grand_total' => $locked->grand_total, 'shipping_address_snapshot' => $snapshot['shipping_address'],
                'billing_address_snapshot' => $snapshot['billing_address'], 'pricing_snapshot' => $snapshot,
                'guest_email' => $userId === null ? $snapshot['email'] : null, 'placed_at' => now(),
            ]);
            $pricing->redeem($snapshot, $order->id, $userId, $snapshot['email']);
            $groups = [];
            $offers = SellerOffer::with(['inventory', 'variant.product', 'sellerAccount'])
                ->whereKey(array_keys($quoted))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($locked->items->sortBy('seller_offer_id') as $item) {
                $offer = $offers->get($item->seller_offer_id);
                abort_unless(
                    $offer?->status === 'active'
                    && $offer->sellerAccount?->status === 'approved'
                    && $offer->variant?->is_active
                    && $offer->variant?->product?->status === 'approved',
                    409,
                    'An item in this checkout is no longer available.'
                );
                abort_unless(
                    $offer->price === $item->unit_price,
                    409,
                    'An item price changed. Please request a new checkout quote.'
                );
                $key = $offer->seller_account_id;
                if (! isset($groups[$key])) {
                    $groups[$key] = SellerOrder::create([
                        'order_id' => $order->id, 'seller_account_id' => $key,
                        'seller_order_number' => $order->order_number.'-S'.$key, 'status' => 'confirmed',
                    ]);
                }
                abort_unless($offer->inventory, 409, 'Inventory record is no longer available.');
                $reservation = $reservations->reserve($offer->inventory, 'seller_order', (string) $groups[$key]->id, (int) $item->quantity, max(1, (int) config('marketplace.stock_reservation_minutes', 30)));
                $reservations->commit($reservation, $userId);
                $groups[$key]->items()->create([
                    'seller_offer_id' => $offer->id, 'product_variant_id' => $offer->product_variant_id,
                    'product_name' => $item->product_name, 'variant_name' => $item->variant_name,
                    'seller_name' => $item->seller_name, 'seller_sku' => $item->seller_sku,
                    'quantity' => $item->quantity, 'unit_price' => $item->unit_price, 'line_total' => $item->line_total,
                ]);
            }
            $order->histories()->create(['actor_id' => $userId, 'from_status' => null, 'to_status' => 'confirmed', 'source' => 'customer', 'reason' => 'Order placed with COD acceptance.']);
            $locked->update(['status' => 'ordered']);
            Cart::whereKey($locked->cart_id)->update(['status' => 'converted']);

            return $order->load(['sellerOrders.items']);
        }, 3);

        return ApiResponse::success($order, 201)->header('Cache-Control', 'private, no-store');
    }

    private function guestHash(Request $request): string
    {
        $token = $request->header('X-Guest-Cart-Token', '');
        abort_unless(preg_match('/^[A-Za-z0-9]{48}$/', $token), 404);

        return hash('sha256', $token);
    }

    private function owned(Request $request, string $checkout): CheckoutSession
    {
        $user = $request->user();
        $query = CheckoutSession::query();
        if ($user) {
            $query->where('user_id', $user->id);
        } else {
            $hash = $this->guestHash($request);
            $query->whereNull('user_id')->whereHas('cart', fn ($cart) => $cart->whereNull('user_id')->where('guest_token_hash', $hash));
        }

        return $query->where(ctype_digit($checkout) && $user ? 'id' : 'public_id', $checkout)->firstOrFail();
    }
}
