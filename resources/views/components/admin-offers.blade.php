@props(['product'])
@forelse($product->variants as $variant)
    <strong>{{ $variant->name }} #{{ $variant->id }} {{ $variant->barcode }}</strong>
    @forelse($variant->offers as $offer)
        <p>Seller #{{ $offer->seller_account_id }} &middot; {{ $offer->seller_sku }} &middot; INR {{ $offer->price }} &middot; {{ $offer->status }}
        @if($offer->relationLoaded('inventory')) Available {{ $offer->inventory?->available_quantity ?? 'unrecorded' }} @endif</p>
    @empty <p>No offers</p> @endforelse
@empty No variants @endforelse
