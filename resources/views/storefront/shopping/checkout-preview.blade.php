@extends('layouts.storefront')
@section('title', 'Checkout')
@section('content')
<section class="container page-shell">
    <h1>Checkout</h1>
    <div class="shopping-panel" data-checkout
         data-placement="{{ config('marketplace.priced_checkout_placement_enabled') && config('marketplace.cod_enabled') ? 'enabled' : 'disabled' }}">
        <form class="checkout-form" data-quote-form hidden>
            <label data-guest-email>Email <input type="email" name="email" maxlength="255" autocomplete="email"></label>
            <h2>Shipping address</h2>
            <label data-saved-address hidden>Saved address <select name="address_id"></select></label>
            <fieldset data-address="shipping"></fieldset>
            <h2>Billing address</h2>
            <label><input type="checkbox" name="same_billing" checked> Use my shipping address</label>
            <label data-saved-billing hidden>Saved billing address <select name="billing_address_id"></select></label>
            <fieldset data-address="billing" hidden disabled></fieldset>
            <label>Coupon code <input name="coupon_code" maxlength="40" pattern="[A-Za-z0-9_\-]+"></label>
            <button class="button button-primary">Review order</button>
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
@endsection
