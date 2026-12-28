<header class="site-header">
    <div class="container header-main">
        <a class="brand" href="{{ route('storefront.home') }}">
            @if(!empty($identity['logo']))
                <img width="40" height="40" src="{{ Storage::disk('public')->url($identity['logo']) }}" alt="">
            @else
                <span class="brand-mark">m</span>
            @endif
            <span class="brand-name">{{ $identity['brand_name'] ?? config('storefront.brand_name') }}</span>
        </a>
        <form class="search-form" action="{{ route('storefront.catalog') }}" method="GET" role="search" data-search-form>
            <label class="sr-only" for="store-search">Search products</label><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
            <input id="store-search" name="q" type="search" value="{{ request('q') }}" placeholder="Search products, brands and more..." autocomplete="off" data-search-input>
            <button class="search-submit" type="submit">Search</button><div class="search-suggestions" id="search-suggestions" role="listbox" hidden data-search-suggestions></div>
        </form>
        <div class="header-actions">
            <div class="header-popover" data-header-panel="account">
                <button type="button" aria-label="Account" class="header-action action-icon" data-panel-toggle aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg><span>Account ▾</span></button>
                <div class="header-panel" data-panel hidden><div data-account-menu><strong>Welcome to our marketplace</strong><a class="button button-primary" href="/account/login">Sign in</a><a class="button button-secondary" href="/account/register">Create account</a><a href="/wishlist">Wishlist</a></div></div>
            </div>
            <a aria-label="Wishlist" class="header-action action-icon" href="{{ route('storefront.wishlist') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0l-1 1-1-1a5.5 5.5 0 0 0-7.8 7.8l8.8 8.8 8.8-8.8a5.5 5.5 0 0 0 0-7.8Z"/></svg><span>Wishlist</span></a>
            <div class="header-popover" data-header-panel="cart">
                <a aria-label="Shopping cart" class="header-action action-icon" href="{{ route('storefront.cart') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 3h2l3 12h11l3-9H6"/><circle cx="9" cy="20" r="1.5"/><circle cx="19" cy="20" r="1.5"/></svg><span>Cart <b data-cart-count>0</b></span></a><button class="cart-expand" type="button" data-panel-toggle aria-label="Toggle mini cart" aria-expanded="false">▾</button>
                <section class="header-panel mini-cart" data-panel hidden aria-label="Mini cart"><h2>Shopping cart</h2><div data-mini-items>Loading cart…</div><div class="mini-total"><strong>Subtotal</strong><strong data-mini-total>₹0.00</strong></div><p class="fine-print">Shipping and tax calculated at checkout.</p><div class="mini-buttons"><a class="button button-secondary" href="/cart">View cart</a><a class="button button-primary" href="/checkout">Checkout</a></div></section>
            </div>
            <button class="mobile-menu-toggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="shopping-nav" data-mobile-menu-toggle><span></span><span></span><span></span></button>
        </div>
    </div>
    <nav class="category-nav" aria-label="Main navigation" id="shopping-nav" data-mobile-nav><div class="container category-nav-inner">
        @if($departments->isNotEmpty())
            <details class="departments">
                <summary class="nav-link">Shop by category</summary>
                <div class="department-links">
                    @foreach($departments as $department)
                        <div>
                            <a href="{{ route('storefront.category',$department->slug) }}">{{ $department->name }}</a>
                            @foreach($department->children as $child)
                                <a href="{{ route('storefront.category',$child->slug) }}">{{ $child->name }}</a>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </details>
        @endif
        <a class="nav-link nav-link-strong"  href="{{ route('storefront.home') }}">Home</a>
        <a class="nav-link" href="{{ route('storefront.catalog') }}">All products</a>
        <a class="nav-link" href="{{ route('storefront.home') }}#categories">Categories</a>
        <a class="nav-link" href="{{ route('storefront.catalog',['sort'=>'latest']) }}">New arrivals</a>
        <a class="nav-link" href="{{ route('storefront.lists') }}">Compare</a>
    </div></nav>
</header>
