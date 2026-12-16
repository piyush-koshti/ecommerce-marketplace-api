@extends('layouts.storefront')
@section('title','Review moderation')
@section('content')
<section class="container page-shell">
    <h1>Moderation</h1>
    <h2>Seller submissions</h2>
    <div data-product-queue aria-live="polite" class="grid gap-4">Loading submissions…</div>
    <h2>Customer reviews</h2>
    <div data-moderation aria-live="polite" class="grid gap-4">Loading pending reviews…</div>
</section>
@endsection
