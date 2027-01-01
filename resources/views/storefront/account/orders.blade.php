@extends('layouts.storefront')
@section('title','My orders')
@section('content')
<section class="container page-shell">
    @php($orderLabels = \App\Support\MarketplaceLabels::display())
    <nav class="mb-5 flex flex-wrap items-center gap-3" aria-label="Order actions">
    @if(request()->route('order'))
        <a class="button button-secondary" href="{{ route('storefront.orders') }}"><x-admin-icon name="back" /> Back to orders</a>
        <a class="button" href="{{ route('storefront.support') }}">Contact support</a>
        <a class="button" href="{{ route('storefront.catalog') }}">Continue shopping</a>
    @else
        <h1>My orders</h1>
    @endif
    <a href="{{ route('storefront.notifications') }}">Notifications and preferences</a>
    <a href="{{ route('tracking.form') }}">Track a guest order</a>
    </nav>
    @if(\App\Support\IsolatedSimulation::available() && !request()->route('order'))
        <section class="my-4 rounded-lg border p-4" aria-labelledby="voucher-title">
            <h2 id="voucher-title">Synthetic gift vouchers</h2>
            <p>Test codes are shown once. They have no monetary value.</p>
            <div data-voucher-list aria-live="polite">Loading vouchers...</div>
        </section>
    @endif
    @unless(request()->route('order'))
        <form data-order-search class="flex flex-wrap items-end gap-3 mb-4" hidden role="search">
            <label>Order number or product
                <input class="block border rounded p-2" type="search" name="q" maxlength="100">
            </label>
            <label>Order status
                <select class="block border rounded p-2" name="status">
                    <option value="">All statuses</option>
                    @foreach($orderLabels as $code=>$definition)
                        <option value="{{ $code }}">{{ $definition['label'] }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button button-primary" type="submit"><x-admin-icon name="search" /> Find orders</button>
            <button class="button button-secondary" type="reset">Clear filters</button>
        </form>
    @endunless
    <template id="buy-again"><x-admin-icon name="reset" /> Buy again</template>
    <template id="order-download"><x-admin-icon name="download" /></template>
    <template id="view-order"><x-admin-icon name="view" /> View order</template>
    <div class="order-workspace" data-order-route="{{ route('storefront.order', 0) }}" data-orders data-order-labels="{{ json_encode($orderLabels, JSON_THROW_ON_ERROR) }}" data-return-reasons="{{ json_encode(\App\Support\ReturnReasons::active(), JSON_THROW_ON_ERROR) }}" data-order-id="{{ request()->route('order') }}" aria-live="polite"><p>Loading orders…</p></div>
</section>
@endsection
