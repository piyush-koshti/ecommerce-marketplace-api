@extends('layouts.storefront')
@section('title','Your bag | '.config('storefront.brand_name'))
@section('content')
<section class="container page-shell"><div class="page-heading"><div><p class="eyebrow">YOUR SELECTION</p><h1>Your shopping bag</h1><p class="muted">Prices and availability are refreshed by the marketplace.</p></div></div>
<a class="button" href="{{ route('storefront.lists') }}">Saved for later and recent views</a>
<div class="shopping-panel" data-cart-page aria-live="polite"><div class="loading-state">Loading your bag…</div></div></section>
@endsection
