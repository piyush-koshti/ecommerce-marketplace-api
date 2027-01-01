@extends('layouts.storefront')
@section('title','My account | '.config('storefront.brand_name'))
@section('content')
<section class="container page-shell">
    <nav class="account-actions" aria-label="Quick actions">
        @foreach(['support'=>['headset','Support tickets'], 'seller'=>['store','Seller workspace'], 'notifications'=>['bell','Notifications'], 'orders'=>['bag','My orders']] as $destination=>[$icon,$label])
            <a class="button button-secondary" href="{{ route('storefront.'.$destination) }}"><x-admin-icon :name="$icon" /> {{ $label }}</a>
        @endforeach
    </nav>
    <div class="page-heading"><div><p class="eyebrow">YOUR MARKETPLACE</p><h1>My account</h1><p class="muted">Manage your profile, delivery addresses and security.</p></div></div>
    <div class="shopping-panel" data-account-page data-order-route="{{ route('storefront.order', 0) }}"><div class="loading-state">Checking your account…</div></div>
</section>
@endsection
