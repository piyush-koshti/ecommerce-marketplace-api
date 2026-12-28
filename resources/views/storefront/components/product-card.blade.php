@php
    $availableOffers = $product->variants->flatMap(fn ($variant) => $variant->offers);
    $startingPrice = $availableOffers->min('price');
    $primaryMedia = $product->media->first();
    $imageUrl = $primaryMedia ? \Illuminate\Support\Facades\Storage::disk($primaryMedia->disk)->url($primaryMedia->path) : null;
    $singleOffer = $availableOffers->count() === 1 ? $availableOffers->first() : null;
    $productUrl = route('storefront.product', $product->slug);
@endphp
<article class="product-card">
    <a class="product-card-link" href="{{ $productUrl }}" aria-label="View {{ $product->name }}">
        <div class="product-image-wrap">
            @if($imageUrl)<img src="{{ $imageUrl }}" alt="{{ $primaryMedia->alt_text ?: $product->name }}" loading="lazy">
            @else<span class="product-image-placeholder"><span class="placeholder-orbit"></span><span class="placeholder-letter">{{ mb_strtoupper(mb_substr($product->name,0,1)) }}</span></span>@endif
            @if($availableOffers->isNotEmpty())<span class="product-badge">Available</span>@endif
        </div>
        <div class="product-card-content">
            @if($product->brand)<p class="product-brand">{{ $product->brand->name }}</p>@endif
            <h3 class="product-name">{{ $product->name }}</h3><p class="product-category">{{ $product->category?->name }}</p>
            <div class="product-card-bottom"><div><span class="price-caption">Starting at</span><strong class="product-price">{{ $startingPrice !== null ? '₹'.number_format((float)$startingPrice,2) : 'Price unavailable' }}</strong></div><span class="product-arrow">↗</span></div>
        </div>
    </a>
    <button class="save-product" type="button" data-wishlist-add data-product-id="{{ $product->id }}" aria-label="Add {{ $product->name }} to wishlist">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M21 9c0 4-5 8-9 12C8 17 3 13 3 9a5 5 0 0 1 9-3 5 5 0 0 1 9 3Z"/></svg>
    </button>
    <div class="card-actions">
        @if($singleOffer)
            <button class="button button-secondary" type="button" data-add-cart data-offer-id="{{ $singleOffer->id }}">Add to bag</button>
        @else
            <a class="button button-secondary" href="{{ $productUrl }}">Choose options</a>
        @endif
        <button type="button" class="text-button" data-compare="{{ $product->id }}">Compare</button>
    </div>
</article>
