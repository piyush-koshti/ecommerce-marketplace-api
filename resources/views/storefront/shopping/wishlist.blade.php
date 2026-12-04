@extends('layouts.storefront')
@section('title','Wishlist | '.config('storefront.brand_name'))
@section('content')
<section class="container page-shell"><div class="page-heading"><div><p class="eyebrow">SAVED FOR LATER</p><h1>Your wishlist</h1><p class="muted">Sign in to view and manage saved products.</p></div></div>
<div class="shopping-panel" data-wishlist-page><div class="loading-state">Loading wishlist…</div></div></section>
@endsection
