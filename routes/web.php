<?php

use App\Http\Controllers\Api\V1\Seller\PortalController;
use App\Http\Controllers\GuestTrackingController;
use App\Http\Controllers\Storefront\DiscoveryController;
use App\Http\Controllers\Storefront\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('storefront.home');
Route::get('/sitemap.xml', [DiscoveryController::class, 'sitemap'])->name('storefront.sitemap');
Route::get('/categories/{category:slug}', [DiscoveryController::class, 'index'])->name('storefront.category');
Route::get('/products', [DiscoveryController::class, 'index'])->name('storefront.catalog');
Route::get('/products/{slug}', [DiscoveryController::class, 'show'])->name('storefront.product');
Route::get('/account/profile', [DiscoveryController::class, 'account'])->name('storefront.profile');
Route::get('/account/security', [DiscoveryController::class, 'account'])->name('storefront.security');
Route::get('/account/addresses/{address}/edit', [DiscoveryController::class, 'account'])->whereNumber('address')->name('storefront.address.edit');
Route::get('/account/addresses/create', [DiscoveryController::class, 'account'])->name('storefront.address.create');
Route::get('/account/addresses', [DiscoveryController::class, 'account'])->name('storefront.addresses');
Route::view('/account/notifications', 'storefront.account.notifications')->name('storefront.notifications');
Route::view('/account/audit', 'storefront.account.audit')->name('storefront.audit');
Route::view('/account/moderation', 'storefront.account.moderation')->name('storefront.moderation');
Route::get('/store/{seller}/logo/{profile}', [PortalController::class, 'logo'])->whereNumber(['seller', 'profile'])->name('storefront.store.logo');
Route::view('/seller', 'storefront.account.seller')->name('storefront.seller');
Route::view('/seller/finance-review', 'storefront.account.seller')->name('storefront.finance.review');
Route::view('/seller/review', 'storefront.account.seller')->name('storefront.seller.review');
Route::view('/account/orders', 'storefront.account.orders')->name('storefront.orders');
Route::view('/account/cancellations', 'storefront.account.cancellations')->name('storefront.cancellations');
Route::view('/track', 'storefront.account.tracking')->name('tracking.form');
Route::post('/track/send', [GuestTrackingController::class, 'send'])->middleware('throttle:5,1')->name('tracking.send');
Route::post('/track/verify', [GuestTrackingController::class, 'verify'])->middleware('throttle:10,1')->name('tracking.verify');
Route::get('/track/{order}', [GuestTrackingController::class, 'show'])->whereNumber('order')->middleware('signed:relative')->name('tracking.show');
Route::view('/account/orders/{order}', 'storefront.account.orders')->whereNumber('order')->name('storefront.order');
Route::get('/account/{page}', [DiscoveryController::class, 'auth'])->whereIn('page', ['login', 'register', 'forgot-password', 'reset-password', 'verify-email', 'verify-otp'])->name('storefront.auth');
Route::get('/account', [DiscoveryController::class, 'account'])->name('storefront.account');
Route::view('/lists', 'storefront.shopping.lists')->name('storefront.lists');
Route::get('/cart', [DiscoveryController::class, 'cart'])->name('storefront.cart');
Route::get('/wishlist', [DiscoveryController::class, 'wishlist'])->name('storefront.wishlist');

Route::view('/checkout', 'storefront.shopping.checkout-preview')->name('storefront.checkout');
Route::view('/account/checkout-rules', 'storefront.account.checkout-rules')->name('storefront.checkout-rules');
