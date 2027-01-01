@props(['title'])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex,nofollow">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Marketplace</title>
    @vite(['resources/css/app.css','resources/js/admin.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 lg:flex">
<a href="#main" class="skip-link">Skip to content</a>
<aside class="bg-brand p-6 text-white lg:w-64 lg:shrink-0">
    <div class="text-xl font-semibold">Marketplace <span class="text-teal-300">Admin</span></div>
    @unless(request()->routeIs('admin.login'))
        <button type="button" id="toggle-navigation" class="lg:hidden mt-3 rounded border px-3 py-2" aria-expanded="true" aria-controls="administration">Menu</button>
        <nav id="administration" class="mt-6 space-y-3 [&_a]:block [&_a]:rounded [&_a]:p-2 [&_a:hover]:underline [&_summary]:cursor-pointer [&_summary]:py-2" aria-label="Administration">
            <a href="{{ route('admin.home') }}">Overview</a>
            @if(auth()->user()->hasAdminPermission('categories.update') && (auth()->user()->hasRole('super_admin') || auth()->user()->hasRole('operations_admin')))
                <a href="{{ route('admin.content') }}">Storefront content</a>
            @endif
            @if(auth()->user()->hasRole('super_admin') && auth()->user()->hasAdminPermission('roles.manage'))
                @if(auth()->user()->hasAdminPermission('customers.view') && auth()->user()->hasAdminPermission('reports.view'))
                    <a href="{{ route('admin.marketing') }}">Marketing</a>
                @endif
                <a href="{{ route('admin.notices') }}">Notifications</a>
                <a href="{{ route('admin.templates') }}">Email Templates</a>
                <a href="{{ route('admin.settings') }}">Settings</a>
                <a href="{{ route('admin.health') }}">System health</a>
            @endif
            @if(auth()->user()->hasAdminPermission('support.view') && (auth()->user()->hasRole('support_agent') || auth()->user()->hasRole('super_admin')))
                <a href="{{ route('admin.support') }}">Support</a>
            @endif
            @if(auth()->user()->hasAdminPermission('inventory.view') && (auth()->user()->hasRole('warehouse_fulfilment') || auth()->user()->hasRole('super_admin')))
                <a href="{{ route('admin.inventory') }}">Inventory</a>
            @endif
            @if(auth()->user()->hasAdminPermission('finance.reconcile') && (auth()->user()->hasRole('finance_admin') || auth()->user()->hasRole('super_admin')))
                <a href="{{ route('admin.checkout','tax') }}">GST rules</a>
            @endif
            @if(auth()->user()->hasAdminPermission('orders.manage') && (auth()->user()->hasRole('operations_admin') || auth()->user()->hasRole('super_admin')))
                @if(auth()->user()->hasAdminPermission('orders.view'))
                <a href="{{ route('admin.statuses.index') }}">Order Statuses</a>
                @endif
                <a href="{{ route('admin.checkout','shipping') }}">Shipping rules</a>
                <a href="{{ route('admin.checkout','coupon') }}">Coupons</a>
            @endif
            @if(auth()->user()->hasAdminPermission('reports.view') && auth()->user()->hasAdminPermission('orders.view'))
                <a href="{{ route('admin.reports') }}">Sales reports</a>
            @endif
            @if(auth()->user()->hasAdminPermission('finance.view'))
                <a href="{{ route('admin.finance','ledger') }}">Finance</a>
            @endif
            @foreach(['categories','brands','attributes'] as $taxonomy)
                @if(auth()->user()->hasAdminPermission($taxonomy.'.view'))
                    <a href="{{ route('admin.taxonomy',$taxonomy) }}">{{ ucfirst($taxonomy) }}</a>
                @endif
            @endforeach
            @foreach(['sellers', 'products', 'orders'] as $section)
                @if(auth()->user()->hasAdminPermission($section.'.view') && ($section === 'orders' || auth()->user()->hasRole('super_admin') || auth()->user()->hasRole('operations_admin')))
                    <a href="{{ route('admin.'.$section) }}">{{ ucfirst($section) }}</a>
                @endif
            @endforeach
            @if(auth()->user()->hasAdminPermission('customers.view'))
                <a href="{{ route('admin.customers') }}">Customers</a>
            @endif
            @if(auth()->user()->hasAdminPermission('audit_logs.view'))
                <a href="{{ route('admin.activity') }}">Activity</a>
            @endif
            @if(auth()->user()->hasRole('super_admin') && auth()->user()->hasAdminPermission('roles.view') && auth()->user()->hasAdminPermission('permissions.view'))
                <a href="{{ route('admin.staff') }}">Staff access</a>
            @endif
            @if(auth()->user()->hasAdminPermission('products.approve') && (auth()->user()->hasRole('super_admin') || auth()->user()->hasRole('operations_admin')))
                <a href="{{ route('admin.ratings') }}">Product Reviews</a>
            @endif
        </nav>
        <button type="button" id="sidebar-size" aria-controls="administration" aria-expanded="true" class="hidden lg:flex">
            <x-admin-icon name="back" /> <span>Collapse sidebar</span>
        </button>
        <dialog id="navigation-drawer" aria-label="Administration menu" class="bg-brand p-5 text-white">
            <button type="button" data-close aria-label="Close menu" class="float-right p-2">&times;</button>
        </dialog>
    @endunless
</aside>
<main id="main" class="mx-auto min-w-0 max-w-6xl flex-1 p-5 md:p-10 [&_input]:block [&_input]:w-full [&_input]:rounded-lg [&_input]:border [&_input]:border-slate-400 [&_input]:bg-white [&_input]:p-3 [&_button]:cursor-pointer [&_button]:rounded-lg [&_button]:bg-teal-800 [&_button]:px-5 [&_button]:py-3 [&_button]:text-white">
    <header class="mb-8">
        @unless(request()->routeIs('admin.login'))
            <div class="flex flex-wrap justify-between gap-3">
                <nav aria-label="Breadcrumb" class="text-sm text-slate-600">
                    @isset($breadcrumb)
                        {{ $breadcrumb }}
                    @else
                        <a class="underline" href="{{ route('admin.home') }}">Administration</a> / {{ $title }}
                    @endisset
                </nav>
                <details id="account-menu" class="relative z-40 ml-auto self-start">
                    <summary class="flex cursor-pointer list-none items-center gap-2 rounded-lg bg-white px-4 py-3 font-semibold hover:bg-teal-50" aria-expanded="false" aria-controls="account-panel">
                        <x-admin-icon name="user" /> Account <x-admin-icon name="down" />
                    </summary>
                    <div id="account-panel" class="absolute right-0 top-full mt-2 w-64 max-w-[calc(100vw-3rem)] rounded-xl border border-slate-200 bg-white p-3 shadow-xl [overflow-wrap:anywhere]">
                        <strong class="block px-2">{{ auth()->user()->name }}</strong>
                        <p class="mb-2 border-b border-slate-200 px-2 pb-3 text-sm text-slate-600">{{ auth()->user()->roles()->where('group_key','admin')->pluck('display_name')->implode(', ') }}</p>
                        <a class="flex items-center gap-2 rounded-lg p-2 hover:bg-teal-50" href="{{ route('admin.profile') }}"><x-admin-icon name="user" /> My profile</a>
                        <form method="post" action="{{ route('admin.logout') }}">
                            @csrf
                            <button class="flex w-full items-center gap-2 bg-white! p-2! text-red-800! hover:bg-red-50!"><x-admin-icon name="logout" /> Sign out</button>
                        </form>
                    </div>
                </details>
            </div>
        @endunless
    </header>
    <div @class(['mb-5 flex flex-wrap items-center justify-between gap-2','sticky top-0 z-20 border-b border-slate-200 bg-slate-100 py-1'=>isset($actions)])>
        <h1 class="min-w-0 text-2xl font-semibold [overflow-wrap:anywhere] md:text-3xl">{{ $title }}</h1>
        {{ $actions ?? '' }}
    </div>
    @if(session('status'))<p role="status" class="mb-4 text-teal-800">{{ session('status') }}</p>@endif
    @foreach($errors->getMessages() as $field => $messages)
        <p role="alert" id="form-error-{{ $loop->index }}" data-error-field="{{ $field }}" class="mb-4 text-sm text-red-800">{{ implode(' ', $messages) }}</p>
    @endforeach
    @if(request()->routeIs('admin.*.create','admin.*.edit'))
        <p class="mb-4 text-sm text-slate-600">Fields marked * are required.</p>
    @endif
    @foreach(['edit','view','delete','review','approve','reject','history','reset','save','print','more','plus','filter','upload','download'] as $icon)
        <template id="action-{{ $icon }}"><x-admin-icon :name="$icon" /></template>
    @endforeach
    {{ $slot }}
    <dialog class="m-auto max-w-sm rounded-xl bg-white p-6 shadow-xl backdrop:bg-slate-900/60" aria-labelledby="confirmation-title" aria-describedby="confirmation-summary" id="confirmation">
        <button type="button" class="float-right" data-close title="Close" aria-label="Close">&times;</button>
        <h2 id="confirmation-title" class="text-lg font-semibold">Confirm this change</h2>
        <p class="my-4" id="confirmation-summary" data-summary></p>
        <form method="dialog" class="flex flex-wrap gap-3">
            <button value="cancel" autofocus>Cancel</button>
            <button value="confirm">Confirm</button>
        </form>
    </dialog>
</main>
</body>
</html>
