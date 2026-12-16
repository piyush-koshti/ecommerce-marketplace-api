<?php

namespace App\Services\Checkout;

use App\Models\Cart;
use App\Models\CheckoutSession;
use App\Models\Order;
use App\Models\SellerOffer;
use App\Models\SellerOrder;
use App\Services\Inventory\StockReservationService;
use App\Services\OrderNotices;
use App\Services\SellerFinance;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CheckoutPlacement
{
    public function __construct(private CheckoutPricing $pricing, private StockReservationService $reservations, private CashOnDelivery $cod) {}

    // The caller owns the transaction.
    public function place(CheckoutSession $checkout, string $method): Order
    {
        $userId = $checkout->user_id;
        $cart = Cart::whereKey($checkout->cart_id)->lockForUpdate()->firstOrFail();
        $locked = CheckoutSession::with('items')->lockForUpdate()->findOrFail($checkout->id);
        abort_unless($locked->status === 'quoted' && $locked->expires_at->isFuture(), 409);
        abort_unless($cart->status === 'active' && (! $cart->expires_at || $cart->expires_at->isFuture()), 409, 'The cart is no longer active.');
        $current = $cart->items()->orderBy('seller_offer_id')->pluck('quantity', 'seller_offer_id')->map(fn ($quantity) => (int) $quantity)->all();
        $quoted = $locked->items->sortBy('seller_offer_id')->pluck('quantity', 'seller_offer_id')->map(fn ($quantity) => (int) $quantity)->all();
        abort_unless($current === $quoted, 409, 'The cart changed. Request a new checkout quote.');
        $snapshot = $locked->pricing_snapshot;
        abort_if($snapshot['rules_pending'], 409, 'Shipping or tax rules are incomplete.');
        $offers = SellerOffer::with(['inventory', 'variant.product', 'sellerAccount'])
            ->whereKey(array_keys($quoted))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        $this->verifyPricing($locked, $offers);
        $status = $method === 'online' ? 'pending_payment' : 'confirmed';
        if ($method === 'cod') {
            abort_unless($this->cod->eligible($locked), 422, 'Cash on delivery is unavailable for this checkout.');
        }
        $order = Order::create([
            'order_number' => 'ORD-'.Str::upper(Str::random(12)), 'user_id' => $userId,
            'checkout_session_id' => $locked->id, 'status' => $status, 'payment_status' => 'pending',
            'payment_method' => $method, 'currency' => $locked->currency,
            'subtotal' => $locked->subtotal, 'discount_total' => $locked->discount_total,
            'shipping_total' => $locked->shipping_total, 'tax_total' => $locked->tax_total,
            'grand_total' => $locked->grand_total, 'shipping_address_snapshot' => $snapshot['shipping_address'],
            'billing_address_snapshot' => $snapshot['billing_address'], 'pricing_snapshot' => $snapshot,
            'guest_email' => $userId === null ? $snapshot['email'] : null, 'placed_at' => now(),
        ]);
        $this->pricing->redeem($snapshot, $order->id, $userId, $snapshot['email']);
        $groups = [];
        $taxLines = collect($snapshot['lines'])->keyBy('offer_id');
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
                    'seller_order_number' => $order->order_number.'-S'.$key, 'status' => $status,
                ]);
            }
            abort_unless($offer->inventory, 409, 'Inventory record is no longer available.');
            $reservation = $this->reservations->reserve($offer->inventory, 'seller_order', (string) $groups[$key]->id, (int) $item->quantity, max(1, (int) config('marketplace.stock_reservation_minutes', 30)));
            if ($method === 'cod') {
                $this->reservations->commit($reservation, $userId);
            }
            $groups[$key]->items()->create([
                'tax_snapshot' => $taxLines->get($offer->id),
                'seller_offer_id' => $offer->id, 'product_variant_id' => $offer->product_variant_id,
                'product_name' => $item->product_name, 'variant_name' => $item->variant_name,
                'seller_name' => $item->seller_name, 'seller_sku' => $item->seller_sku,
                'quantity' => $item->quantity, 'unit_price' => $item->unit_price, 'line_total' => $item->line_total,
            ]);
        }
        app(SellerFinance::class)->snapshot($order);
        $order->histories()->create(['actor_id' => $userId, 'from_status' => null, 'to_status' => $status, 'source' => 'customer', 'reason' => $method === 'cod' ? 'Order placed with COD acceptance.' : 'Razorpay payment initiated.']);
        if ($method === 'cod') {
            app(OrderNotices::class)->confirmed($order);
        }
        $locked->update(['status' => 'ordered']);
        Cart::whereKey($locked->cart_id)->update(['status' => 'converted']);

        return $order->load(['sellerOrders.items']);
    }

    private function verifyPricing(CheckoutSession $checkout, Collection $offers): void
    {
        $snapshot = $checkout->pricing_snapshot;
        $addresses = new CheckoutAddress;
        Validator::make(
            ['shipping' => collect($snapshot['shipping_address'])->except('state_code')->all(), 'billing' => collect($snapshot['billing_address'])->except('state_code')->all()],
            [...$addresses->rules('shipping'), ...$addresses->rules('billing')]
        )->validate();

        $lines = $checkout->items->sortBy('seller_offer_id')->map(function ($item) use ($offers) {
            $offer = $offers->get($item->seller_offer_id);
            abort_unless($offer, 409, 'An item in this checkout is no longer available.');

            return ['offer' => $offer, 'quantity' => $item->quantity, 'gross' => CheckoutPricing::minor($offer->price) * $item->quantity];
        })->values()->all();
        $current = $this->pricing->calculate($lines, $snapshot['shipping_address'], $snapshot['coupon']['code'] ?? null, $checkout->user_id, $snapshot['email']);
        abort_unless($current == collect($snapshot)->except(['shipping_address', 'billing_address', 'email'])->all()
            && $checkout->currency === 'INR' && $checkout->grand_total === $current['grand_total']
            && CheckoutPricing::minor($checkout->grand_total) > 0, 409, 'Checkout pricing changed. Request a new quote.');
    }
}
