<?php

use App\Http\Controllers\Storefront\DiscoveryController;
use App\Http\Controllers\Storefront\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('storefront.home');
Route::get('/products', [DiscoveryController::class, 'index'])->name('storefront.catalog');
Route::get('/products/{slug}', [DiscoveryController::class, 'show'])->name('storefront.product');
Route::get('/account/profile', [DiscoveryController::class, 'account'])->name('storefront.profile');
Route::get('/account/security', [DiscoveryController::class, 'account'])->name('storefront.security');
Route::get('/account/addresses/{address}/edit', [DiscoveryController::class, 'account'])->whereNumber('address')->name('storefront.address.edit');
Route::get('/account/addresses/create', [DiscoveryController::class, 'account'])->name('storefront.address.create');
Route::get('/account/addresses', [DiscoveryController::class, 'account'])->name('storefront.addresses');
Route::view('/account/orders', 'storefront.account.orders')->name('storefront.orders');
Route::view('/account/orders/{order}', 'storefront.account.orders')->whereNumber('order')->name('storefront.order');
Route::get('/account/{page}', [DiscoveryController::class, 'auth'])->name('storefront.auth');
Route::get('/account', [DiscoveryController::class, 'account'])->name('storefront.account');
Route::get('/cart', [DiscoveryController::class, 'cart'])->name('storefront.cart');
Route::get('/wishlist', [DiscoveryController::class, 'wishlist'])->name('storefront.wishlist');

Route::view('/checkout', 'storefront.shopping.checkout-preview')->name('storefront.checkout');
Route::view('/account/checkout-rules', 'storefront.account.checkout-rules')->name('storefront.checkout-rules');
