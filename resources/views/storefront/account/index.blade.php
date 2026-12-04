@extends('layouts.storefront')
@section('title','My account | '.config('storefront.brand_name'))
@section('content')
<section class="container page-shell">
    <div class="page-heading"><div><p class="eyebrow">CUSTOMER SPACE</p><h1>My account</h1><p class="muted">Manage your marketplace account.</p></div></div>
    <div class="shopping-panel" data-account-page><div class="loading-state">Checking your account…</div></div>
</section>
@endsection
