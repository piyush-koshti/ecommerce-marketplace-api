<header class="site-header">
    <div class="announcement-bar"><div class="container announcement-inner"><span>Discover products from approved marketplace sellers</span><span class="announcement-right">A simpler way to shop</span></div></div>
    <div class="container header-main">
        <a class="brand" href="{{ route('storefront.home') }}"><span class="brand-mark">m</span><span class="brand-name">{{ config('storefront.brand_name') }}</span></a>
        <form class="search-form" action="{{ route('storefront.catalog') }}" method="GET" role="search" data-search-form>
            <label class="sr-only" for="store-search">Search products</label><span class="search-icon">⌕</span>
            <input id="store-search" name="q" type="search" value="{{ request('q') }}" placeholder="Search products, brands and more..." autocomplete="off" data-search-input>
            <button class="search-submit" type="submit">Search</button><div class="search-suggestions" id="search-suggestions" role="listbox" hidden data-search-suggestions></div>
        </form>
        <div class="header-actions">
            <a class="header-action" href="{{ route('storefront.account') }}"><span class="action-icon">♙</span><span class="action-label">Account</span></a>
            <a class="header-action" href="{{ route('storefront.wishlist') }}"><span class="action-icon">♡</span><span class="action-label">Wishlist</span></a>
            <a class="header-action cart-action" href="{{ route('storefront.cart') }}"><span class="action-icon">▢</span><span class="action-label">Bag <b data-cart-count>0</b></span></a>
            <button class="mobile-menu-toggle" type="button" aria-label="Open navigation" aria-expanded="false" data-mobile-menu-toggle><span></span><span></span><span></span></button>
        </div>
    </div>
    <nav class="category-nav" aria-label="Main navigation" data-mobile-nav><div class="container category-nav-inner">
        <a class="nav-link nav-link-strong" href="{{ route('storefront.home') }}">Home</a>
        <a class="nav-link" href="{{ route('storefront.catalog') }}">All products</a>
        <a class="nav-link" href="{{ route('storefront.home') }}#categories">Categories</a>
        <a class="nav-link" href="{{ route('storefront.catalog',['sort'=>'latest']) }}">New arrivals</a>
    </div></nav>
</header>
