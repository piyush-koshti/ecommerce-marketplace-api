@extends('layouts.storefront')
@section('title', 'Cancellation requests')
@section('content')
<section class="container page-shell">
    <h1>Cancellation requests</h1>
    <p>Review all items in each seller order before releasing stock.</p>
    <div data-cancellations aria-live="polite" class="grid gap-4 py-6">Loading requests…</div>
    <h2>Returns and refunds</h2>
    <p>Only record confirmed transfers here. Approval does not send funds.</p>
    <div data-adjustments data-labels="{{ json_encode(\App\Support\MarketplaceLabels::display(returns:true), JSON_THROW_ON_ERROR) }}" aria-live="polite" class="grid gap-4 py-6">Loading returns…</div>
</section>
@endsection
