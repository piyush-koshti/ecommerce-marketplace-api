<?php

namespace App\Services\Payments;

use App\Models\PaymentIntent;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class RazorpayGateway implements PaymentGateway
{
    public function available(): bool
    {
        return config('razorpay.enabled') && config('razorpay.mode') === 'test'
            && preg_match('/^rzp_test_[A-Za-z0-9]+$/D', (string) config('razorpay.key_id'))
            && filled(config('razorpay.key_secret'));
    }

    public function requireAvailable(): void
    {
        abort_unless($this->available(), 503, 'Razorpay Test Mode is unavailable.');
    }

    public function createOrder(PaymentIntent $intent): array
    {
        return $this->request('POST', 'orders', [
            'json' => ['amount' => $intent->amount_minor, 'currency' => $intent->currency, 'receipt' => $intent->attempt_id, 'partial_payment' => false],
        ]);
    }

    public function findOrder(PaymentIntent $intent): ?array
    {
        $items = $this->request('GET', 'orders', ['query' => ['receipt' => $intent->attempt_id, 'count' => 2]])['items'] ?? [];
        abort_if(count($items) > 1, 409, 'The Razorpay order requires manual reconciliation.');

        return $items[0] ?? null;
    }

    public function payments(string $orderId): array
    {
        return $this->request('GET', 'orders/'.rawurlencode($orderId).'/payments')['items'] ?? [];
    }

    public function payment(string $paymentId): array
    {
        return $this->request('GET', 'payments/'.rawurlencode($paymentId));
    }

    public function submitTestRefund(PaymentIntent $intent, int $minor, string $key): array
    {
        abort_unless(config('razorpay.submit_test_refunds') && $intent->environment === 'test' && $intent->provider === 'razorpay' && $intent->captured_at && $minor > 0 && $minor <= $intent->amount_minor, 409);

        return $this->request('POST', 'payments/'.rawurlencode($intent->provider_payment_id).'/refund', [
            'headers' => ['X-Refund-Idempotency' => $key],
            'json' => ['amount' => $minor, 'receipt' => $key, 'speed' => 'normal'],
        ]);
    }

    public function refund(string $refundId): array
    {
        return $this->request('GET', 'refunds/'.rawurlencode($refundId));
    }

    private function request(string $method, string $path, array $options = []): array
    {
        $this->requireAvailable();
        try {
            $response = Http::baseUrl('https://api.razorpay.com/v1/')
                ->withBasicAuth(config('razorpay.key_id'), config('razorpay.key_secret'))
                ->acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(8)
                ->send($method, $path, $options);
        } catch (ConnectionException) {
            abort(503, 'Razorpay did not respond. Check the existing payment before retrying.');
        }
        abort_unless($response->successful() && is_array($response->json()), 503, 'Razorpay could not confirm the request.');

        return $response->json();
    }
}
