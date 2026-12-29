<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @php $identity=app(\App\Services\StorefrontContent::class)->settings(); @endphp
    @if(!empty($identity['favicon']))
        <link rel="icon" href="{{ Storage::disk('public')->url($identity['favicon']) }}">
    @endif
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', 'Discover products from approved marketplace sellers.')">
    <title>@yield('title', config('storefront.brand_name').' | Discover something good')</title>
    @if(request()->routeIs('storefront.home','storefront.product','storefront.catalog','storefront.category','storefront.brand','storefront.page','storefront.faq'))
        @php
            $canonical=\App\Services\StorefrontSeo::url($__env->yieldContent('canonical',request()->url()));
            $home=\App\Services\StorefrontSeo::url('/');
            $siteName=$identity['brand_name'] ?? config('storefront.brand_name');
            $crumbs=[['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>$home]];
            if(request()->routeIs('storefront.product')){
                $crumbs[]=['@type'=>'ListItem','position'=>2,'name'=>'Products','item'=>\App\Services\StorefrontSeo::url(route('storefront.catalog'))];
            }
            $crumbs[]=['@type'=>'ListItem','position'=>count($crumbs)+1,'name'=>html_entity_decode($__env->yieldContent('title',$siteName)),'item'=>$canonical];
            $graph=request()->routeIs('storefront.home')
                ? ['@context'=>'https://schema.org','@type'=>'Organization','name'=>$siteName,'url'=>$home]
                : ['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$crumbs];
        @endphp
        @if(!\App\Services\StorefrontSeo::indexable() || request()->except(['page']) || request()->integer('page')===1)
            <meta name="robots" content="noindex,follow">
        @endif
        <link rel="canonical" href="{{ $canonical }}">
        <meta property="og:site_name" content="{{ $siteName }}">
        <meta name="twitter:card" content="{{ request()->routeIs('storefront.product') ? 'summary_large_image':'summary' }}">
        <script type="application/ld+json">{!! \Illuminate\Support\Js::encode($graph) !!}</script>
        <meta property="og:url" content="{{ $canonical }}">
        <meta property="og:title" content="@yield('title', config('storefront.brand_name'))">
        <meta property="og:type" content="{{ request()->routeIs('storefront.product') ? 'product' : 'website' }}">
        <meta property="og:description" content="@yield('meta_description','Discover products from approved marketplace sellers.')">
        @stack('metadata')
    @else
        <meta name="robots" content="noindex,nofollow">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="storefront-body">
    <a class="skip-link" href="#main-content">Skip to content</a>
    @include('storefront.partials.header')
    @if(!empty($identity['maintenance_message']))
        <p role="status" class="container">{{ $identity['maintenance_message'] }}</p>
    @endif
    <main id="main-content" tabindex="-1">
        @yield('content')
    </main>
    @include('storefront.partials.footer')
    <div class="toast-region" id="toast-region" aria-live="polite" aria-atomic="true"></div>
    @include('storefront.partials.modal')
</body>
</html>
