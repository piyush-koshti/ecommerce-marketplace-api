<?php

namespace Tests\Feature\Api\V1;

use App\Models\PaymentIntent;
use App\Services\Payments\RazorpayGateway;
use App\Services\Payments\RazorpayPayments;
use App\Services\Payments\RazorpayWebhooks;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\RefreshDatabase;
use Tests\TestCase;

class RazorpaySignatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'razorpay.enabled' => true,
            'razorpay.mode' => 'test',
            'razorpay.key_id' => 'rzp_test_fixture',
            'razorpay.key_secret' => 'payment-test-secret',
            'razorpay.webhook_secret' => 'webhook-test-secret',
        ]);
        Http::preventStrayRequests();
    }

    public function test_invalid_payment_signature_is_rejected_before_contacting_razorpay(): void
    {
        $intent = new PaymentIntent;
        $intent->provider_reference = 'order_fixture';
        $gateway = $this->partialMock(RazorpayGateway::class);
        $gateway->shouldNotReceive('payment');

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Invalid Razorpay payment signature.');

        app(RazorpayPayments::class)->verify($intent, [
            'razorpay_order_id' => 'order_fixture',
            'razorpay_payment_id' => 'pay_fixture',
            'razorpay_signature' => str_repeat('0', 64),
        ]);
    }

    public function test_signed_webhook_is_processed_once(): void
    {
        $body = '{"event":"unhandled.event"}';
        $signature = hash_hmac('sha256', $body, 'webhook-test-secret');
        $webhooks = app(RazorpayWebhooks::class);

        $this->assertSame(['duplicate' => false], $webhooks->handle($body, $signature, 'evt_fixture'));
        $this->assertSame(['duplicate' => true], $webhooks->handle($body, $signature, 'evt_fixture'));
        $this->assertDatabaseCount('payment_webhook_events', 1);
    }

    public function test_webhook_rejects_a_changed_body_before_recording_the_event(): void
    {
        $body = '{"event":"unhandled.event"}';
        $signature = hash_hmac('sha256', $body, 'webhook-test-secret');

        try {
            app(RazorpayWebhooks::class)->handle($body.' ', $signature, 'evt_fixture');
            $this->fail('The modified webhook body was accepted.');
        } catch (HttpException $exception) {
            $this->assertSame(401, $exception->getStatusCode());
        }

        $this->assertDatabaseCount('payment_webhook_events', 0);
    }
}
