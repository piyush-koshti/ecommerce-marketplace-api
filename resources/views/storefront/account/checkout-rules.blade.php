@extends('layouts.storefront')
@section('title', 'Checkout rules')
@section('content')
<section class="container page-shell" data-checkout-rules>
    <h1>Checkout rules</h1>
    <div class="shopping-panel">
        <form class="checkout-form" data-rule-scope>
            <label>Configuration scope
                <select name="scope"><option value="marketplace">Marketplace</option><option value="seller">Seller account</option></select>
            </label>
            <label data-rule-seller hidden>Seller account ID <input name="seller" type="number" min="1"></label>
            <button class="button button-primary">Load rules</button>
        </form>
        <form class="checkout-form" data-rule-editor hidden>
            <label>Rule <select name="type"></select></label>
            <label><span data-rule-code-label>Rule key</span> <input name="code" required maxlength="40"></label>
            <div data-rule-fields></div>
            <button class="button button-primary">Save rule</button>
        </form>
        <p data-rule-message role="status"></p>
        <div data-rule-list></div>
        <div data-rule-pages></div>
    </div>
</section>
@endsection
