@extends('layouts.storefront')
@section('title','My orders')
@section('content')
<section class="container page-shell">
    <h1>My orders</h1>
    <a href="{{ route('storefront.notifications') }}">Notifications and preferences</a>
    <a href="{{ route('tracking.form') }}">Track a guest order</a>
    @unless(request()->route('order'))
        <form data-order-search class="flex flex-wrap items-end gap-3 mb-4" hidden role="search">
            <label>Order number or product
                <input class="block border rounded p-2" type="search" name="q" maxlength="100">
            </label>
            <label>Order status
                <select class="block border rounded p-2" name="status">
                    <option value="">All statuses</option>
                    <option value="pending_payment">Pending payment</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="delivered">Delivered</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </label>
            <button class="button" type="submit">Find orders</button>
        </form>
    @endunless
    <div class="shopping-panel" data-orders data-order-id="{{ request()->route('order') }}" aria-live="polite"><p>Loading orders…</p></div>
</section>
@endsection
