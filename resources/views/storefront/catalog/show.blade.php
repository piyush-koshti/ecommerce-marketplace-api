@extends('layouts.storefront')
@section('title',$product->meta_title ?? ($product->name.' | '.config('storefront.brand_name')))
@section('meta_description', $product->meta_description ?? Str::limit(strip_tags($product->description ?: $product->name),155))
@push('metadata')
@php
    $gallery = $product->media->filter->hasPreview()->values();
    $offers = $product->variants->flatMap->offers;
    $schema = ['@context'=>'https://schema.org','@type'=>'Product','name'=>$product->name,'description'=>$product->description,
        'offers'=>['@type'=>'AggregateOffer','priceCurrency'=>'INR','lowPrice'=>$offers->min('price'),'highPrice'=>$offers->max('price'),'offerCount'=>$offers->count(),'availability'=>'https://schema.org/InStock']];
    $schema['url']=\App\Services\StorefrontSeo::url(route('storefront.product',$product->slug));
    $schema['category']=$product->category->name;
    if($product->brand){
        $schema['brand']=['@type'=>'Brand','name'=>$product->brand->name];
    }
    if ($rating->total) {
        $schema['aggregateRating']=['@type'=>'AggregateRating','ratingValue'=>round($rating->average,2),'ratingCount'=>$rating->total];
    }
    if ($image=$gallery->first()) {
        $schema['image']=$gallery->map(fn($photo)=>\App\Services\StorefrontSeo::url(route('catalogue.image', ['cataloguePath' => $photo->path])))->values()->all();
    }
@endphp
@isset($schema['image'])<meta property="og:image" content="{{ $schema['image'][0] }}"><meta property="og:image:alt" content="{{ $image->alt_text ?: $product->name }}">@endisset
<script type="application/ld+json">{!! \Illuminate\Support\Js::encode($schema) !!}</script>
@endpush
@section('content')
<section class="container page-shell">
    <nav aria-label="Breadcrumb" class="breadcrumbs"><a href="{{ route('storefront.home') }}">Home</a> / <a href="{{ route('storefront.catalog') }}">Products</a> / {{ $product->name }}</nav>
    <div class="product-detail">
        <section class="detail-gallery" aria-label="Product images">
            @if($cover = $gallery->first())
                <button type="button" data-enlarge aria-label="Enlarge image" title="Enlarge image">
                    <img data-gallery-main fetchpriority="high" width="720" height="720" src="{{ route('catalogue.image', ['cataloguePath' => $cover->path]) }}" alt="{{ $cover->alt_text ?: $product->name }}">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9V3h6m6 0h6v6m0 6v6h-6m-6 0H3v-6"/></svg>
                </button>
                <dialog data-enlarged aria-label="Product image gallery">
                    <div class="flex items-center justify-between">
                        <span aria-live="polite" data-counter></span>
                        <button type="button" class="text-button" data-zoom aria-pressed="false">Zoom in</button>
                        <button type="button" data-close title="Close image" aria-label="Close image" autofocus><svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                    </div>
                    <div class="relative">
                        <div class="gallery-zoom"><img data-current-image alt=""></div>
                        @if($gallery->count()>1)
                            <button type="button" data-step="-1" title="Previous image" aria-label="Previous image"><svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4l-8 8 8 8"/></svg></button>
                            <button type="button" data-step="1" title="Next image" aria-label="Next image"><svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 4l8 8-8 8"/></svg></button>
                        @endif
                    </div>
                    <div class="gallery-thumbs" data-viewer-thumbs></div>
                </dialog>
                @if($gallery->count() > 1)
                    <div class="gallery-thumbs">
                        @foreach($gallery as $media)
                            <button type="button" aria-label="Show image {{ $loop->iteration }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" data-gallery-item data-shade="{{ preg_match('/-colour-([a-z0-9-]+)\.webp$/D',$media->path,$matches) ? $matches[1] : '' }}">
                                <img width="76" height="76" loading="lazy" src="{{ route('catalogue.image', ['cataloguePath' => $media->path]) }}" alt="{{ $media->alt_text ?: $product->name }}">
                            </button>
                        @endforeach
                    </div>
                @endif
            @else
                <div class="detail-placeholder">{{ mb_strtoupper(mb_substr($product->name,0,1)) }}</div>
            @endif
        </section>
        <div class="detail-info">
            <p class="eyebrow">{{ $product->brand?->name ?? 'MARKETPLACE PRODUCT' }}</p>
            <h1>{{ $product->name }}</h1><p class="muted"><a href="{{ route('storefront.category',$product->category->slug) }}">{{ $product->category->name }}</a>
            @if($product->brand) &middot; <a href="{{ route('storefront.brand',$product->brand->slug) }}">{{ $product->brand->name }}</a>@endif</p>
            @if($product->variants->isNotEmpty() && $product->variants->every(fn($variant)=>is_string($variant->attribute_values['size']??null) && is_string($variant->attribute_values['colour']??null)))
                <div class="my-4 grid grid-cols-2 gap-3" data-clothing-options hidden>
                    @foreach(['colour','size'] as $key)
                        <label class="detail-label">{{ ucfirst($key) }}
                            <select data-choice="{{ $key }}">
                                @foreach($product->variants->pluck('attribute_values.'.$key)->unique() as $value)
                                    <option value="{{ $value }}">{{ $value }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endforeach
                </div>
            @endif
            <label class="detail-label" for="offer-select">Choose seller / offer</label>
            @php $stockLabels=\App\Support\MarketplaceLabels::display(true); @endphp
            <select id="offer-select"  data-offer-select>
                @foreach($product->variants as $variant)
                    @foreach($variant->offers as $offer)
                        @php $available=max(0,$offer->inventory->quantity_on_hand-$offer->inventory->quantity_reserved-$offer->inventory->quantity_damaged); @endphp
                        <option value="{{ $offer->id }}" data-price="{{ $offer->price }}" data-stock="{{ $available }}" data-stock-label="{{ $stockLabels[$available>0?'in_stock':'out_of_stock']['label'] }}" data-stock-description="{{ $stockLabels[$available>0?'in_stock':'out_of_stock']['description'] }}" data-sku="{{ $offer->seller_sku }}" data-variant="{{ $variant->name }}" data-size="{{ $variant->attribute_values['size']??'' }}" data-colour="{{ $variant->attribute_values['colour']??'' }}" data-shade="{{ \Illuminate\Support\Str::slug((string)($variant->attribute_values['colour']??'')) }}"  data-seller="{{ $offer->sellerAccount->display_name ?: $offer->sellerAccount->slug }}">
                            {{ $variant->name }} · {{ $offer->sellerAccount->display_name ?: $offer->sellerAccount->slug }} · ₹{{ number_format((float)$offer->price,2) }}
                        </option>
                    @endforeach
                @endforeach
            </select>
            <div class="detail-price" data-detail-price>₹{{ number_format((float)($product->variants->flatMap->offers->min('price') ?? 0),2) }}</div>
            <p class="muted" data-detail-meta>SKU and stock are based on selected offer.</p>
            <div class="quantity-row"><label for="detail-quantity">Quantity</label><input id="detail-quantity" type="number" min="1" max="1000" value="1" data-detail-quantity></div>
            <button class="button button-primary button-wide" type="button" data-detail-add @disabled($offers->isEmpty())>Add to bag</button>
            <button class="button button-secondary button-wide" type="button" data-wishlist-add data-product-id="{{ $product->id }}">♡ Add to wishlist</button>
            <button class="button button-secondary" type="button" data-compare="{{ $product->id }}">Compare</button>
            <a href="{{ route('storefront.lists') }}">Your lists and recent views</a>
            <p class="fine-print">Final price and stock are revalidated by the marketplace when adding to your cart and at checkout.</p>
        </div>
    </div>
    <section class="section-block product-overview">
        <h2>Product details</h2>
            <div class="detail-description">{!! nl2br(e($product->description ?? 'Product description is not available.')) !!}</div>
            @foreach($product->variants as $variant)
                @if($variant->offers->isNotEmpty() && $variant->attribute_values)
                    <details class="my-4 rounded-xl border border-slate-200 p-4">
                        <summary class="cursor-pointer font-semibold">Specifications for {{ $variant->name }}</summary>
                        <dl class="mt-3 grid grid-cols-2 gap-3 break-words">
                            @foreach($variant->attribute_values as $attribute => $value)
                                @if(is_scalar($value))
                                    <dt>{{ ucfirst(str_replace(['-', '_'], ' ', $attribute)) }}</dt>
                                    <dd>{{ $value }}</dd>
                                @endif
                            @endforeach
                        </dl>
                    </details>
                @endif
            @endforeach
            @foreach($stores as $store)
                <aside class="my-3 break-words">
                    @if($store['logo'])<img width="56" height="56" loading="lazy" src="{{ $store['logo'] }}" alt="">@endif
                    <strong>{{ $store['name'] }}</strong><p>{{ $store['description'] }}</p>
                </aside>
            @endforeach
    </section>
    <section class="section-block" id="reviews">
        <h2>Verified purchase reviews</h2>
        @if($rating->total)
            <p>{{ number_format($rating->average,1) }} / 5 · {{ $rating->total }} ratings</p>
        @else
            <p>No published reviews yet.</p>
        @endif
        <div class="my-4" aria-live="polite" data-review-product="{{ $product->id }}"><a href="{{ route('storefront.auth','login') }}">Sign in to review your purchase</a></div>
        @foreach($reviews as $review)
            <article class="shopping-panel my-3 break-words">
                <strong>{{ $review->rating }} / 5 · Verified purchase</strong>
                <p>{{ $review->body }}</p>
            </article>
        @endforeach
        {{ $reviews->fragment('reviews')->links() }}
    </section>
    @if($related->count())<section class="section-block"><div class="section-heading"><div><p class="eyebrow">MORE TO EXPLORE</p><h2>Related products</h2></div><a href="{{ route('storefront.category',$product->category->slug) }}">View category ↗</a></div><div class="product-grid">@foreach($related as $item)@include('storefront.components.product-card',['product'=>$item])@endforeach</div></section>@endif
</section>
@endsection
