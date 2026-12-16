@extends('layouts.storefront')
@section('title','Your lists')
@section('content')
<section class="container page-shell">
    <h1>Your lists</h1>
    <p>Compare up to four products in the same category. Prices reflect current seller offers.</p>
    <div data-lists aria-live="polite">Loading your lists…</div>
</section>
@endsection
