@extends('layouts.storefront')
@section('title',$product->name.' | '.config('storefront.brand_name'))
@section('content')
<section class="container page-shell">
    <nav class="breadcrumbs"><a href="{{ route('storefront.home') }}">Home</a> / <a href="{{ route('storefront.catalog') }}">Products</a> / {{ $product->name }}</nav>
    <div class="product-detail">
        <div class="detail-gallery">
            @forelse($product->media as $media)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk($media->disk)->url($media->path) }}" alt="{{ $media->alt_text ?: $product->name }}" loading="lazy">
            @empty
                <div class="detail-placeholder">{{ mb_strtoupper(mb_substr($product->name,0,1)) }}</div>
            @endforelse
        </div>
        <div class="detail-info">
            <p class="eyebrow">{{ $product->brand?->name ?? 'MARKETPLACE PRODUCT' }}</p>
            <h1>{{ $product->name }}</h1><p class="muted">{{ $product->category?->name }}</p>
            <div class="detail-description">{!! nl2br(e($product->description ?? 'Product description is not available.')) !!}</div>
            <label class="detail-label" for="offer-select">Choose seller / offer</label>
            <select id="offer-select" data-offer-select>
                @foreach($product->variants as $variant)
                    @foreach($variant->offers as $offer)
                        @php $available=max(0,$offer->inventory->quantity_on_hand-$offer->inventory->quantity_reserved-$offer->inventory->quantity_damaged); @endphp
                        <option value="{{ $offer->id }}" data-price="{{ $offer->price }}" data-stock="{{ $available }}" data-sku="{{ $offer->seller_sku }}" data-variant="{{ $variant->name }}" data-seller="{{ $offer->sellerAccount->name ?? 'Marketplace seller' }}">
                            {{ $variant->name }} · {{ $offer->sellerAccount->name ?? 'Seller' }} · ₹{{ number_format((float)$offer->price,2) }}
                        </option>
                    @endforeach
                @endforeach
            </select>
            <div class="detail-price" data-detail-price>₹{{ number_format((float)($product->variants->flatMap->offers->min('price') ?? 0),2) }}</div>
            <p class="muted" data-detail-meta>SKU and stock are based on selected offer.</p>
            <div class="quantity-row"><label for="detail-quantity">Quantity</label><input id="detail-quantity" type="number" min="1" max="1000" value="1" data-detail-quantity></div>
            <button class="button button-primary button-wide" type="button" data-detail-add>Add to bag</button>
            <button class="button button-secondary button-wide" type="button" data-wishlist-add data-product-id="{{ $product->id }}">♡ Add to wishlist</button>
            <p class="fine-print">Final price and stock are revalidated by the marketplace when adding to your cart and at checkout.</p>
        </div>
    </div>
    @if($related->count())<section class="section-block"><div class="section-heading"><div><p class="eyebrow">MORE TO EXPLORE</p><h2>Related products</h2></div><a href="{{ route('storefront.catalog',['category_id'=>$product->category_id]) }}">View category ↗</a></div><div class="product-grid">@foreach($related as $item)@include('storefront.components.product-card',['product'=>$item])@endforeach</div></section>@endif
</section>
@endsection
