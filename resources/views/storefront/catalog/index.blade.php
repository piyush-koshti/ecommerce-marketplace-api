@extends('layouts.storefront')
@php($listing=$category ?? $listingBrand)
@section('title',$listing?->meta_title ?? (($listing?->name ?? 'Shop products').' | '.config('storefront.brand_name')).($products->currentPage()>1 ? ' | Page '.$products->currentPage() : ''))
@section('meta_description',$listing?->meta_description ?? ('Explore '.($listing?->name ?? 'available products').' from approved sellers.'))
@section('canonical',($listingBrand ? route('storefront.brand',$listingBrand->slug) : ($category ? route('storefront.category',$category->slug) : route('storefront.catalog'))).($products->currentPage()>1 ? '?page='.$products->currentPage() : ''))
@push('metadata')
    @if(\App\Services\StorefrontSeo::indexable() && !request()->except(['page']) && $products->isEmpty())<meta name="robots" content="noindex,follow">@endif
@endpush
@section('content')
<section class="page-shell container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('storefront.home') }}">Home</a> / <a href="{{ route('storefront.catalog') }}">Products</a>
        @if($listing) / {{ $listing->name }} @endif
    </nav>
    <div class="page-heading">
        <div>
            <h1>{{ !empty($filters['q']) ? 'Results for '.$filters['q'] : ($listing?->name ?? 'Discover products') }}</h1>
            <span class="muted">{{ $products->total() }} {{ Str::plural('product',$products->total()) }}</span>
        </div>
        <a class="text-button" href="{{ route('storefront.lists') }}">Compare and view recent products</a>
    </div>
    <div class="catalog-layout">
        <aside class="filter-panel">
            <details class="catalog-filters" open>
                <summary>Filters and sorting</summary>
            <form method="GET" action="{{ route('storefront.catalog') }}" class="filter-form">
                <input type="hidden" name="view" value="{{ $viewMode }}">
                <label>Search<input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Product name"></label>
                <label>Category<select name="category_id"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '')==$category->id)>{{ $category->name }}</option>@endforeach</select></label>
                <label>Brand<select name="brand_id"><option value="">All brands</option>@foreach($brands as $brand)<option value="{{ $brand->id }}" @selected(($filters['brand_id'] ?? '')==$brand->id)>{{ $brand->name }}</option>@endforeach</select></label>
                <div class="filter-two"><label>Min price<input type="number" min="0" step="0.01" name="min_price" value="{{ $filters['min_price'] ?? '' }}" placeholder="₹ Min"></label><label>Max price<input type="number" min="0" step="0.01" name="max_price" value="{{ $filters['max_price'] ?? '' }}" placeholder="₹ Max"></label></div>
                <label>Sort by<select name="sort"><option value="latest" @selected(($filters['sort']??'latest')==='latest')>Latest</option><option value="price_asc" @selected(($filters['sort']??'')==='price_asc')>Price: Low to high</option><option value="price_desc" @selected(($filters['sort']??'')==='price_desc')>Price: High to low</option><option value="name_asc" @selected(($filters['sort']??'')==='name_asc')>Name: A to Z</option><option value="name_desc" @selected(($filters['sort']??'')==='name_desc')>Name: Z to A</option></select></label>
                <button class="button button-primary" type="submit">Apply filters</button><a class="button button-secondary" href="{{ route('storefront.catalog') }}">Clear all</a>
            </form>
            </details>
        </aside>
        <div class="catalog-results">
            <div class="catalog-toolbar"><span>{{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }} of {{ $products->total() }}</span><div class="view-switch"><a href="{{ request()->fullUrlWithQuery(['view'=>'grid']) }}" class="{{ $viewMode==='grid'?'active':'' }}">Grid</a><a href="{{ request()->fullUrlWithQuery(['view'=>'list']) }}" class="{{ $viewMode==='list'?'active':'' }}">List</a></div></div>
            @if($products->count())
                <div class="product-grid {{ $viewMode==='list'?'product-list':'' }}">@foreach($products as $product)@include('storefront.components.product-card',['product'=>$product])@endforeach</div>
                <div class="pagination-wrap">{{ $products->links() }}</div>
            @else
                <div class="empty-state"><span class="empty-icon">⌕</span><h2>No products found</h2><p>Try changing your search or filters.</p><a class="button button-primary" href="{{ route('storefront.catalog') }}">Browse all products</a></div>
            @endif
        </div>
    </div>
</section>
@endsection
