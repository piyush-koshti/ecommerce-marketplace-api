<?php

use App\Http\Controllers\Api\V1\Admin\AttributeController;
use App\Http\Controllers\Api\V1\Admin\AuditController;
use App\Http\Controllers\Api\V1\Admin\BrandController;
use App\Http\Controllers\Api\V1\Admin\CategoryController;
use App\Http\Controllers\Api\V1\Admin\ProductModerationController;
use App\Http\Controllers\Api\V1\Admin\SellerReviewController;
use App\Http\Controllers\Api\V1\Auth\EmailOtpController;
use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\ForgotPasswordController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutAllController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Auth\ResetPasswordController;
use App\Http\Controllers\Api\V1\CampaignEventController;
use App\Http\Controllers\Api\V1\Catalog\CatalogController;
use App\Http\Controllers\Api\V1\Checkout\CheckoutConfigurationController;
use App\Http\Controllers\Api\V1\Checkout\CheckoutController;
use App\Http\Controllers\Api\V1\Customer\AccountSecurityController;
use App\Http\Controllers\Api\V1\Customer\AddressController;
use App\Http\Controllers\Api\V1\Customer\CustomerProfileController;
use App\Http\Controllers\Api\V1\Customer\NotificationController;
use App\Http\Controllers\Api\V1\Orders\InvoiceController;
use App\Http\Controllers\Api\V1\Orders\OrderController;
use App\Http\Controllers\Api\V1\Orders\ReturnController;
use App\Http\Controllers\Api\V1\Payments\PaymentIntentController;
use App\Http\Controllers\Api\V1\Payments\PaymentWebhookController;
use App\Http\Controllers\Api\V1\Payments\RazorpayWebhookController;
use App\Http\Controllers\Api\V1\Seller\BulkController;
use App\Http\Controllers\Api\V1\Seller\DataOperationController;
use App\Http\Controllers\Api\V1\Seller\FinanceController;
use App\Http\Controllers\Api\V1\Seller\InventoryController;
use App\Http\Controllers\Api\V1\Seller\PortalController;
use App\Http\Controllers\Api\V1\Seller\ProductMediaController;
use App\Http\Controllers\Api\V1\Seller\ReportController;
use App\Http\Controllers\Api\V1\Seller\SellerAccountController;
use App\Http\Controllers\Api\V1\Seller\SellerOfferController;
use App\Http\Controllers\Api\V1\Seller\SellerProductController;
use App\Http\Controllers\Api\V1\Shopping\CartController;
use App\Http\Controllers\Api\V1\Shopping\ReviewController;
use App\Http\Controllers\Api\V1\Shopping\WishlistController;
use App\Http\Controllers\Api\V1\VoucherController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\OptionalCustomerAuthentication;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->name('api.v1.')
    ->middleware('throttle:api')
    ->group(function (): void {
        Route::get('/health', function (): JsonResponse {
            try {
                DB::selectOne('SELECT 1');
                Cache::get('marketplace:readiness');
            } catch (Throwable $error) {
                report($error);

                return ApiResponse::error('SERVICE_UNAVAILABLE', 'Service temporarily unavailable.', 503);
            }

            return ApiResponse::success([
                'release' => config('marketplace.release'),
                'status' => 'ok',
                'application' => config('app.name'),
            ]);
        })->name('health');

        Route::prefix('auth')->name('auth.')->group(function (): void {
            Route::get('/fields/{context}', [CustomerProfileController::class, 'fields'])->where('context', 'registration')->middleware('throttle:60,1')->name('registration.fields');
            Route::post('/register', RegisterController::class)
                ->middleware('throttle:5,1')->name('register');
            Route::post('/login', LoginController::class)
                ->middleware('throttle:5,1')->name('login');
            Route::post('/email/verification-notification', [
                EmailVerificationController::class, 'send',
            ])->middleware(['auth:sanctum', EnsureActiveAccount::class, 'throttle:3,1'])
                ->name('email.verification-notification');
            Route::get('/email/verify/{id}/{hash}', [
                EmailVerificationController::class, 'verify',
            ])->middleware(['signed', 'throttle:10,1'])->name('email.verify');
            Route::post('/otp/send', [EmailOtpController::class, 'send'])
                ->middleware('throttle:5,1')->name('otp.send');
            Route::post('/otp/verify', [EmailOtpController::class, 'verify'])
                ->middleware('throttle:10,1')->name('otp.verify');
            Route::post('/forgot-password', ForgotPasswordController::class)
                ->middleware('throttle:5,1')->name('forgot-password');
            Route::post('/reset-password', ResetPasswordController::class)
                ->middleware('throttle:5,1')->name('reset-password');
        });

        Route::post('campaign-simulation/events', CampaignEventController::class)->middleware('throttle:30,1,campaign-events')->name('campaigns.events');

        // Guest and signed-in cart endpoints. Guest identity is a random token stored only as a hash.
        Route::prefix('cart')->name('cart.')->middleware(OptionalCustomerAuthentication::class)->group(function (): void {
            Route::get('/', [CartController::class, 'show'])->name('show');
            Route::get('/lists', [CartController::class, 'lists'])->name('lists');
            Route::post('/lists/{product}', [CartController::class, 'track'])->middleware('throttle:90,1,shopping')->name('track');
            Route::delete('/lists/{kind}/{entry?}', [CartController::class, 'forget'])->whereNumber('entry')->name('forget');
            Route::post('/items/{item}/save', [CartController::class, 'saveItem'])->name('save');
            Route::post('/saved/{entry}/restore', [CartController::class, 'restoreItem'])->whereNumber('entry')->name('restore');
            Route::post('/items', [CartController::class, 'add'])->name('items.add');
            Route::patch('/items/{item}', [CartController::class, 'update'])->name('items.update');
            Route::delete('/items/{item}', [CartController::class, 'remove'])->name('items.remove');
        });

        Route::prefix('checkout')->name('checkout.')->middleware(OptionalCustomerAuthentication::class)->group(function (): void {
            Route::post('/quote', [CheckoutController::class, 'quote'])->name('quote');
            Route::get('/{checkout}', [CheckoutController::class, 'show'])->name('show');
            Route::post('/{checkout}/payment/reconcile', [CheckoutController::class, 'reconcile'])->middleware('throttle:12,1')->name('payment.reconcile');
            Route::post('/{checkout}/payment/verify', [CheckoutController::class, 'verify'])->middleware('throttle:12,1')->name('payment.verify');
            Route::post('/{checkout}/place', [CheckoutController::class, 'place'])->middleware('throttle:12,1')->name('place');
        });

        // Provider webhook uses HMAC verification; provider-specific adapters/secrets must be configured.
        Route::post('/webhooks/payments/razorpay', RazorpayWebhookController::class)
            ->middleware('throttle:120,1')->name('webhooks.razorpay');
        Route::post('/webhooks/payments/{provider}', [PaymentWebhookController::class, 'handle'])
            ->where('provider', '[a-zA-Z0-9_-]+')->middleware('throttle:30,1')
            ->name('webhooks.payments');

        // Public catalogue discovery.
        Route::prefix('catalog')->name('catalog.')->group(function (): void {
            Route::get('/categories', [CatalogController::class, 'categories'])->name('categories');
            Route::get('/brands', [CatalogController::class, 'brands'])->name('brands');
            Route::get('/products', [CatalogController::class, 'products'])->name('products');
            Route::get('/products/{slug}', [CatalogController::class, 'show'])->name('products.show');
            Route::get('/categories/{category}/attributes', [
                CatalogController::class, 'categoryAttributes',
            ])->name('category-attributes');
        });

        Route::middleware(['auth:sanctum', EnsureActiveAccount::class])->group(function (): void {
            Route::prefix('support')->name('support.')->controller(SupportTicketController::class)->group(function (): void {
                Route::get('/', 'mine')->name('index');
                Route::post('/', 'create')->middleware('throttle:10,1,ticket-create')->name('create');
                Route::get('/{ticket}', 'conversation')->whereNumber('ticket')->name('conversation');
                Route::post('/{ticket}', 'reply')->whereNumber('ticket')->middleware('throttle:20,1,ticket-reply')->name('reply');
            });
            Route::post('/auth/logout', function (Request $request) {
                $request->user()->currentAccessToken()->delete();

                return ApiResponse::success(['message' => 'Logged out successfully.']);
            })->name('auth.logout');

            Route::post('/auth/logout-all', LogoutAllController::class)
                ->name('auth.logout-all');

            Route::get('/user', function (Request $request) {
                $user = $request->user();
                $roles = $user->roles()->pluck('roles.name');

                return ApiResponse::success($user->toArray() + ['workspaces' => [
                    'operations' => $roles->intersect(['super_admin', 'operations_admin'])->isNotEmpty(),
                    'finance' => $roles->intersect(['super_admin', 'finance_admin'])->isNotEmpty(),
                    'audit' => $roles->contains('super_admin'),
                ]]);
            })->name('user');

            // Phase 10: in-app order and inventory notifications.
            Route::patch('/notifications/unsubscribe', [NotificationController::class, 'unsubscribe'])->name('notifications.unsubscribe');
            Route::put('/notifications/preferences', [NotificationController::class, 'preferences'])->name('notifications.preferences');
            Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
            Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
            Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

            // Phase 6: Customer wishlist and safe guest-cart merge.
            Route::prefix('wishlist')->name('wishlist.')->group(function (): void {
                Route::get('/', [WishlistController::class, 'show'])->name('show');
                Route::post('/items', [WishlistController::class, 'add'])->name('items.add');
                Route::delete('/items/{item}', [WishlistController::class, 'remove'])->name('items.remove');
            });
            Route::post('/cart/merge-guest', [CartController::class, 'mergeGuest'])->name('cart.merge-guest');

            Route::get('/admin/checkout-rules', [CheckoutConfigurationController::class, 'index'])->name('admin.checkout-rules.index');
            Route::put('/admin/checkout-rules/{type}/{code}', [CheckoutConfigurationController::class, 'save'])->name('admin.checkout-rules.save');
            Route::get('/seller/accounts/{sellerAccount}/checkout-rules', [CheckoutConfigurationController::class, 'index'])->name('seller.checkout-rules.index');
            Route::put('/seller/accounts/{sellerAccount}/checkout-rules/{type}/{code}', [CheckoutConfigurationController::class, 'sellerSave'])->name('seller.checkout-rules.save');

            // Phase 8: Payment intent is intentionally disabled until provider integration is configured.
            Route::post('/orders/{order}/payment-intent', [PaymentIntentController::class, 'store'])->name('orders.payment-intent');

            // Phase 9: Customer orders and seller fulfilment.
            Route::post('/orders/{order}/documents', [InvoiceController::class, 'download'])->middleware('throttle:20,1,orders.documents')->name('orders.documents');
            Route::get('/products/{product}/review', [ReviewController::class, 'mine'])->name('reviews.mine');
            Route::match(['post', 'put'], '/products/{product}/review', [ReviewController::class, 'save'])->middleware('throttle:15,1,reviews.save')->name('reviews.save');
            Route::get('/admin/audits', AuditController::class)->middleware('role:super_admin')->name('admin.audits');
            Route::get('/admin/reviews', [ReviewController::class, 'pending'])->middleware('role:super_admin,operations_admin')->name('admin.reviews');
            Route::patch('/admin/reviews/{review}', [ReviewController::class, 'moderate'])->whereNumber('review')->middleware('role:super_admin,operations_admin')->name('admin.reviews.moderate');
            Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
            Route::post('/vouchers/{voucher}/simulate', [VoucherController::class, 'allocate'])->whereNumber('voucher')->middleware('throttle:10,1,voucher-simulate')->name('vouchers.simulate');
            Route::post('/vouchers/{voucher}/claim', [VoucherController::class, 'claim'])->whereNumber('voucher')->middleware('throttle:10,1,voucher-claim')->name('vouchers.claim');
            Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
            Route::post('/order-items/{item}/replacements', [OrderController::class, 'requestReplacement'])->whereNumber('item')->middleware('throttle:10,1,replacements')->name('replacements.request');
            Route::post('/seller/accounts/{sellerAccount}/replacements/{replacement}', [OrderController::class, 'shipReplacement'])->whereNumber(['sellerAccount', 'replacement'])->middleware('throttle:10,1,replacement-ship')->name('replacements.ship');
            Route::post('/order-items/{item}/returns', [ReturnController::class, 'store'])->middleware('throttle:10,1,returns.store')->name('returns.store');
            Route::post('/admin/seller-orders/{sellerOrder}/collection', [ReturnController::class, 'collectCod'])->middleware('role:super_admin,operations_admin')->name('admin.orders.collection');
            Route::post('/adjustments/{adjustment}/test-refund', [ReturnController::class, 'submitTestRefund'])->whereNumber('adjustment')->middleware(['role:super_admin,operations_admin', 'throttle:5,1,testrefund'])->name('adjustments.submit-test-refund');
            Route::get('/adjustments', [ReturnController::class, 'index'])->name('adjustments.index');
            Route::get('/adjustments/{adjustment}/evidence', [ReturnController::class, 'evidence'])->whereNumber('adjustment')->name('adjustments.evidence');
            Route::patch('/adjustments/{adjustment}', [ReturnController::class, 'update'])->whereNumber('adjustment')->middleware('throttle:30,1,adjustments.update')->name('adjustments.update');
            Route::get('/cancellations', [OrderController::class, 'cancellations'])->name('orders.cancellations');
            Route::post('/seller-orders/{sellerOrder}/cancellation', [OrderController::class, 'requestCancellation'])->name('orders.cancellation');
            Route::patch('/admin/seller-orders/{sellerOrder}/cancellation', [OrderController::class, 'adminCancellation'])->middleware('role:super_admin,operations_admin')->name('admin.orders.cancellation');
            Route::post('/order-items/{item}/reorder', [CartController::class, 'reorder'])->name('orders.reorder');
            Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::get('/seller/accounts/{sellerAccount}/orders', [OrderController::class, 'sellerIndex'])->name('seller.orders.index');
            Route::post('/seller/accounts/{sellerAccount}/orders/{sellerOrder}/shipments', [OrderController::class, 'createShipment'])->name('seller.orders.shipments.store');
            Route::patch('/seller/accounts/{sellerAccount}/orders/{sellerOrder}/shipments/{parcel}/tracking', [OrderController::class, 'tracking'])->whereNumber('parcel')->name('seller.orders.shipments.tracking');
            Route::patch('/seller/accounts/{sellerAccount}/orders/{sellerOrder}/shipments/{parcel}/dispatch', [OrderController::class, 'dispatchParcel'])->whereNumber('parcel')->name('seller.orders.shipments.dispatch');
            Route::patch('/seller/accounts/{sellerAccount}/orders/{sellerOrder}/status', [OrderController::class, 'sellerStatus'])->name('seller.orders.status');

            Route::get('/seller/accounts/{sellerAccount}/finance', [FinanceController::class, 'index'])->name('seller.finance');
            Route::post('/seller/accounts/{sellerAccount}/payouts', [FinanceController::class, 'requestPayout'])->name('seller.payouts.request');
            Route::post('/admin/commissions', [FinanceController::class, 'rule'])->middleware('role:super_admin,finance_admin')->name('admin.commission.create');
            Route::get('/admin/payouts', [FinanceController::class, 'pending'])->middleware('role:super_admin,finance_admin')->name('admin.payouts');
            Route::get('/admin/payouts/{payout}/instructions', [FinanceController::class, 'instructions'])->whereNumber('payout')->middleware('role:super_admin,finance_admin')->name('admin.payouts.instructions');
            Route::patch('/admin/payouts/{payout}', [FinanceController::class, 'decide'])->whereNumber('payout')->middleware('role:super_admin,finance_admin')->name('admin.payouts.decide');
            Route::post('/seller/accounts/{sellerAccount}/email-style', [PortalController::class, 'emailStyle'])->middleware('throttle:10,1,seller-email')->name('seller.email-style');
            Route::get('/seller/accounts/{sellerAccount}/portal', [PortalController::class, 'show'])->name('seller.portal');
            Route::post('/seller/accounts/{sellerAccount}/profile', [PortalController::class, 'submit'])->middleware('throttle:5,1,sellerprofile')->name('seller.profile.submit');
            Route::get('/seller/accounts/{sellerAccount}/profiles/{profile}/{field}', [PortalController::class, 'file'])->whereNumber('profile')->name('seller.profile.file');
            Route::get('/admin/seller-profiles', [PortalController::class, 'pending'])->middleware('role:super_admin,operations_admin')->name('seller.profile.pending');
            Route::patch('/admin/seller-profiles/{profile}', [PortalController::class, 'review'])->whereNumber('profile')->middleware('role:super_admin,operations_admin')->name('seller.profile.review');

            // Phase 1: Seller organisation and seller-user membership.
            Route::prefix('seller/accounts')->name('seller.accounts.')->group(function (): void {
                Route::get('/', [SellerAccountController::class, 'index'])->name('index');
                Route::post('/', [SellerAccountController::class, 'store'])->name('store');
                Route::get('/{sellerAccount}', [SellerAccountController::class, 'show'])->name('show');
                Route::post('/{sellerAccount}/invite', [SellerAccountController::class, 'invite'])->middleware('throttle:10,1,invite')->name('staff.invite');
                Route::post('/{sellerAccount}/accept', [SellerAccountController::class, 'accept'])->name('staff.accept');
                Route::patch('/{sellerAccount}/staff/{user}', [SellerAccountController::class, 'permissions'])->name('staff.permissions');
                Route::post('/{sellerAccount}/staff', [
                    SellerAccountController::class, 'addStaff',
                ])->middleware('permission:seller_staff.manage')->name('staff.store');
                Route::delete('/{sellerAccount}/staff/{user}', [
                    SellerAccountController::class, 'removeStaff',
                ])->middleware('permission:seller_staff.manage')->name('staff.destroy');
            });

            // Phase 2: Customer profile and addresses. All queries are owner-scoped.
            Route::prefix('customer')->name('customer.')->group(function (): void {
                Route::get('/fields/{context}/{address?}', [CustomerProfileController::class, 'fields'])->whereIn('context', ['profile', 'address'])->whereNumber('address')->name('fields');
                Route::get('/profile', [CustomerProfileController::class, 'show'])->name('profile.show');
                Route::put('/profile', [CustomerProfileController::class, 'update'])->name('profile.update');
                Route::apiResource('addresses', AddressController::class);
                Route::put('/security/password', [AccountSecurityController::class, 'password'])->middleware('throttle:5,1')->name('security.password');
                Route::put('/security/email', [AccountSecurityController::class, 'email'])->middleware('throttle:5,1')->name('security.email');
            });

            // Phase 4: Seller-owned catalogue submissions and media.
            Route::prefix('seller/accounts/{sellerAccount}')->name('seller.accounts.')
                ->group(function (): void {
                    Route::get('/products', [SellerProductController::class, 'index'])->name('products.index');
                    Route::post('/products', [SellerProductController::class, 'store'])
                        ->middleware('permission:products.create')->name('products.store');
                    Route::get('/products/{product}', [SellerProductController::class, 'show'])
                        ->middleware('permission:products.view')->name('products.show');
                    Route::put('/products/{product}', [SellerProductController::class, 'update'])
                        ->middleware('permission:products.update')->name('products.update');
                    Route::post('/products/{product}/submit', [SellerProductController::class, 'submit'])
                        ->middleware('permission:products.update')->name('products.submit');
                    Route::get('/reports/{report}', [ReportController::class, 'show'])->middleware('throttle:45,1,sellerreports')->name('reports.show');
                    Route::post('/bulk', [BulkController::class, 'import'])->middleware('throttle:10,1,sellerbulk')->name('bulk');
                    Route::get('/products/{product}/media/{media}', [ProductMediaController::class, 'preview'])->name('products.media.preview');
                    Route::put('/products/{product}/media', [ProductMediaController::class, 'sort'])->middleware('permission:products.update')->name('products.media.sort');
                    Route::post('/products/{product}/media', [ProductMediaController::class, 'store'])
                        ->middleware('permission:products.create')->name('products.media.store');
                    Route::delete('/products/{product}/media/{media}', [ProductMediaController::class, 'destroy'])
                        ->middleware('permission:products.update')->name('products.media.destroy');

                    // Phase 5: Seller offers and seller-managed stock (MVP).
                    Route::get('/offers', [SellerOfferController::class, 'index'])
                        ->middleware('permission:products.view')->name('offers.index');
                    Route::post('/offers', [SellerOfferController::class, 'store'])
                        ->middleware('permission:products.create')->name('offers.store');
                    Route::put('/offers/{offer}', [SellerOfferController::class, 'update'])
                        ->middleware('permission:products.update')->name('offers.update');
                    Route::post('/offers/{offer}/activate', [SellerOfferController::class, 'activate'])
                        ->middleware('permission:products.update')->name('offers.activate');
                    Route::post('/offers/{offer}/deactivate', [SellerOfferController::class, 'deactivate'])
                        ->middleware('permission:products.update')->name('offers.deactivate');
                    Route::get('/offers/{offer}/inventory', [InventoryController::class, 'show'])
                        ->middleware('permission:inventory.view')->name('inventory.show');
                    Route::post('/offers/{offer}/inventory/adjust', [InventoryController::class, 'adjust'])
                        ->middleware('permission:inventory.manage')->name('inventory.adjust');
                    Route::put('/offers/{offer}/inventory/threshold', [InventoryController::class, 'threshold'])
                        ->middleware('permission:inventory.manage')->name('inventory.threshold');

                    // Phase 10: asynchronous, seller-scoped inventory data operations.
                    Route::post('/inventory/import', [DataOperationController::class, 'importInventory'])
                        ->middleware('permission:inventory.manage')->name('inventory.import');
                    Route::post('/inventory/export', [DataOperationController::class, 'exportInventory'])
                        ->middleware('permission:inventory.view')->name('inventory.export');
                    Route::get('/data-operations/{operation}', [DataOperationController::class, 'show'])
                        ->name('data-operations.show');
                    Route::get('/data-operations/{operation}/download', [DataOperationController::class, 'download'])
                        ->name('data-operations.download');
                });

            // Phase 4: Catalogue moderation.
            Route::prefix('admin/products')->name('admin.products.')
                ->middleware('role:super_admin,operations_admin')
                ->group(function (): void {
                    Route::get('/', [ProductModerationController::class, 'index'])
                        ->middleware('permission:products.view')->name('index');
                    Route::get('/{product}/images/{image}', [ProductModerationController::class, 'preview'])->whereNumber('image')->middleware('permission:products.view')->name('image');
                    Route::post('/{product}/approve', [ProductModerationController::class, 'approve'])
                        ->middleware('permission:products.approve')->name('approve');
                    Route::post('/{product}/reject', [ProductModerationController::class, 'reject'])
                        ->middleware('permission:products.approve')->name('reject');
                    Route::patch('/{product}/status', [ProductModerationController::class, 'setStatus'])
                        ->middleware('permission:products.approve')->name('status');
                });

            // Phase 1: Marketplace seller review actions.
            Route::prefix('admin/sellers')->name('admin.sellers.')
                ->middleware('role:super_admin,operations_admin')
                ->group(function (): void {
                    Route::get('/', [SellerReviewController::class, 'index'])
                        ->middleware('permission:sellers.view')->name('index');
                    Route::post('/{sellerAccount}/approve', [SellerReviewController::class, 'approve'])
                        ->middleware('permission:sellers.approve')->name('approve');
                    Route::post('/{sellerAccount}/reject', [SellerReviewController::class, 'reject'])
                        ->middleware('permission:sellers.approve')->name('reject');
                    Route::post('/{sellerAccount}/suspend', [SellerReviewController::class, 'suspend'])
                        ->middleware('permission:sellers.suspend')->name('suspend');
                });

            // Phase 3: Taxonomy administration.
            Route::prefix('admin')->name('admin.')
                ->middleware('role:super_admin,operations_admin')
                ->group(function (): void {
                    Route::get('/categories', [CategoryController::class, 'index'])
                        ->middleware('permission:categories.view')->name('categories.index');
                    Route::post('/categories', [CategoryController::class, 'store'])
                        ->middleware('permission:categories.create')->name('categories.store');
                    Route::get('/categories/{category}', [CategoryController::class, 'show'])
                        ->middleware('permission:categories.view')->name('categories.show');
                    Route::put('/categories/{category}', [CategoryController::class, 'update'])
                        ->middleware('permission:categories.update')->name('categories.update');
                    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
                        ->middleware('permission:categories.delete')->name('categories.destroy');
                    Route::put('/categories/{category}/attributes', [
                        CategoryController::class, 'syncAttributes',
                    ])->middleware('permission:categories.update')->name('categories.attributes.sync');

                    Route::get('/brands', [BrandController::class, 'index'])
                        ->middleware('permission:brands.view')->name('brands.index');
                    Route::post('/brands', [BrandController::class, 'store'])
                        ->middleware('permission:brands.create')->name('brands.store');
                    Route::get('/brands/{brand}', [BrandController::class, 'show'])
                        ->middleware('permission:brands.view')->name('brands.show');
                    Route::put('/brands/{brand}', [BrandController::class, 'update'])
                        ->middleware('permission:brands.update')->name('brands.update');
                    Route::delete('/brands/{brand}', [BrandController::class, 'destroy'])
                        ->middleware('permission:brands.delete')->name('brands.destroy');

                    Route::get('/attributes', [AttributeController::class, 'index'])
                        ->middleware('permission:attributes.view')->name('attributes.index');
                    Route::post('/attributes', [AttributeController::class, 'store'])
                        ->middleware('permission:attributes.create')->name('attributes.store');
                    Route::get('/attributes/{attribute}', [AttributeController::class, 'show'])
                        ->middleware('permission:attributes.view')->name('attributes.show');
                    Route::put('/attributes/{attribute}', [AttributeController::class, 'update'])
                        ->middleware('permission:attributes.update')->name('attributes.update');
                    Route::delete('/attributes/{attribute}', [AttributeController::class, 'destroy'])
                        ->middleware('permission:attributes.delete')->name('attributes.destroy');
                });
        });
    });
