
<?php

use App\Http\Controllers\Storefront\DiscoveryController;
use App\Http\Controllers\Storefront\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('storefront.home');

Route::get('/products', [DiscoveryController::class, 'index'])
    ->name('storefront.catalog');

Route::get('/products/{slug}', [DiscoveryController::class, 'show'])
    ->name('storefront.product');

Route::get('/account/{page}', [DiscoveryController::class, 'auth'])
    ->name('storefront.auth');

Route::get('/account', [DiscoveryController::class, 'account'])
    ->name('storefront.account');

Route::get('/cart', [DiscoveryController::class, 'cart'])
    ->name('storefront.cart');

Route::get('/wishlist', [DiscoveryController::class, 'wishlist'])
    ->name('storefront.wishlist');
