@php
    $availableOffers = $product->variants->flatMap(fn ($variant) => $variant->offers);
    $startingPrice = $availableOffers->min('price');
    $primaryMedia = $product->media->first();
    $imageUrl = $primaryMedia ? \Illuminate\Support\Facades\Storage::disk($primaryMedia->disk)->url($primaryMedia->path) : null;
    $firstOffer = $availableOffers->first();
@endphp
<article class="product-card">
    <a class="product-card-link" href="{{ route('storefront.product',$product->slug) }}" aria-label="View {{ $product->name }}">
        <div class="product-image-wrap">
            @if($imageUrl)<img src="{{ $imageUrl }}" alt="{{ $primaryMedia->alt_text ?: $product->name }}" loading="lazy">
            @else<span class="product-image-placeholder"><span class="placeholder-orbit"></span><span class="placeholder-letter">{{ mb_strtoupper(mb_substr($product->name,0,1)) }}</span></span>@endif
            <span class="product-badge">Available</span>
        </div>
        <div class="product-card-content">
            @if($product->brand)<p class="product-brand">{{ $product->brand->name }}</p>@endif
            <h3 class="product-name">{{ $product->name }}</h3><p class="product-category">{{ $product->category?->name }}</p>
            <div class="product-card-bottom"><div><span class="price-caption">Starting at</span><strong class="product-price">{{ $startingPrice !== null ? '₹'.number_format((float)$startingPrice,2) : 'Price unavailable' }}</strong></div><span class="product-arrow">↗</span></div>
        </div>
    </a>
    @if($firstOffer)<button class="quick-add button button-secondary" type="button" data-add-cart data-offer-id="{{ $firstOffer->id }}">Add to bag</button>@endif
    <button type="button" class="text-button px-3 py-2" data-compare="{{ $product->id }}">Compare</button>
</article>
