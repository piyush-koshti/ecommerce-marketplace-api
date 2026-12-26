<?php

namespace App\Services\Payments;

use App\Models\Cart;
use App\Models\CheckoutSession;
use App\Models\PaymentIntent;
use App\Models\StockReservation;
use App\Services\Checkout\CheckoutPlacement;
use App\Services\Checkout\CheckoutPricing;
use App\Services\Inventory\StockReservationService;
use App\Services\OrderNotices;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Razorpay\Api\Errors\SignatureVerificationError;
use Razorpay\Api\Utility;

class RazorpayPayments
{
    public function __construct(
        private RazorpayGateway $gateway,
        private CheckoutPlacement $placement,
        private StockReservationService $stock,
    ) {}

    public function intent(CheckoutSession $checkout): PaymentIntent
    {
        return PaymentIntent::where('provider', 'razorpay')->where('environment', 'test')
            ->where('checkout_session_id', $checkout->id)->firstOrFail();
    }

    public function initiate(CheckoutSession $checkout): PaymentIntent
    {
        $this->gateway->requireAvailable();
        [$intent, $created] = DB::transaction(function () use ($checkout) {
            Cart::whereKey($checkout->cart_id)->lockForUpdate()->firstOrFail();
            $existing = PaymentIntent::where('cart_id', $checkout->cart_id)->lockForUpdate()->first();
            if ($existing) {
                abort_unless($existing->checkout_session_id === $checkout->id, 409, 'Resume payment from the original checkout.');

                return [$existing, false];
            }
            abort_unless(($checkout->pricing_snapshot['pricing_version'] ?? null) === '2', 409, 'Request a new checkout quote.');
            $order = $this->placement->place($checkout, 'online');

            return [PaymentIntent::create([
                'order_id' => $order->id, 'checkout_session_id' => $checkout->id, 'cart_id' => $checkout->cart_id,
                'provider' => 'razorpay', 'environment' => 'test', 'method' => 'online',
                'attempt_id' => (string) Str::uuid(), 'status' => 'created',
                'amount' => $checkout->grand_total, 'amount_minor' => CheckoutPricing::minor($checkout->grand_total),
                'currency' => 'INR',
            ]), true];
        }, 3);

        if ($created) {
            return $this->attachOrder($intent, $this->gateway->createOrder($intent));
        }

        return $this->reconcile($intent);
    }

    public function attachOrder(PaymentIntent $intent, array $order): PaymentIntent
    {
        abort_unless(($order['receipt'] ?? null) === $intent->attempt_id && ($order['currency'] ?? null) === $intent->currency
            && ($order['amount'] ?? null) === $intent->amount_minor && self::providerId($order['id'] ?? null, 'order'), 422, 'Razorpay order did not match the local payment.');

        return DB::transaction(function () use ($intent, $order) {
            $locked = PaymentIntent::lockForUpdate()->findOrFail($intent->id);
            abort_unless($locked->provider_reference === null || $locked->provider_reference === $order['id'], 409);
            if (! $locked->provider_reference) {
                $locked->update(['provider_reference' => $order['id'], 'status' => $locked->status === 'created' ? 'pending' : $locked->status]);
            }

            return $locked;
        }, 3);
    }

    public function verify(PaymentIntent $intent, array $input): PaymentIntent
    {
        $this->gateway->requireAvailable();
        $paymentId = $input['razorpay_payment_id'];
        abort_unless($intent->provider_reference && $intent->provider_reference === $input['razorpay_order_id'], 422, 'Razorpay order does not match.');
        try {
            (new Utility)->verifySignature($intent->provider_reference.'|'.$paymentId, $input['razorpay_signature'], config('razorpay.key_secret'));
        } catch (SignatureVerificationError) {
            abort(422, 'Invalid Razorpay payment signature.');
        }

        return $this->accept($intent, $paymentId, $this->gateway->payment($paymentId));
    }

    public function reconcile(PaymentIntent $intent): PaymentIntent
    {
        if (! $intent->provider_reference && $order = $this->gateway->findOrder($intent)) {
            $intent = $this->attachOrder($intent, $order);
        }
        if ($intent->provider_reference && ! $intent->captured_at) {
            $payments = collect($this->gateway->payments($intent->provider_reference));
            $payment = $payments->firstWhere('status', 'captured')
                ?? $payments->firstWhere('status', 'authorized')
                ?? $payments->firstWhere('status', 'failed');
            if ($payment) {
                $intent = $this->accept($intent, $payment['id'] ?? '', $payment);
            }
        }
        if ($intent->captured_at) {
            $this->fulfill($intent);
        } else {
            $this->releaseExpired($intent);
        }
        $intent->update(['reconciled_at' => now()]);

        return $intent->refresh();
    }

    public function accept(PaymentIntent $intent, string $paymentId, array $payment): PaymentIntent
    {
        abort_unless(self::providerId($paymentId, 'pay') && ($payment['id'] ?? null) === $paymentId
            && ($payment['order_id'] ?? null) === $intent->provider_reference
            && ($payment['amount'] ?? null) === $intent->amount_minor && ($payment['currency'] ?? null) === $intent->currency,
            422, 'Razorpay payment did not match the local payment.');
        $status = $payment['status'] ?? '';
        if (! in_array($status, ['authorized', 'captured', 'failed'], true)) {
            return $intent;
        }

        $intent = DB::transaction(function () use ($intent, $paymentId, $payment, $status) {
            $locked = PaymentIntent::lockForUpdate()->findOrFail($intent->id);
            if ($locked->captured_at) {
                abort_if($status === 'captured' && $locked->provider_payment_id !== $paymentId, 409, 'A second captured payment requires review.');

                return $locked;
            }
            $existing = $locked->transactions()->where('provider_transaction_id', $paymentId)->first();
            if ($existing && ($existing->status === $status || ($existing->status === 'authorized' && $status === 'failed'))) {
                return $locked;
            }
            $locked->transactions()->updateOrCreate(['provider_transaction_id' => $paymentId], [
                'transaction_type' => 'payment', 'status' => $status, 'amount' => $locked->amount,
            ]);
            if ($locked->status === 'authorized' && $status === 'failed' && $locked->provider_payment_id !== $paymentId) {
                return $locked;
            }
            $method = $payment['method'] ?? null;
            $locked->update([
                'status' => $status, 'provider_payment_id' => $paymentId,
                'method' => in_array($method, ['upi', 'card', 'netbanking', 'wallet', 'emi', 'paylater'], true) ? $method : 'online',
                $status.'_at' => now(), 'failure_code' => $status === 'failed' ? 'payment_failed' : null,
                'failure_description' => $status === 'failed' ? 'Razorpay reported a failed payment attempt.' : null,
            ]);

            return $locked;
        }, 3);

        if ($intent->captured_at) {
            $this->fulfill($intent);
        }

        return $intent;
    }

    public function fulfill(PaymentIntent $intent): void
    {
        DB::transaction(function () use ($intent) {
            $locked = PaymentIntent::lockForUpdate()->findOrFail($intent->id);
            $order = $locked->order()->lockForUpdate()->firstOrFail();
            if (! $locked->captured_at || $order->status === 'confirmed' || $order->payment_status === 'paid') {
                return;
            }
            abort_unless($order->status === 'pending_payment', 409, 'Captured payment requires order review.');
            foreach ($order->sellerOrders()->orderBy('id')->get() as $sellerOrder) {
                $latest = $this->reservations($sellerOrder->id)->get()->groupBy('inventory_item_id')->map->last();
                abort_unless($latest->count() === $sellerOrder->items()->distinct()->count('seller_offer_id'), 409, 'Captured order is missing inventory reservations.');
                foreach ($latest as $reservation) {
                    if ($reservation->status !== 'reserved' || $reservation->expires_at->isPast()) {
                        $this->stock->release($reservation);
                        $reservation = $this->stock->reserve($reservation->inventoryItem, 'seller_order', (string) $sellerOrder->id, $reservation->quantity);
                    }
                    $this->stock->commit($reservation, $order->user_id);
                }
                $sellerOrder->update(['status' => 'confirmed']);
            }
            $order->update(['status' => 'confirmed', 'payment_status' => 'paid']);
            app(OrderNotices::class)->confirmed($order);
            app(OrderNotices::class)->paymentConfirmed($order);
            $order->histories()->create(['from_status' => 'pending_payment', 'to_status' => 'confirmed', 'source' => 'razorpay', 'reason' => 'Test Mode capture verified.']);
        }, 3);
    }

    public function releaseExpired(PaymentIntent $intent): void
    {
        DB::transaction(function () use ($intent) {
            $locked = PaymentIntent::lockForUpdate()->findOrFail($intent->id);
            if ($locked->captured_at) {
                return;
            }
            $expired = $locked->checkout->expires_at->isPast();
            if ($expired) {
                $locked->update(['status' => 'expired']);
            }
            foreach ($locked->order->sellerOrders as $sellerOrder) {
                foreach ($this->reservations($sellerOrder->id)->where('status', 'reserved')->get() as $reservation) {
                    if ($expired || $reservation->expires_at->isPast()) {
                        $this->stock->release($reservation);
                    }
                }
            }
        }, 3);
    }

    public static function providerId(mixed $id, string $prefix): bool
    {
        return is_string($id) && preg_match('/^'.$prefix.'_[A-Za-z0-9]{1,64}$/D', $id);
    }

    private function reservations(int $sellerOrderId)
    {
        return StockReservation::where('reference_type', 'seller_order')
            ->where('reference_id', (string) $sellerOrderId)->orderBy('id');
    }
}
