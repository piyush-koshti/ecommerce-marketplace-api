<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @php($identity=app(\App\Services\StorefrontContent::class)->settings())
    @if(!empty($identity['favicon']))
        <link rel="icon" href="{{ Storage::disk('public')->url($identity['favicon']) }}">
    @endif
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', 'Discover products from approved marketplace sellers.')">
    <title>@yield('title', config('storefront.brand_name').' | Discover something good')</title>
    @if(request()->routeIs('storefront.home','storefront.product','storefront.catalog','storefront.category','storefront.brand','storefront.page','storefront.faq'))
        <link rel="canonical" href="@yield('canonical', request()->url())">
        <meta property="og:url" content="@yield('canonical', request()->url())">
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
