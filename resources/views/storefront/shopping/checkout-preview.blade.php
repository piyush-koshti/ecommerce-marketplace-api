@extends('layouts.storefront')
@section('title', 'Checkout')
@section('content')
<section class="container page-shell">
    <h1>Checkout</h1>
    <div class="shopping-panel" data-checkout>
        <nav data-steps aria-label="Checkout progress" hidden>
            @foreach(['Address', 'Delivery', 'Review order', 'Payment'] as $index => $label)
                <button type="button" disabled>{{ $index + 1 }}. {{ $label }}</button>
            @endforeach
        </nav>
        <form class="checkout-form"  data-quote-form hidden>
            <label data-guest-email>Email <input type="email" name="email" maxlength="255" autocomplete="email"></label>
            <h2>Shipping address</h2>
            <label data-saved-address hidden>Saved address <select name="address_id"></select></label>
            <fieldset data-address="shipping"></fieldset>
            <h2>Billing address</h2>
            <label><input type="checkbox" name="same_billing" checked> Use my shipping address</label>
            <label data-saved-billing hidden>Saved billing address <select name="billing_address_id"></select></label>
            <fieldset data-address="billing" hidden disabled></fieldset>
            <p>Use one coupon per order. Sign in for customer or group offers. The review shows your eligible discount.</p>
            <div class="coupon-entry"><label>Coupon code <input name="coupon_code" maxlength="40" pattern="[A-Za-z0-9_\-]+"></label>

            <button type="button" class="button button-secondary" data-remove-coupon hidden>Remove coupon</button></div>
            <button class="button button-primary" type="submit">Continue to delivery</button>
        </form>
        <div class="checkout-review" data-quote-result aria-live="polite"><p>Loading checkout…</p></div>
        <template data-checkout-address>
            <label>Recipient <input name="recipient_name" required maxlength="120"></label>
            <label>Mobile <input name="mobile" type="tel" required pattern="[+]?[0-9]{10,15}"></label>
            <label>Address line 1 <input name="address_line_1" required maxlength="255"></label>
            <label>Address line 2 <input name="address_line_2" maxlength="255"></label>
            <label>City <input name="city" required maxlength="120"></label>
            <label>State or union territory
                <select name="state" required>
                    <option value="">Select state</option>
                    @foreach (\App\Services\Checkout\CheckoutAddress::STATES as $code => $state)
                        <option value="{{ $code }}">{{ $state }}</option>
                    @endforeach
                </select>
            </label>
            <label>PIN code <input name="postal_code" required inputmode="numeric" pattern="[1-9][0-9]{5}"></label>
        </template>
    </div>
</section>
<dialog data-order-success aria-labelledby="receipt-title" class="m-auto max-h-[90dvh] w-[min(94vw,36rem)] overflow-y-auto overscroll-contain rounded-3xl bg-white text-slate-900 shadow-2xl backdrop:bg-slate-950/60">
    <form method="dialog">
        <header class="relative bg-emerald-50 px-6 py-7 text-center">
            <button type="submit" aria-label="Close confirmation" class="absolute top-2 right-2 size-11 rounded-full text-2xl hover:bg-emerald-100">&times;</button>
            <svg aria-hidden="true" viewBox="0 0 24 24" class="mx-auto mb-3 size-12 rounded-full bg-emerald-700 p-2 text-white" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m5 12 4 4L19 6"/></svg>
            <h2 id="receipt-title" tabindex="-1" autofocus class="text-xl font-bold sm:text-2xl">Thank you for your order!</h2>
            <p class="mt-1 text-sm text-emerald-900" data-receipt-payment>Payment successful</p>
        </header>
        <div class="space-y-5 p-5 text-sm sm:p-7">
            <dl data-receipt-details class="grid grid-cols-2 gap-3 wrap-anywhere"></dl>
            <p data-receipt-shipping hidden></p>
            <a class="underline" data-order-details hidden href="{{ route('storefront.order', ['order'=>'ORDER_NUMBER']) }}">View order details</a>
            <ul data-receipt-items class="divide-y divide-slate-200 border-y border-slate-200"></ul>
            <dl data-receipt-totals class="space-y-2 tabular-nums"></dl>
            <div class="flex flex-col gap-3 sm:flex-row-reverse">
                <a href="{{ route('storefront.catalog') }}" class="button button-primary flex-1">Continue Shopping</a>
                <button type="submit" class="button button-secondary">Close</button>
            </div>
        </div>
    </form>
</dialog>
@endsection
