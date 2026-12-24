<?php

namespace App\Services\Checkout;

use App\Models\Cart;
use App\Models\CheckoutSession;
use App\Models\SellerOffer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutQuoteService
{
    public function __construct(private CheckoutPricing $pricing) {}

    public function create(Cart $cart, ?int $userId, ?int $addressId, array $shipping, array $billing, string $email, ?string $coupon): CheckoutSession
    {
        return DB::transaction(function () use ($cart, $userId, $addressId, $shipping, $billing, $email, $coupon) {
            $cart = Cart::active()->lockForUpdate()->findOrFail($cart->id);
            $items = $cart->items()->orderBy('seller_offer_id')->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
            }

            $offers = SellerOffer::with(['variant.product', 'sellerAccount', 'inventory'])
                ->whereKey($items->pluck('seller_offer_id')->all())->get()->keyBy('id');
            $lines = [];
            foreach ($items as $item) {
                $offer = $offers->get($item->seller_offer_id);
                $inventory = $offer?->inventory;
                $available = $inventory ? $inventory->quantity_on_hand - $inventory->quantity_reserved - $inventory->quantity_damaged : 0;
                if ($offer?->status !== 'active' || $offer->sellerAccount?->status !== 'approved' || ! $offer->variant?->is_active || $offer->variant?->product?->status !== 'approved' || $available < $item->quantity) {
                    throw ValidationException::withMessages(['cart' => 'One or more cart offers are unavailable or have insufficient stock.']);
                }
                $lines[] = [
                    'offer' => $offer, 'quantity' => $item->quantity,
                    'gross' => CheckoutPricing::minor($offer->price) * $item->quantity,
                ];
            }

            $snapshot = $this->pricing->calculate($lines, $shipping, $coupon, $userId, $email);
            $snapshot['shipping_address'] = $shipping;
            $snapshot['billing_address'] = $billing;
            $snapshot['email'] = $email;
            $checkout = CheckoutSession::create([
                'public_id' => (string) Str::uuid(), 'user_id' => $userId, 'cart_id' => $cart->id, 'address_id' => $addressId,
                'status' => 'quoted', 'currency' => 'INR',
                ...collect($snapshot)->only(['subtotal', 'discount_total', 'shipping_total', 'tax_total', 'grand_total'])->all(),
                'pricing_snapshot' => $snapshot,
                'expires_at' => now()->addMinutes(max(1, (int) config('marketplace.checkout_quote_minutes', 15))),
            ]);
            $checkout->items()->createMany(array_map(function ($line) {
                $offer = $line['offer'];

                return [
                    'seller_offer_id' => $offer->id, 'quantity' => $line['quantity'],
                    'product_name' => $offer->variant->product->name, 'variant_name' => $offer->variant->name,
                    'seller_name' => $offer->sellerAccount->display_name ?: $offer->sellerAccount->slug, 'seller_sku' => $offer->seller_sku,
                    'unit_price' => $offer->price, 'line_total' => CheckoutPricing::decimal($line['gross']),
                ];
            }, $lines));

            return $checkout->load('items');
        }, 3);
    }
}
