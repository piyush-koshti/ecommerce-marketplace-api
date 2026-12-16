@extends('layouts.storefront')
@section('title', 'Track a guest order')
@section('content')
<section class="container page-shell">
    <h1>Track a guest order</h1>
    @isset($record)
        <h2>{{ $record->order_number }} · {{ $record->status }}</h2>
        @foreach($record->sellerOrders as $group)
            <article class="shopping-panel">
                <h3>{{ $group->seller_order_number }} · {{ $group->status }}</h3>
                @forelse($group->shipments as $shipment)
                    <p>{{ $shipment->carrier_name }} · {{ $shipment->tracking_number }} · {{ $shipment->status }}</p>
                    @if($shipment->tracking_url)<a class="underline" rel="noreferrer noopener" href="{{ $shipment->tracking_url }}">Track with courier</a>@endif
                @empty
                    <p>No tracking information yet.</p>
                @endforelse
            </article>
        @endforeach
        <h2>Order history</h2>
        <ol>
        @foreach($record->histories->sortBy('id') as $event)
            <li>{{ $event->created_at }} · {{ $record->sellerOrders->find($event->seller_order_id)?->seller_order_number }} {{ str_replace('_',' ', $event->to_status) }}</li>
        @endforeach
        </ol>
    @else
        @if(session()->has('tracking.challenge'))
            <form class="shopping-panel grid gap-3" method="post" action="{{ route('tracking.verify') }}">
                @csrf
                <p>If the details match and email is available, enter the code sent to your checkout email within ten minutes.</p>
                <label>Verification code <input type="password" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" required></label>
                @error('code')<p role="alert">{{ $message }}</p>@enderror
                <button class="button">Track order</button>
            </form>
        @endif
        <form class="shopping-panel grid gap-3" method="post" action="{{ route('tracking.send') }}">
            @csrf
            <label>Order number <input name="order_number" maxlength="40" required></label>
            @error('order_number')<p role="alert">{{ $message }}</p>@enderror
            <label>Checkout email <input type="email" name="email" required></label>
            @error('email')<p role="alert">{{ $message }}</p>@enderror
            <button class="button">Request code</button>
        </form>
    @endisset
</section>
@endsection
