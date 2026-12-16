<?php

namespace App\Services\Payments;

use App\Models\PaymentIntent;
use App\Models\PaymentWebhookEvent;
use App\Services\Checkout\CheckoutPricing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Razorpay\Api\Errors\SignatureVerificationError;
use Razorpay\Api\Utility;

class RazorpayWebhooks
{
    public function __construct(private RazorpayGateway $gateway, private RazorpayPayments $payments) {}

    public function handle(string $body, string $signature, string $eventId): array
    {
        $this->gateway->requireAvailable();
        $secret = (string) config('razorpay.webhook_secret');
        abort_if($secret === '', 503, 'Razorpay webhook is unavailable.');
        abort_unless(strlen($body) <= 65536, 413);
        try {
            (new Utility)->verifyWebhookSignature($body, $signature, $secret);
        } catch (SignatureVerificationError) {
            abort(401, 'Invalid webhook signature.');
        }
        abort_unless(preg_match('/^[A-Za-z0-9_-]{1,150}$/D', $eventId), 422, 'Invalid webhook event identifier.');
        $payload = json_decode($body, true);
        $type = $payload['event'] ?? null;
        abort_unless(is_string($type) && strlen($type) <= 100, 422, 'Invalid webhook event.');

        $event = PaymentWebhookEvent::firstOrCreate(['provider' => 'razorpay', 'event_id' => $eventId], [
            'event_type' => $type, 'processing_status' => 'received',
            'safe_payload' => ['body_hash' => hash('sha256', $body)],
        ]);
        abort_unless(($event->safe_payload['body_hash'] ?? null) === hash('sha256', $body), 409, 'Webhook event identifier was reused.');
        if ($event->processing_status === 'processed') {
            return ['duplicate' => true];
        }

        if (in_array($type, ['payment.authorized', 'payment.captured', 'payment.failed', 'order.paid'], true)) {
            $entity = $payload['payload']['payment']['entity'] ?? [];
            $orderId = $entity['order_id'] ?? $payload['payload']['order']['entity']['id'] ?? null;
            abort_unless(RazorpayPayments::providerId($orderId, 'order'), 422, 'Invalid webhook order identifier.');
            $intent = PaymentIntent::where('provider', 'razorpay')->where('environment', 'test')->where('provider_reference', $orderId)->first();
            abort_unless($intent, 404, 'Razorpay order is not linked locally.');
            if ($type === 'order.paid' && empty($entity['id'])) {
                $this->payments->reconcile($intent);
            } else {
                $paymentId = $entity['id'] ?? null;
                abort_unless(RazorpayPayments::providerId($paymentId, 'pay')
                    && ($entity['amount'] ?? null) === $intent->amount_minor && ($entity['currency'] ?? null) === $intent->currency,
                    422, 'Razorpay webhook payment did not match.');
                $this->payments->accept($intent, $paymentId, $this->gateway->payment($paymentId));
            }
        }

        if (in_array($type, ['refund.created', 'refund.processed', 'refund.failed'], true)) {
            $id = $payload['payload']['refund']['entity']['id'] ?? null;
            abort_unless(RazorpayPayments::providerId($id, 'rfnd'), 422, 'Invalid refund identifier.');
            $this->recordRefund($id, $this->gateway->refund($id));
        }

        $event->update(['processing_status' => 'processed', 'processed_at' => now()]);
        Log::info('Razorpay Test Mode webhook processed', ['event_record_id' => $event->id]);

        return ['duplicate' => false];
    }

    public function recordRefund(string $id, array $refund): void
    {
        abort_unless(($refund['id'] ?? null) === $id && RazorpayPayments::providerId($refund['payment_id'] ?? null, 'pay'), 422, 'Invalid Razorpay refund.');
        DB::transaction(function () use ($id, $refund) {
            $intent = PaymentIntent::where('provider', 'razorpay')->where('environment', 'test')
                ->where('provider_payment_id', $refund['payment_id'])->lockForUpdate()->firstOrFail();
            $amount = $refund['amount'] ?? null;
            $status = $refund['status'] ?? null;
            abort_unless($intent->captured_at && ($refund['currency'] ?? null) === $intent->currency
                && is_int($amount) && $amount > 0 && $amount <= $intent->amount_minor
                && in_array($status, ['pending', 'processed', 'failed'], true), 422, 'Razorpay refund did not match the captured payment.');

            $transaction = $intent->transactions()->where('provider_transaction_id', $id)->first();
            if ($transaction) {
                abort_unless($transaction->transaction_type === 'refund' && CheckoutPricing::minor((string) $transaction->amount) === $amount, 409, 'Refund reference conflicts with the recorded amount.');
            }
            if (in_array($transaction?->status, ['processed', 'failed'], true)) {
                return;
            }
            $intent->transactions()->updateOrCreate(['provider_transaction_id' => $id], [
                'transaction_type' => 'refund', 'status' => $status, 'amount' => CheckoutPricing::decimal($amount),
            ]);
            if ($status === 'processed') {
                $total = $intent->transactions()->where('transaction_type', 'refund')->where('status', 'processed')
                    ->pluck('amount')->sum(fn ($value) => CheckoutPricing::minor((string) $value));
                abort_if($total > $intent->amount_minor, 422, 'Refunds exceed the captured amount.');
                $state = $total === $intent->amount_minor ? 'refunded' : 'partially_refunded';
                $intent->update(['status' => $state]);
                $intent->order()->update(['payment_status' => $state]);
            }
        }, 3);
    }
}
