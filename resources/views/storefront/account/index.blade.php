@extends('layouts.storefront')
@section('title','My account | '.config('storefront.brand_name'))
@section('content')
<section class="container page-shell">
    <a class="button button-secondary" href="{{ route('storefront.support') }}">Support tickets</a>
    <div class="page-heading"><div><p class="eyebrow">YOUR MARKETPLACE</p><h1>My account</h1><p class="muted">Manage your profile, delivery addresses and security.</p></div></div>
    <div class="shopping-panel" data-account-page><div class="loading-state">Checking your account…</div></div>
</section>
@endsection
