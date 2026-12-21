@extends('layouts.storefront')
@section('title','Support | '.config('storefront.brand_name'))
@section('content')
<section class="container page-shell" data-support>
    <h1>Support tickets</h1>
    <p role="status" data-feedback>Loading tickets…</p>
    <form class="checkout-form shopping-panel" data-new-ticket hidden>
        <label>Subject<input name="subject" required maxlength="160"></label>
        <label>Category<select name="category" required></select></label>
        <label>Order ID (optional)<input name="order_id" type="number" min="1"></label>
        <label>Message<textarea name="body" required maxlength="4000"></textarea></label>
        <button class="button button-primary">Create ticket</button>
    </form>
    <div data-ticket-list></div>
    <section class="shopping-panel" data-thread hidden>
        <h2 tabindex="-1"></h2>
        <div data-messages></div>
        <form class="checkout-form">
            <label>Message<textarea name="body" required maxlength="4000"></textarea></label>
            <button class="button button-primary">Reply</button>
        </form>
    </section>
</section>
@endsection