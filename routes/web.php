<?php

use App\Http\Controllers\AdminCatalogueController;
use App\Http\Controllers\AdminCheckoutController;
use App\Http\Controllers\AdminCustomerFieldController;
use App\Http\Controllers\AdminFinanceController;
use App\Http\Controllers\AdminInventoryController;
use App\Http\Controllers\AdminNoticeController;
use App\Http\Controllers\AdminOrderStatusController;
use App\Http\Controllers\AdminPortalController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AdminReviewController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\AdminStaffController;
use App\Http\Controllers\AdminTaxonomyController;
use App\Http\Controllers\AdminVoucherController;
use App\Http\Controllers\Api\V1\Admin\ProductModerationController;
use App\Http\Controllers\Api\V1\Orders\InvoiceController;
use App\Http\Controllers\Api\V1\Orders\ReturnController;
use App\Http\Controllers\Api\V1\Seller\PortalController;
use App\Http\Controllers\GuestTrackingController;
use App\Http\Controllers\Storefront\DiscoveryController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\StorefrontContentController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Middleware\RequireAdminSession;
use Illuminate\Support\Facades\Route;

Route::get('storage/{cataloguePath}', [AdminCatalogueController::class, 'image'])
    ->where('cataloguePath', 'catalogue/(categories|brands)/[A-Za-z0-9]+\.(jpg|jpeg|png|webp)|products/[0-9]+/[a-zA-Z0-9-]+\.(jpg|jpeg|png|webp)')->name('catalogue.image');

Route::prefix('admin')->name('admin.')->controller(AdminPortalController::class)->group(function (): void {
    Route::view('login', 'admin.portal')->name('login');
    Route::post('login', 'login')->middleware('throttle:5,1,admin-login')->name('authenticate');
    Route::middleware([RequireAdminSession::class, 'auth.session'])->group(function (): void {
        Route::get('/', 'overview')->name('home');
        Route::get('reports', [AdminReportController::class, 'index'])->middleware(['permission:reports.view', 'permission:orders.view'])->name('reports');
        Route::view('profile', 'admin.portal')->name('profile');
        Route::post('password', 'password')->middleware('throttle:5,1,admin-password')->name('password');
        Route::post('logout', 'logout')->name('logout');
        Route::get('activity', 'audits')->middleware('permission:audit_logs.view')->name('activity');
        Route::middleware(['role:super_admin', 'permission:roles.manage'])->controller(AdminSettingsController::class)->group(function (): void {
            Route::get('locations', 'locations')->name('locations');
            Route::get('locations/create', 'locationForm')->name('locations.create');
            Route::get('locations/{location}/edit', 'locationForm')->whereNumber('location')->name('locations.edit');
            Route::post('locations/{location?}', 'saveLocation')->whereNumber('location')->middleware('throttle:10,1,locations')->name('locations.save');
            Route::get('settings', 'index')->name('settings');
            Route::post('settings', 'save')->middleware('throttle:5,1,marketplace-settings')->name('settings.save');
            Route::get('health', 'health')->name('health');
        });
        Route::middleware(['role:super_admin,operations_admin', 'permission:categories.update'])->controller(StorefrontContentController::class)->group(function (): void {
            Route::get('content', 'index')->name('content');
            Route::get('content/create', 'index')->name('content.create');
            Route::get('content/{content}/edit', 'index')->whereNumber('content')->name('content.edit');
            Route::post('content/{content?}', 'save')->whereNumber('content')->middleware('throttle:15,1,content')->name('content.save');
        });
        Route::middleware(['role:super_admin', 'permission:roles.manage'])->controller(AdminNoticeController::class)->group(function (): void {
            Route::post('marketing/{customer}/suppression', [AdminPortalController::class, 'suppression'])->whereNumber('customer')->middleware(['permission:customers.view', 'permission:reports.view', 'throttle:10,1,marketing'])->name('marketing.suppression');
            Route::get('marketing', [AdminPortalController::class, 'marketing'])->middleware(['permission:customers.view', 'permission:reports.view'])->name('marketing');
            Route::post('campaigns/deliveries/{delivery}/reconcile', 'reconcileCampaign')->whereNumber('delivery')->middleware(['role:super_admin', 'permission:roles.manage', 'permission:customers.view', 'permission:reports.view', 'throttle:10,1,campaign-reconcile'])->name('campaigns.reconcile');
            Route::get('campaigns', 'campaigns')->middleware(['permission:customers.view', 'permission:reports.view'])->name('campaigns');
            Route::get('campaigns/create', 'campaigns')->middleware(['permission:customers.view', 'permission:reports.view'])->name('campaigns.create');
            Route::post('campaigns/{campaign?}', 'campaign')->whereNumber('campaign')->middleware(['permission:customers.view', 'permission:reports.view', 'throttle:10,1,campaigns'])->name('campaigns.save');
            Route::get('email-templates', 'templates')->name('templates');
            Route::get('email-templates/create', 'editor')->name('templates.create');
            Route::get('email-templates/{event}/edit', 'editor')->name('templates.edit');
            Route::get('notices', 'index')->name('notices');
            Route::post('notices', 'save')->middleware('throttle:10,1,notice-settings')->name('notices.save');
            Route::post('notices/{version}/preview', 'preview')->whereNumber('version')->middleware('throttle:10,1,notice-preview')->name('notices.preview');
            Route::post('notices/{delivery}/retry', 'retry')->whereNumber('delivery')->middleware('throttle:10,1,notice-retry')->name('notices.retry');
        });
        Route::middleware(['role:super_admin,support_agent', 'permission:support.view'])->group(function (): void {
            Route::get('support', [SupportTicketController::class, 'index'])->name('support');
            Route::post('support/{ticket}', [SupportTicketController::class, 'review'])->whereNumber('ticket')->middleware(['permission:support.manage', 'throttle:30,1,ticket-review'])->name('support.review');
        });
        Route::get('inventory', [AdminInventoryController::class, 'index'])->middleware(['role:super_admin,warehouse_fulfilment', 'permission:inventory.view'])->name('inventory');
        Route::post('inventory/{offer}', [AdminInventoryController::class, 'adjust'])->middleware(['role:super_admin,warehouse_fulfilment', 'permission:inventory.view', 'permission:inventory.manage', 'throttle:10,1,inventory-corrections'])->name('inventory.adjust');
        Route::middleware('role:super_admin,operations_admin,finance_admin')->controller(AdminCheckoutController::class)->group(function (): void {
            Route::get('checkout/{type}', 'index')->whereIn('type', ['shipping', 'coupon', 'tax'])->name('checkout');
            Route::get('checkout/{type}/create', 'index')->whereIn('type', ['shipping', 'coupon', 'tax'])->name('checkout.create');
            Route::get('checkout/{type}/{rule}/edit', 'index')->whereIn('type', ['shipping', 'coupon', 'tax'])->whereNumber('rule')->name('checkout.edit');
            Route::post('checkout/{type}', 'save')->whereIn('type', ['shipping', 'coupon', 'tax'])->middleware('throttle:10,1,checkout-admin')->name('checkout.save');
        });
        Route::middleware(['role:super_admin,finance_admin', 'permission:finance.view'])->controller(AdminFinanceController::class)->group(function (): void {
            Route::get('vouchers', [AdminVoucherController::class, 'index'])->name('vouchers');
            Route::get('vouchers/create', [AdminVoucherController::class, 'create'])->middleware(['role:super_admin', 'permission:finance.reconcile'])->name('vouchers.create');
            Route::post('voucher-entries/{entry}/restore', [AdminVoucherController::class, 'restore'])->whereNumber('entry')->middleware(['role:finance_admin', 'permission:finance.reconcile', 'throttle:10,1,voucher-restore'])->name('vouchers.restore');
            Route::post('vouchers/{voucher}/{decision}', [AdminVoucherController::class, 'decide'])->whereNumber('voucher')->whereIn('decision', ['approve', 'cancel', 'recover'])->middleware(['role:finance_admin', 'permission:finance.reconcile', 'throttle:10,1,voucher-finance'])->name('vouchers.decide');
            Route::post('vouchers/{voucher}/preview', [AdminVoucherController::class, 'preview'])->whereNumber('voucher')->middleware(['role:super_admin', 'permission:finance.reconcile', 'permission:roles.manage', 'throttle:10,1,voucher-preview'])->name('vouchers.preview');
            Route::post('vouchers/{voucher?}', [AdminVoucherController::class, 'save'])->whereNumber('voucher')->middleware(['role:super_admin', 'permission:finance.reconcile', 'throttle:10,1,voucher-drafts'])->name('vouchers.save');
            Route::get('balances/{seller}/statement', 'accountStatement')->name('balance.statement');
            Route::get('finance/{section}', 'report')->whereIn('section', array_keys(AdminFinanceController::REPORTS))->name('finance');
            Route::get('settlements/{seller}/{batch}/statement', 'statement')->whereNumber(['seller', 'batch'])->name('settlements.statement');
            Route::get('settlements/{seller}', 'settlements')->name('settlements');
            Route::middleware(['permission:finance.reconcile', 'throttle:10,1,finance-review'])->group(function (): void {
                Route::post('finance/payments/{intent}/review', 'reviewPayment')->whereNumber('intent')->name('finance.review');
                Route::post('finance/commissions', 'rule')->name('finance.rule');
                Route::post('finance/ledger', 'adjust')->name('finance.adjust');
                Route::post('finance/commissions/{rule}', 'toggle')->whereNumber('rule')->name('finance.toggle');
                Route::post('finance/payouts/{payout}', 'payout')->whereNumber('payout')->middleware('permission:payouts.view')->name('finance.payout');
                Route::post('settlements/{seller}', 'prepare')->whereNumber('seller')->name('settlements.prepare');
                Route::post('settlements/{seller}/{batch}', 'decide')->whereNumber(['seller', 'batch'])->name('settlements.decide');
            });
        });
        Route::middleware(['role:super_admin', 'permission:roles.view,permissions.view'])->group(function (): void {
            Route::get('staff', [AdminStaffController::class, 'index'])->name('staff');
            Route::get('staff/create', [AdminStaffController::class, 'form'])->middleware('permission:roles.manage')->name('staff.create');
            Route::get('staff/{account}/edit', [AdminStaffController::class, 'form'])->whereNumber('account')->middleware('permission:roles.manage')->name('staff.edit');
            Route::post('staff/{account?}', [AdminStaffController::class, 'save'])->whereNumber('account')
                ->middleware(['permission:roles.manage', 'throttle:5,1,staff-access'])->name('staff.save');
        });
        Route::get('orders/{order}', [AdminReviewController::class, 'showOrder'])->whereNumber('order')->middleware('permission:orders.view')->name('orders.show');
        Route::get('orders', [AdminReviewController::class, 'orders'])->middleware('permission:orders.view')->name('orders');
        Route::get('balances/{seller}', [AdminReviewController::class, 'balance'])->middleware(['role:super_admin,finance_admin', 'permission:finance.view'])->name('balance');
        Route::post('balances/{seller}/commission', [AdminReviewController::class, 'commission'])->middleware(['role:super_admin,finance_admin', 'permission:finance.reconcile', 'throttle:5,1,commission'])->name('commission');
        Route::middleware('role:super_admin,operations_admin')->group(function (): void {
            Route::middleware('permission:orders.manage')->group(function (): void {
                Route::middleware('permission:orders.view')->prefix('order-statuses')->name('statuses.')->group(function (): void {
                    Route::get('/', [AdminOrderStatusController::class, 'index'])->name('index');
                    Route::get('create', [AdminOrderStatusController::class, 'form'])->name('create');
                    Route::get('{code}/edit', [AdminOrderStatusController::class, 'form'])->name('edit');
                    Route::post('{code?}', [AdminOrderStatusController::class, 'save'])->name('save');
                });
                Route::post('replacements/{replacement}/approve', [AdminReviewController::class, 'approveReplacement'])->whereNumber('replacement')->middleware(['permission:orders.view', 'throttle:10,1,replacement-approve'])->name('replacements.approve');
                Route::get('cases/{adjustment}/evidence', [ReturnController::class, 'evidence'])->whereNumber('adjustment')->name('case.evidence');
                Route::post('cases/{adjustment}', [AdminReviewController::class, 'decideCase'])->whereNumber('adjustment')->middleware('throttle:10,1,case-review')->name('case.decide');
                Route::post('orders/{group}/shipments/{parcel}/tracking', [AdminReviewController::class, 'tracking'])->whereNumber('parcel')->middleware(['permission:orders.view', 'throttle:15,1,tracking'])->name('orders.tracking');
                Route::post('orders/{order}/customer-notes', [AdminReviewController::class, 'publishNote'])->middleware(['permission:orders.view', 'throttle:10,1,customer-notes'])->name('orders.publish');
                Route::post('cancellations/{group}', [AdminReviewController::class, 'cancel'])->middleware('throttle:10,1,cancellation')->name('cancellation');
            });
            Route::get('ratings', [AdminReviewController::class, 'ratings'])->middleware('permission:products.approve')->name('ratings');
            Route::post('ratings/{review}', [AdminReviewController::class, 'moderateRating'])->whereNumber('review')->middleware('permission:products.approve')->name('rating.review');
            Route::post('offers/{offer}', [AdminReviewController::class, 'moderateOffer'])->whereNumber('offer')->middleware('permission:products.approve')->name('offer.review');
            Route::post('products/import-metadata', [AdminReviewController::class, 'importMetadata'])->middleware(['permission:products.approve', 'permission:products.view', 'throttle:5,1,metadata'])->name('product.import');
            Route::post('products/bulk-review', [AdminReviewController::class, 'bulkReview'])->middleware('permission:products.approve')->name('product.bulk');
            Route::post('products/{product}/feature', [AdminReviewController::class, 'feature'])->whereNumber('product')->middleware('permission:products.approve')->name('product.feature');
            Route::post('products/{product}/metadata', [AdminReviewController::class, 'metadata'])->whereNumber('product')->middleware('permission:products.approve')->name('product.metadata');
            Route::post('categories/{category}/feature', [AdminReviewController::class, 'featureCategory'])->whereNumber('category')->middleware('permission:categories.update')->name('category.feature');
            Route::post('categories/{category}/mapping', [AdminTaxonomyController::class, 'mapAttribute'])->whereNumber('category')->middleware('permission:categories.update,attributes.view')->name('taxonomy.map');
            Route::post('orders/{order}/document', [InvoiceController::class, 'download'])->middleware(['permission:orders.view,orders.manage', 'throttle:15,1,admin-documents'])->name('document');
            Route::get('catalogue/{section}', [AdminTaxonomyController::class, 'index'])->whereIn('section', ['categories', 'brands', 'attributes'])->name('taxonomy');
            Route::get('catalogue/{section}/create', [AdminTaxonomyController::class, 'form'])->whereIn('section', ['categories', 'brands', 'attributes'])->name('taxonomy.create');
            Route::get('catalogue/{section}/{record}/edit', [AdminTaxonomyController::class, 'form'])->whereIn('section', ['categories', 'brands', 'attributes'])->whereNumber('record')->name('taxonomy.edit');
            Route::post('catalogue/{section}/{record?}', [AdminTaxonomyController::class, 'save'])->whereIn('section', ['categories', 'brands', 'attributes'])->whereNumber('record')->name('taxonomy.save');
            Route::view('sellers/groups/create', 'admin.seller-group-form')->middleware(['permission:sellers.view', 'permission:sellers.approve'])->name('seller.group.create');
            Route::post('seller-groups/{seller?}', [AdminReviewController::class, 'sellerGroup'])->whereNumber('seller')->middleware(['permission:sellers.view', 'permission:sellers.approve', 'throttle:10,1,seller-groups'])->name('seller.group');
            Route::get('sellers', [AdminReviewController::class, 'sellers'])->middleware('permission:sellers.view')->name('sellers');
            Route::middleware(['permission:products.view', 'permission:products.approve'])->group(function (): void {
                Route::get('products/create', [AdminCatalogueController::class, 'form'])->middleware('permission:products.create')->name('product.create');
                Route::get('products/{product}/edit', [AdminCatalogueController::class, 'form'])->middleware('permission:products.update')->name('product.edit');
                Route::post('products', [AdminCatalogueController::class, 'save'])->middleware(['permission:products.create', 'throttle:15,1,catalogue'])->name('product.store');
                Route::post('products/{product}', [AdminCatalogueController::class, 'save'])->whereNumber('product')->middleware(['permission:products.update', 'throttle:15,1,catalogue'])->name('product.update');
            });
            Route::get('products/{product}/review', [AdminReviewController::class, 'showProductReview'])->whereNumber('product')->middleware('permission:products.view')->name('product.show-review');
            Route::get('products', [AdminReviewController::class, 'products'])->middleware('permission:products.view')->name('products');
            Route::get('products/{product}/images/{image}', [ProductModerationController::class, 'preview'])->whereNumber('image')->middleware('permission:products.view')->name('product.image');
            Route::get('sellers/{sellerAccount}/profiles/{profile}/{field}', [PortalController::class, 'file'])->whereNumber('profile')->whereIn('field', ['document', 'logo'])->middleware('permission:sellers.approve')->name('seller.file');
            Route::post('sellers/{seller}/review', [AdminReviewController::class, 'reviewSeller'])->whereNumber('seller')->middleware('permission:sellers.approve')->name('seller.review');
            Route::post('products/{product}/review', [AdminReviewController::class, 'reviewProduct'])->whereNumber('product')->middleware('permission:products.approve')->name('product.review');
        });
        Route::middleware(['role:super_admin', 'permission:customers.view,customers.update'])->group(function (): void {
            Route::get('customer-groups', 'customerGroups')->name('groups.index');
            Route::get('customer-groups/create', 'customerGroupForm')->name('groups.create');
            Route::get('customer-groups/{group}/edit', 'customerGroupForm')->whereNumber('group')->name('groups.edit');
            Route::get('customer-fields', [AdminCustomerFieldController::class, 'index'])->name('fields.index');
            Route::get('customer-fields/create', [AdminCustomerFieldController::class, 'form'])->name('fields.create');
            Route::get('customer-fields/{field}/edit', [AdminCustomerFieldController::class, 'form'])->whereNumber('field')->name('fields.edit');
            Route::post('customer-fields/{field?}', [AdminCustomerFieldController::class, 'save'])->whereNumber('field')->middleware('throttle:20,1')->name('fields.save');
        });
        Route::post('customer-groups/{group?}', 'saveCustomerGroup')->whereNumber('group')->middleware(['role:super_admin', 'permission:customers.view,customers.update', 'throttle:20,1'])->name('groups.save');
        Route::patch('customers/{customer}/membership', 'assignCustomerGroup')->whereNumber('customer')->middleware(['permission:customers.view,customers.update', 'throttle:20,1'])->name('groups.assign');
        Route::get('customers', 'customers')->middleware('permission:customers.view')->name('customers');
        Route::get('customers/{customer}', 'customer')->whereNumber('customer')->middleware('permission:customers.view')->name('customers.show');
        Route::get('customers/{customer}/edit', 'customer')->whereNumber('customer')->middleware('permission:customers.view,customers.update')->name('customers.edit');
        Route::get('customers/{customer}/history', 'customerHistory')->whereNumber('customer')->middleware('permission:customers.view,orders.view')->name('customer.history');
        Route::post('notes/{subject}/{record}', 'note')->whereIn('subject', ['customer', 'order'])->whereNumber('record')
            ->middleware(['role:super_admin,operations_admin,support_agent', 'throttle:30,1,staff-notes'])->name('notes');
        Route::patch('customers/{customer}', 'updateCustomer')->whereNumber('customer')->middleware(['permission:customers.update', 'throttle:5,1,admin-customer'])->name('customers.update');
    });
});

Route::get('/locations', [StorefrontContentController::class, 'locations'])->name('storefront.locations');
Route::get('/', HomeController::class)->name('storefront.home');
Route::get('/robots.txt', [DiscoveryController::class, 'robots'])->name('storefront.robots');
Route::get('/sitemap.xml', [DiscoveryController::class, 'sitemap'])->name('storefront.sitemap');
Route::get('/pages/{slug}', [StorefrontContentController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('storefront.page');
Route::get('/faq', [StorefrontContentController::class, 'show'])->name('storefront.faq');
Route::get('/categories/{category:slug}', [DiscoveryController::class, 'index'])->name('storefront.category');
Route::get('/brands/{brand:slug}', [DiscoveryController::class, 'brand'])->name('storefront.brand');
Route::get('/products', [DiscoveryController::class, 'index'])->name('storefront.catalog');
Route::get('/products/{slug}', [DiscoveryController::class, 'show'])->name('storefront.product');
Route::get('/account/profile', [DiscoveryController::class, 'account'])->name('storefront.profile');
Route::get('/account/security', [DiscoveryController::class, 'account'])->name('storefront.security');
Route::get('/account/addresses/{address}/edit', [DiscoveryController::class, 'account'])->whereNumber('address')->name('storefront.address.edit');
Route::get('/account/addresses/create', [DiscoveryController::class, 'account'])->name('storefront.address.create');
Route::get('/account/addresses', [DiscoveryController::class, 'account'])->name('storefront.addresses');
Route::view('/account/notifications', 'storefront.account.notifications')->name('storefront.notifications');
Route::view('/account/support', 'storefront.account.support')->name('storefront.support');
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
