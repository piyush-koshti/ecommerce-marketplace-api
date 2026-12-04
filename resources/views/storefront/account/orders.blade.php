@extends('layouts.storefront')
@section('title','My orders')
@section('content')
<section class="container page-shell"><h1>My orders</h1><div class="shopping-panel" data-orders data-order-id="{{ request()->route('order') }}"><p>Loading orders…</p></div></section>
@endsection
