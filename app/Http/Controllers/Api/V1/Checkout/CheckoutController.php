<?php

namespace App\Http\Controllers\Api\V1\Checkout;

use App\Http\Controllers\Controller;
use App\Http\Middleware\RecordStorefrontVisit;
use App\Models\Cart;
use App\Models\CheckoutSession;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentIntent;
use App\Services\Checkout\CashOnDelivery;
use App\Services\Checkout\CheckoutAddress;
use App\Services\Checkout\CheckoutPlacement;
use App\Services\Checkout\CheckoutQuoteService;
use App\Services\Payments\RazorpayGateway;
use App\Services\Payments\RazorpayPayments;
use App\Services\StorefrontContent;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CheckoutController extends Controller
{
    public function quote(Request $request, CheckoutQuoteService $quotes, CheckoutAddress $addresses): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'address_id' => ['required_without:shipping', 'prohibits:shipping', 'integer'],
            'billing_address_id' => ['sometimes', 'prohibits:billing', 'integer'],
            'email' => [$user ? 'nullable' : 'required', 'email', 'max:255'],
            'coupon_codes' => ['missing'],
            'coupon_code' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{1,40}$/'],
            ...$addresses->rules('shipping'),
            ...$addresses->rules('billing'),
        ]);
        $cart = $user
            ? Cart::active()->where('user_id', $user->id)->orderBy('id')->firstOrFail()
            : Cart::active()->whereNull('user_id')->where('guest_token_hash', $this->guestHash($request))->firstOrFail();
        $shipping = $addresses->resolve($request, $data, 'shipping');
        $billing = $addresses->resolve($request, $data, 'billing', $shipping);

        $quote = $quotes->create(
            $cart, $user?->id, $data['address_id'] ?? null, $shipping, $billing,
            $user?->email ?? $data['email'], isset($data['coupon_code']) ? strtoupper($data['coupon_code']) : null,
        );
        RecordStorefrontVisit::attributeQuote($request, $quote->id);

        return $this->quoteResponse($quote, 201);
    }

    public function show(Request $request, string $checkout): JsonResponse
    {
        $owned = $this->owned($request, $checkout);
        if ($owned->status === 'ordered') {
            return ApiResponse::success(Order::where('checkout_session_id', $owned->id)->with('sellerOrders.items')->firstOrFail())
                ->header('Cache-Control', 'private, no-store');
        }
        abort_unless($owned->status === 'quoted' && $owned->expires_at->isFuture(), 409, 'Checkout quote has expired.');

        return $this->quoteResponse($owned->load('items'));
    }

    public function place(Request $request, string $checkout, CheckoutPlacement $placement): JsonResponse
    {
        $checkout = $this->owned($request, $checkout);
        $data = $request->validate(['payment_method' => ['required', 'in:online,cod']]);
        abort_if($this->paused($data['payment_method']), 503, 'This checkout method is temporarily unavailable.');
        if ($data['payment_method'] === 'online' && config('razorpay.enabled')) {
            return $this->paymentResponse(app(RazorpayPayments::class)->initiate($checkout));
        }
        abort_unless($checkout->status === 'quoted' && $checkout->expires_at->isFuture(), 409, 'Checkout quote has expired or was already used.');
        if ($data['payment_method'] === 'online') {
            return ApiResponse::error('PAYMENT_PROVIDER_NOT_CONFIGURED', 'Configure and approve a payment provider adapter before accepting online payments.', 503);
        }
        abort_unless((bool) config('marketplace.cod_enabled', false), 422, 'Cash on delivery is not enabled by marketplace policy.');
        $priced = ($checkout->pricing_snapshot['pricing_version'] ?? null) === '2';
        abort_unless($priced, 409, 'Request a new checkout quote.');
        abort_unless(config('marketplace.priced_checkout_placement_enabled'), 503, 'Order placement is unavailable.');

        $order = DB::transaction(function () use ($checkout, $placement) {
            return $placement->place($checkout, 'cod');
        }, 3);

        return ApiResponse::success($order, 201)->header('Cache-Control', 'private, no-store');
    }

    private function guestHash(Request $request): string
    {
        $token = $request->header('X-Guest-Cart-Token', '');
        abort_unless(preg_match('/^[A-Za-z0-9]{48}$/', $token), 404);

        return hash('sha256', $token);
    }

    private function paused(string $method): bool
    {
        $settings = app(StorefrontContent::class)->settings();

        return ($settings['pause_checkout'] ?? false) || ($settings['pause_'.$method] ?? false);
    }

    private function quoteResponse(CheckoutSession $checkout, int $status = 200): JsonResponse
    {
        $methods = [];
        if (($checkout->pricing_snapshot['rules_pending'] ?? null) === [] && $checkout->grand_total > 0) {
            if (! $this->paused('cod') && app(CashOnDelivery::class)->eligible($checkout)) {
                $methods[] = 'cod';
            }
            if (! $this->paused('online') && app(RazorpayGateway::class)->available()) {
                $methods[] = 'online';
            }
        }

        return ApiResponse::success([...$checkout->toArray(), 'payment_methods' => $methods], $status)
            ->header('Cache-Control', 'private, no-store');
    }

    public function reconcile(Request $request, string $checkout, RazorpayPayments $payments): JsonResponse
    {
        return $this->paymentResponse($payments->reconcile($payments->intent($this->owned($request, $checkout))));
    }

    public function verify(Request $request, string $checkout, RazorpayPayments $payments): JsonResponse
    {
        $intent = $payments->intent($this->owned($request, $checkout));
        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'regex:/^order_[A-Za-z0-9]{1,64}$/D'],
            'razorpay_payment_id' => ['required', 'string', 'regex:/^pay_[A-Za-z0-9]{1,64}$/D'],
            'razorpay_signature' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D'],
        ]);

        return $this->paymentResponse($payments->verify($intent, $data));
    }

    private function paymentResponse(PaymentIntent $intent): JsonResponse
    {
        $order = $intent->order;
        $confirmed = $intent->status === 'captured' && $intent->captured_at && $intent->provider_payment_id
            && $order->payment_status === 'paid' && $order->status === 'confirmed'
            && $order->checkout_session_id === $intent->checkout_session_id;
        $canPay = ! $intent->captured_at && $order->payment_status === 'pending'
            && $intent->provider_reference && $intent->checkout->expires_at->isFuture()
            && in_array($intent->status, ['pending', 'failed'], true)
            && app(RazorpayGateway::class)->available();

        return ApiResponse::success([
            'status' => $intent->status,
            'attempt_id' => $intent->attempt_id,
            'confirmation' => $confirmed ? $this->confirmation($order, $intent->method) : null,
            'order_number' => $order->payment_status === 'paid' ? $order->order_number : null,
            'checkout' => $canPay ? [
                'key' => config('razorpay.key_id'), 'order_id' => $intent->provider_reference,
                'amount' => $intent->amount_minor, 'currency' => $intent->currency,
            ] : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    private function confirmation(Order $order, string $method): array
    {
        $order->load('sellerOrders.items.variant.product.media');

        return [
            ...$order->only(['order_number', 'placed_at', 'status', 'payment_status', 'subtotal',
                'discount_total', 'shipping_total', 'tax_total', 'grand_total']),
            'payment_method' => $method,
            'items' => $order->sellerOrders->flatMap->items->map(function (OrderItem $item): array {
                $media = $item->variant?->product?->media->first();

                return [
                    ...$item->only(['product_name', 'variant_name', 'seller_name', 'quantity', 'unit_price']),
                    'image_url' => $media ? Storage::disk($media->disk)->url($media->path) : null,
                ];
            }),
        ];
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
