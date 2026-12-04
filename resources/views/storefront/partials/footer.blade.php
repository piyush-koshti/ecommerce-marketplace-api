<footer class="site-footer">
    <div class="container footer-main">
        <div class="footer-brand-column">
            <a class="brand footer-brand" href="{{ route('storefront.home') }}">
                <span class="brand-mark">m</span>
                <span class="brand-name">{{ config('storefront.brand_name') }}</span>
            </a>
            <p>A thoughtful marketplace experience, bringing customers and approved sellers together.</p>
        </div>
        <div class="footer-column">
            <h3>Explore</h3>
            <a href="{{ route('storefront.home') }}#categories">Categories</a>
            <a href="{{ route('storefront.home') }}#featured">Featured products</a>
            <a href="{{ route('storefront.home') }}#new-arrivals">New arrivals</a>
        </div>
        <div class="footer-column">
            <h3>Customer care</h3>
            <span>Help centre – coming soon</span>
            <span>Shipping information – coming soon</span>
            <span>Returns – coming soon</span>
        </div>
        <div class="footer-column">
            <h3>Stay connected</h3>
            <p>More ways to discover products are on the way.</p>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <span>© {{ date('Y') }} {{ config('storefront.brand_name') }}. All rights reserved.</span>
            <span>Built for a better marketplace experience.</span>
        </div>
    </div>
</footer>
