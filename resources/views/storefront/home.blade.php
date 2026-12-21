@extends('layouts.storefront')

@php($identity=app(\App\Services\StorefrontContent::class)->settings())
@section('title', $identity['meta_title'] ?? (($identity['brand_name'] ?? config('storefront.brand_name')).' | Find the things you love'))
@section('meta_description', $identity['meta_description'] ?? 'Discover products from approved marketplace sellers.')

@section('content')
    @foreach($banners as $banner)
        <a class="container block [overflow-wrap:anywhere]" href="{{ $banner->destination }}">
            <picture>
                <source media="(max-width: 640px)" srcset="{{ Storage::disk('public')->url($banner->mobile) }}">
                <img class="w-full" alt="" loading="{{ $loop->first?'eager':'lazy' }}" src="{{ Storage::disk('public')->url($banner->desktop) }}">
            </picture>
            <strong>{{ $banner->title }}</strong>
            <p>{{ $banner->body }}</p>
        </a>
    @endforeach
    <section class="hero-section">
        <div class="container hero-grid">
            <div class="hero-copy">
                <span class="eyebrow"><span class="eyebrow-dot"></span>{{ $hero['eyebrow'] }}</span>
                <h1>{{ $hero['title'] }}</h1>
                <p>{{ $hero['description'] }}</p>
                <div class="hero-actions">
                    <a class="button button-primary" href="#featured">{{ $hero['primary_label'] }} <span aria-hidden="true">→</span></a>
                    <a class="button button-secondary" href="#categories">{{ $hero['secondary_label'] }}</a>
                </div>
                <div class="hero-trust">
                    <span class="trust-icon">✓</span>
                    <span>Browse active offers from approved sellers</span>
                </div>
            </div>
            <div class="hero-art" aria-label="Marketplace collection illustration">
                <div class="hero-art-glow"></div>
                <div class="hero-art-card hero-art-card-back">
                    <span class="art-spark">✳</span>
                    <span class="art-back-label">DISCOVER</span>
                </div>
                <div class="hero-art-card hero-art-card-front">
                    <div class="art-orb art-orb-one"></div>
                    <div class="art-orb art-orb-two"></div>
                    <div class="art-center-symbol">m</div>
                    <span class="art-front-caption">GOOD FINDS, ALL IN ONE PLACE</span>
                </div>
                <span class="floating-note floating-note-one">Curated discovery <b>✦</b></span>
                <span class="floating-note floating-note-two"><b>✓</b> Approved sellers</span>
            </div>
        </div>
        <div class="hero-bottom-line"></div>
    </section>

    <section class="container category-section section-spacing" id="categories">
        <div class="section-heading">
            <div>
                <span class="eyebrow">BROWSE YOUR WAY</span>
                <h2>Explore categories</h2>
                <p>Start with what you're looking for.</p>
            </div>
            <a class="text-link" href="#featured">Explore products <span aria-hidden="true">→</span></a>
        </div>
        @if($categories->isNotEmpty())
            <div class="category-grid">
                @foreach($categories as $index => $category)
                    <a class="category-tile category-tone-{{ $index % 6 }}" href="{{ route('storefront.catalog', ['category_id' => $category->id]) }}">
                        @if($category->image_path)
                            <img loading="lazy" class="size-16 object-contain" alt="" src="{{ Storage::disk('public')->url($category->image_path) }}">
                        @else
                            <span class="category-art" aria-hidden="true">{{ ['✳','◈','✦','⬡','✧','◉'][$index % 6] }}</span>
                        @endif
                        <span class="category-tile-name">{{ $category->name }}</span>
                        <span class="category-tile-meta">{{ $category->children_count }} subcategories</span>
                        <span class="category-tile-arrow" aria-hidden="true">↗</span>
                    </a>
                @endforeach
            </div>
        @else
            <div class="empty-state">
                <span class="empty-state-icon">◈</span>
                <h3>Categories are being prepared</h3>
                <p>Once active categories are added, they will appear here.</p>
            </div>
        @endif
    </section>

    <section class="featured-section section-spacing" id="featured">
        <div class="container">
            <div class="section-heading">
                <div>
                    <span class="eyebrow">A GOOD PLACE TO START</span>
                    <h2>{{ $search !== '' ? 'Search results' : ($selectedCategoryId ? 'Products in this category' : 'Featured finds') }}</h2>
                    <p>
                        @if($search !== '')
                            Showing available products matching “{{ $search }}”.
                        @elseif($selectedCategoryId)
                            Browse currently available products in your selected category.
                        @else
                            Discover products with active offers and available inventory.
                        @endif
                    </p>
                </div>
                @if($search !== '' || $selectedCategoryId)
                    <a class="text-link" href="{{ route('storefront.home') }}">Clear filters <span aria-hidden="true">×</span></a>
                @endif
            </div>

            @if($products->isNotEmpty())
                <div class="product-grid">
                    @foreach($featuredProducts as $product)
                        @include('storefront.components.product-card', ['product' => $product])
                    @endforeach
                </div>
            @else
                <div class="empty-state">
                    <span class="empty-state-icon">⌕</span>
                    <h3>{{ $search !== '' ? 'No matching products found' : 'Products are coming soon' }}</h3>
                    <p>{{ $search !== '' ? 'Try another search term or browse our categories.' : 'Approved products with available inventory will appear here.' }}</p>
                    @if($search !== '' || $selectedCategoryId)
                        <a class="button button-secondary" href="{{ route('storefront.home') }}">Browse all products</a>
                    @endif
                </div>
            @endif
        </div>
    </section>

    @if($promotions)
        <section class="container promotion-section section-spacing" aria-label="Marketplace highlights">
            @foreach($promotions as $promotion)
                <article class="promotion-card promotion-{{ $promotion['tone'] }}">
                    <div>
                        <span class="eyebrow">{{ $promotion['eyebrow'] }}</span>
                        <h2>{{ $promotion['title'] }}</h2>
                        <p>{{ $promotion['description'] }}</p>
                    </div>
                    <span class="promotion-symbol" aria-hidden="true">{{ $loop->first ? '✳' : '◈' }}</span>
                </article>
            @endforeach
        </section>
    @endif

    <section class="container new-arrivals-section section-spacing" id="new-arrivals">
        <div class="section-heading">
            <div>
                <span class="eyebrow">FRESHLY APPROVED</span>
                <h2>New arrivals</h2>
                <p>Recently approved products with active, available offers.</p>
            </div>
        </div>
        @if($newArrivals->isNotEmpty())
            <div class="product-grid product-grid-compact">
                @foreach($newArrivals as $product)
                    @include('storefront.components.product-card', ['product' => $product])
                @endforeach
            </div>
        @else
            <div class="empty-state empty-state-compact">
                <h3>New arrivals will appear here</h3>
                <p>Check back as sellers add approved products.</p>
            </div>
        @endif
    </section>

    @if($brands->isNotEmpty())
        <section class="brand-strip-section">
            <div class="container">
                <div class="brand-strip-heading">
                    <span class="eyebrow">BRANDS TO EXPLORE</span>
                    <h2>Discover by brand</h2>
                </div>
                <div class="brand-strip">
                    @foreach($brands as $brand)
                        <a class="brand-pill" href="{{ route('storefront.brand',$brand->slug) }}">
                            @if($brand->image_path)<img loading="lazy" class="size-8 object-contain" alt="" src="{{ Storage::disk('public')->url($brand->image_path) }}">@endif
                            {{ $brand->name }}
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
    @foreach($categoryCollections as $collection)
        @if($collection['products']->isNotEmpty())
        <section class="container section-spacing"><div class="section-heading"><div><span class="eyebrow">EXPLORE THE COLLECTION</span><h2>{{ $collection['category']->name }}</h2></div><a class="text-link" href="{{ route('storefront.catalog',['category_id'=>$collection['category']->id]) }}">View all →</a></div><div class="product-grid">@foreach($collection['products'] as $product) @include('storefront.components.product-card',['product'=>$product]) @endforeach</div></section>
        @endif
    @endforeach
    <section class="container section-spacing"><div class="discovery-banner"><div><span class="eyebrow">FIND YOUR NEXT FAVOURITE</span><h2>More to discover, every day.</h2><p>Explore the marketplace by category, brand or price.</p></div><a class="button button-primary" href="{{ route('storefront.catalog') }}">Explore all products</a></div></section>
@endsection
