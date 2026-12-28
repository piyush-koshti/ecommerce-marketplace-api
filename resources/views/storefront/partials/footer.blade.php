<footer class="site-footer">
    <div class="container footer-main">
        <div class="footer-brand-column">
            <a class="brand footer-brand" href="{{ route('storefront.home') }}">
                <span class="brand-mark">m</span>
                <span class="brand-name">{{ $identity['brand_name'] ?? config('storefront.brand_name') }}</span>
            </a>
            <p>A thoughtful marketplace experience, bringing customers and approved sellers together.</p>
        </div>
        <div class="footer-column">
            <h3>Explore</h3>
            <a href="{{ route('storefront.locations') }}">Store locations</a>
            <a href="{{ route('storefront.home') }}#categories">Categories</a>
            <a href="{{ route('storefront.home') }}#featured">Featured products</a>
            <a href="{{ route('storefront.home') }}#new-arrivals">New arrivals</a>
        </div>
        <div class="footer-column">
            <h3>Customer care</h3>
            <a href="{{ route('storefront.orders') }}">My orders</a>
            <a href="{{ route('tracking.form') }}">Track a guest order</a>
            <a href="{{ route('storefront.support') }}">Support tickets</a>
            @if($hasFaq)<a href="{{ route('storefront.faq') }}">Frequently asked questions</a>@endif
            @foreach($pages as $page)
                <a href="{{ route('storefront.page',$page->slug) }}">{{ $page->title }}</a>
            @endforeach
        </div>
        @if(!empty($identity['contact_email']) || !empty($identity['contact_phone']))
        <div class="footer-column">
            <h3>Stay connected</h3>
            @if(!empty($identity['contact_email']))<a href="mailto:{{ $identity['contact_email'] }}">{{ $identity['contact_email'] }}</a>@endif
            @if(!empty($identity['contact_phone']))<p>{{ $identity['contact_phone'] }}</p>@endif
        </div>
        @endif
    </div>
    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <span>© {{ date('Y') }} {{ config('storefront.brand_name') }}. All rights reserved.</span>
            <span>Built for a better marketplace experience.</span>
        </div>
    </div>
</footer>
