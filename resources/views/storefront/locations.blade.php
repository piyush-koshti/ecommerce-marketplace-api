@extends('layouts.storefront')
@section('title','Store locations')
@section('content')
<section class="container page-shell">
    <h1>Store locations</h1>
    <div class="account-cards">
        @forelse($locations as $location)
            <article class="break-words">
                <h2>{{ $location->name }}</h2>
                @if($location->display_name)<p>{{ $location->display_name }}</p>@endif
                <address>{{ $location->address }}<br>{{ $location->contact }}</address>
                <p>{{ implode(', ',array_filter([$location->zone,$location->region_state,$location->country])) }}</p>
                @if($location->service_language)<p>Service language {{ $location->service_language }}</p>@endif
                <p>Opening hours {{ $location->hours }}</p>
            </article>
        @empty
            <p>No locations are currently listed.</p>
        @endforelse
    </div>
    {{ $locations->links() }}
</section>
@endsection
