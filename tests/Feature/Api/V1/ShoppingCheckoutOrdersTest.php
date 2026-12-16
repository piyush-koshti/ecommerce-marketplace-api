<?php

namespace Tests\Feature\Api\V1;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\SellerAccount;
use App\Models\SellerOffer;
use App\Models\SellerOrder;
use App\Models\User;
use App\Notifications\EmailOtpNotification;
use App\Services\Checkout\HistoricalPricing;
use Database\Seeders\DemoCheckoutSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\RefreshDatabase;
use Tests\TestCase;

class ShoppingCheckoutOrdersTest extends TestCase
{
    use RefreshDatabase;

    private ?string $previousAuthorization = null;

    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $authorization = $server['HTTP_AUTHORIZATION'] ?? null;
        if ($authorization !== $this->previousAuthorization) {
            $this->app['auth']->forgetGuards();
            $this->previousAuthorization = $authorization;
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function purchasableOffer(): array
    {
        $owner = User::factory()->create();
        $owner->roles()->attach(Role::where('name', 'seller_owner')->value('id'));
        $seller = SellerAccount::create([
            'legal_business_name' => 'Cart Seller Pvt Ltd',
            'display_name' => 'Cart Seller',
            'slug' => 'cart-seller-'.$owner->id,
            'status' => 'approved',
        ]);
        $seller->users()->attach($owner->id, ['membership_role' => 'owner', 'status' => 'active', 'assigned_by' => $owner->id]);
        $category = Category::create(['name' => 'Cart Category', 'slug' => 'cart-category-'.$owner->id]);
        $product = Product::create([
            'created_by_seller_account_id' => $seller->id, 'category_id' => $category->id,
            'created_by' => $owner->id, 'name' => 'Cart Product', 'slug' => 'cart-product-'.$owner->id, 'status' => 'approved',
        ]);
        $variant = $product->variants()->create(['name' => 'Standard']);
        $offer = SellerOffer::create([
            'seller_account_id' => $seller->id, 'product_variant_id' => $variant->id,
            'seller_sku' => 'CART-SKU-'.$owner->id, 'condition' => 'new', 'price' => '125.50', 'status' => 'active',
        ]);
        $offer->inventory()->create(['quantity_on_hand' => 20]);

        return [$owner, $seller, $product, $offer];
    }

    public function test_lists_are_scoped_and_restore_rechecks_active_inventory(): void
    {
        [$owner,,$product,$offer] = $this->purchasableOffer();
        [,,$other] = $this->purchasableOffer();
        $lists = '/api/v1/cart/lists';
        config(['marketplace.recent_limit' => 1]);
        $guest = $this->guestCart($offer);
        foreach ([$guest, $this->authHeaders($owner)] as $headers) {
            foreach ([$other, $product, $product] as $viewed) {
                $this->postJson($lists.'/'.$viewed->id, ['kind' => 'recent'], $headers)->assertOk();
            }
            $this->getJson($lists, $headers)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', $product->name);
            $this->postJson($lists.'/'.$product->id, ['kind' => 'compare'], $headers)->assertOk();
            $this->postJson($lists.'/'.$other->id, ['kind' => 'compare'], $headers)->assertUnprocessable();
            $compare = $this->getJson($lists, $headers)->assertOk()->json('data.0.id');
            $this->deleteJson($lists.'/compare/'.$compare, [], $headers)->assertOk();
            $this->deleteJson($lists.'/recent', [], $headers)->assertOk();
            if (isset($headers['Authorization'])) {
                $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 1], $headers)->assertCreated();
            }
            $line = $this->getJson('/api/v1/cart', $headers)->json('data.items.0.id');
            $this->postJson('/api/v1/cart/items/'.$line.'/save', [], $headers)->assertOk();
            $id = $this->getJson($lists, $headers)->assertJsonPath('data.0.kind', 'saved')->json('data.0.id');
            $restore = '/api/v1/cart/saved/'.$id.'/restore';
            $this->postJson($restore, [], $this->authHeaders(User::factory()->create()))->assertNotFound();
            $offer->inventory()->update(['quantity_on_hand' => 0]);
            $this->postJson($restore, [], $headers)->assertUnprocessable();
            $offer->inventory()->update(['quantity_on_hand' => 2]);
            $offer->update(['price' => '130.00']);
            $this->postJson($restore, [], $headers)->assertCreated()->assertJsonPath('data.offer.price', '130.00');
            $this->getJson($lists, $headers)->assertJsonCount(0, 'data');
        }
    }

    public function test_seo_uses_published_products_and_omits_unverified_ratings(): void
    {
        $this->withoutVite();
        [,,$product,$offer] = $this->purchasableOffer();
        $this->get('/products/'.$product->slug)->assertOk()->assertSee('application/ld+json')->assertDontSee('aggregateRating');
        $this->get('/categories/'.$product->category->slug)->assertOk()->assertSee($product->name);
        $this->get('/products?q=test')->assertOk()->assertSee('noindex,follow');
        $this->assertStringContainsString($product->slug, $this->get('/sitemap.xml')->assertOk()->streamedContent());
        $offer->inventory()->update(['quantity_on_hand' => 0]);
        $this->assertStringNotContainsString($product->slug, $this->get('/sitemap.xml')->assertOk()->streamedContent());
        $this->get('/products/'.$product->slug)->assertNotFound();
    }

    public function test_guest_cart_token_is_returned_and_cart_is_token_scoped(): void
    {
        [,,$product,$offer] = $this->purchasableOffer();
        $response = $this->postJson('/api/v1/cart/items', [
            'seller_offer_id' => $offer->id, 'quantity' => 2,
        ])->assertCreated();

        $token = $response->headers->get('X-Guest-Cart-Token');
        $this->assertNotEmpty($token);
        $this->withHeader('X-Guest-Cart-Token', $token)->getJson('/api/v1/cart')
            ->assertOk()->assertJsonPath('data.items.0.quantity', 2);

        $this->withHeader('X-Guest-Cart-Token', str_repeat('x', 48))->getJson('/api/v1/cart')
            ->assertOk()->assertJsonPath('data.items', []);
    }

    public function test_customer_cart_and_wishlist_are_private_to_authenticated_user(): void
    {
        [$owner,,$product,$offer] = $this->purchasableOffer();
        Sanctum::actingAs($owner);
        $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 1])->assertCreated();
        $this->getJson('/api/v1/cart')->assertOk()->assertJsonPath('data.items.0.quantity', 1);
        $this->postJson('/api/v1/wishlist/items', ['product_id' => $product->id])->assertCreated();

        $other = User::factory()->create();
        Sanctum::actingAs($other);
        $this->getJson('/api/v1/cart')->assertOk()->assertJsonPath('data.items', []);
        $this->getJson('/api/v1/wishlist')->assertOk()->assertJsonPath('data.items', []);
    }

    public function test_checkout_quote_uses_server_offer_price_and_customer_owned_address(): void
    {
        [$customer,,$product,$offer] = $this->purchasableOffer();
        Sanctum::actingAs($customer);
        $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 2])->assertCreated();
        $address = Address::create([
            'user_id' => $customer->id, 'recipient_name' => 'Test Customer', 'mobile' => '9876543210',
            'address_line_1' => 'Test Road', 'city' => 'Ahmedabad', 'state' => 'Gujarat',
            'country_code' => 'IN', 'postal_code' => '380001',
        ]);
        $quote = $this->postJson('/api/v1/checkout/quote', [
            'address_id' => $address->id, 'price' => 1, 'grand_total' => 1,
        ])->assertCreated()->assertJsonPath('data.subtotal', '251.00');
        $this->assertDatabaseHas('checkout_sessions', ['id' => $quote->json('data.id'), 'grand_total' => '251.00']);
    }

    public function test_guest_quote_ownership_expiration_and_immutable_addresses(): void
    {
        [, , , $offer] = $this->purchasableOffer();
        $headers = $this->guestCart($offer);
        $quote = $this->postJson('/api/v1/checkout/quote', $this->quoteInput([
            'billing' => $this->address(['city' => 'Surat', 'postal_code' => '395003']),
        ]), $headers)->assertCreated()
            ->assertJsonPath('data.pricing_snapshot.shipping_address.city', 'Ahmedabad')
            ->assertJsonPath('data.pricing_snapshot.billing_address.city', 'Surat');
        $path = '/api/v1/checkout/'.$quote->json('data.public_id');
        $this->getJson($path)->assertNotFound();
        $this->getJson($path, ['X-Guest-Cart-Token' => str_repeat('x', 48)])->assertNotFound();
        $this->getJson('/api/v1/checkout/'.$quote->json('data.id'), $headers)->assertNotFound();
        $offer->update(['price' => '200.00']);
        $this->getJson($path, $headers)->assertOk()->assertJsonPath('data.subtotal', '125.50');
        $this->travel(16)->minutes();
        $this->getJson($path, $headers)->assertConflict();
        $this->postJson($path.'/place', ['payment_method' => 'cod'], $headers)->assertConflict();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_invalid_or_expired_guest_tokens_cannot_reopen_carts(): void
    {
        [, , , $offer] = $this->purchasableOffer();
        $headers = $this->guestCart($offer);
        Cart::whereNull('user_id')->update(['expires_at' => now()->subMinute()]);
        $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $headers)->assertNotFound();
        $next = $this->guestCart($offer, $headers);
        $this->assertNotSame($headers, $next);
        $this->getJson('/api/v1/cart', $next)->assertOk()->assertJsonMissingPath('data.guest_token_hash');
        $this->postJson('/api/v1/checkout/quote', $this->quoteInput(['shipping' => $this->address(['postal_code' => '12'])]), $next)
            ->assertUnprocessable()->assertJsonStructure(['error' => ['fields' => ['shipping.postal_code']]]);
    }

    public function test_shipping_seller_override_free_threshold_and_marketplace_deny(): void
    {
        [$owner, $seller, , $offer] = $this->purchasableOffer();
        $market = $this->adminHeaders();
        $sellerHeaders = $this->authHeaders($owner);
        $shipping = ['serviceable' => true, 'charge' => '30.00', 'gst_rate' => '0', 'gst_mode' => 'exclusive'];
        $this->putJson('/api/v1/admin/checkout-rules/shipping/*', $shipping, $market)->assertOk();
        $endpoint = "/api/v1/seller/accounts/$seller->id/checkout-rules";
        $this->putJson($endpoint.'/shipping/380001', [...$shipping, 'charge' => '12.50', 'free_above' => '200.00'], $sellerHeaders)->assertOk();
        $this->getJson($endpoint, $sellerHeaders)->assertOk()->assertJsonPath('data.rules.data.0.code', '380001');
        $headers = $this->guestCart($offer);
        $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $headers)->assertCreated()
            ->assertJsonPath('data.shipping_total', '12.50');
        $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 1], $headers)->assertCreated();
        $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $headers)->assertCreated()
            ->assertJsonPath('data.shipping_total', '0.00');
        $this->putJson('/api/v1/admin/checkout-rules/shipping/380001', [...$shipping, 'serviceable' => false], $market)->assertOk();
        $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $headers)->assertUnprocessable();
    }

    public function test_gst_components_round_for_exclusive_and_inclusive_quotes(): void
    {
        [$owner, $seller, , $offer] = $this->purchasableOffer();
        $market = $this->adminHeaders('finance_admin');
        $this->putJson("/api/v1/seller/accounts/$seller->id/checkout-rules/seller_gst/profile", [
            'gstin' => '24ABCDE1234F1Z5', 'state_code' => '24', 'legal_name' => 'Cart Seller Pvt Ltd',
        ], $this->authHeaders($owner))->assertOk();
        $taxPath = "/api/v1/admin/checkout-rules/tax/$offer->id";
        $this->putJson($taxPath, ['hsn' => '123456', 'rate' => '18', 'mode' => 'exclusive'], $market)->assertOk();
        $headers = $this->guestCart($offer);
        $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $headers)->assertCreated()
            ->assertJsonPath('data.pricing_snapshot.gst.cgst', '11.30')
            ->assertJsonPath('data.pricing_snapshot.gst.sgst', '11.29')
            ->assertJsonPath('data.pricing_snapshot.gst.igst', '0.00')
            ->assertJsonPath('data.grand_total', '148.09');
        $this->putJson($taxPath, ['hsn' => '123456', 'rate' => '18', 'mode' => 'inclusive'], $market)->assertOk();
        $this->postJson('/api/v1/checkout/quote', $this->quoteInput([
            'shipping' => $this->address(['city' => 'Mumbai', 'state' => '27', 'postal_code' => '400001']),
        ]), $headers)->assertCreated()
            ->assertJsonPath('data.pricing_snapshot.gst.igst', '19.14')
            ->assertJsonPath('data.pricing_snapshot.lines.0.taxable_amount', '106.36')
            ->assertJsonPath('data.grand_total', '125.50');
    }

    public function test_checkout_configuration_restricts_roles_and_coupon_code_ownership(): void
    {
        [$owner, $seller] = $this->purchasableOffer();
        [, $other] = $this->purchasableOffer();
        $sellerHeaders = $this->authHeaders($owner);
        $this->getJson('/api/v1/admin/checkout-rules', $sellerHeaders)->assertForbidden();
        $this->getJson("/api/v1/seller/accounts/$other->id/checkout-rules", $sellerHeaders)->assertNotFound();
        $this->withoutVite();
        $this->get('/account/checkout-rules')->assertOk()->assertSee('data-rule-editor', false);
        $sellerPath = "/api/v1/seller/accounts/$seller->id/checkout-rules";
        $this->putJson($sellerPath.'/coupon/sale', $this->coupon(), $sellerHeaders)->assertOk();
        $this->putJson('/api/v1/admin/checkout-rules/coupon/SALE', $this->coupon(['value' => '90']), $this->adminHeaders())
            ->assertUnprocessable();
        $this->getJson($sellerPath, $sellerHeaders)->assertOk()->assertJsonPath('data.rules.data.0.settings.value', '10.00');
    }

    public function test_seller_coupon_is_allocated_only_to_eligible_items_and_can_expire(): void
    {
        [$owner, $seller, , $offer] = $this->purchasableOffer();
        [, , , $other] = $this->purchasableOffer();
        $path = "/api/v1/seller/accounts/$seller->id/checkout-rules/coupon/SELLER";
        $sellerHeaders = $this->authHeaders($owner);
        $this->putJson($path, $this->coupon(['kind' => 'percentage', 'value' => '10', 'offer_ids' => [$other->id]]), $sellerHeaders)->assertUnprocessable();
        $this->putJson($path, $this->coupon(['kind' => 'percentage', 'value' => '10', 'offer_ids' => [$offer->id]]), $sellerHeaders)->assertOk();
        $headers = $this->guestCart($offer);
        $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $other->id, 'quantity' => 1], $headers)->assertCreated();
        $data = $this->quoteInput(['coupon_code' => 'seller']);
        $this->putJson($path, $this->coupon(['category_ids' => [999999]]), $sellerHeaders)->assertUnprocessable();
        $this->putJson($path, $this->coupon(['category_ids' => [$other->variant->product->category_id]]), $sellerHeaders)->assertOk();
        $this->postJson('/api/v1/checkout/quote', $data, $headers)->assertUnprocessable();
        $this->putJson($path, $this->coupon(['category_ids' => [$offer->variant->product->category_id], 'offer_ids' => [$offer->id], 'kind' => 'percentage', 'value' => '10']), $sellerHeaders)->assertOk();
        $this->postJson('/api/v1/checkout/quote', $data, $headers)->assertCreated()
            ->assertJsonPath('data.discount_total', '12.55')
            ->assertJsonPath('data.pricing_snapshot.lines.1.discount', '0.00')
            ->assertJsonPath('data.grand_total', '238.45');
        $this->travel(2)->hours();
        $this->postJson('/api/v1/checkout/quote', $data, $headers)->assertUnprocessable();
    }

    public function test_placement_is_gated_and_coupon_usage_and_cart_conversion_are_atomic(): void
    {
        [, , , $offer] = $this->purchasableOffer();
        $market = $this->adminHeaders();
        $this->putJson('/api/v1/admin/checkout-rules/shipping/*', [
            'serviceable' => true, 'charge' => '0', 'gst_rate' => '0', 'gst_mode' => 'exclusive',
        ], $market)->assertOk();
        $this->putJson("/api/v1/admin/checkout-rules/tax/$offer->id", ['hsn' => '1234', 'rate' => '0', 'mode' => 'exclusive'], $market)->assertOk();
        $this->putJson('/api/v1/admin/checkout-rules/coupon/ONLYONE', $this->coupon(['usage_limit' => 1]), $market)->assertOk();
        $first = $this->guestCart($offer);
        $second = $this->guestCart($offer);
        $data = $this->quoteInput(['coupon_code' => 'ONLYONE']);
        $quote = $this->postJson('/api/v1/checkout/quote', $data, $first)->assertCreated();
        $duplicate = $this->postJson('/api/v1/checkout/quote', $data, $first)->assertCreated();
        $competing = $this->postJson('/api/v1/checkout/quote', $data, $second)->assertCreated();
        $payment = ['payment_method' => 'cod'];
        $path = '/api/v1/checkout/'.$quote->json('data.public_id');
        config(['marketplace.cod_enabled' => true]);
        $this->postJson($path.'/place', $payment, $first)->assertServiceUnavailable();
        $this->assertDatabaseCount('coupon_redemptions', 0);
        config(['marketplace.priced_checkout_placement_enabled' => true]);
        $offer->inventory()->update(['quantity_on_hand' => 0]);
        $this->postJson($path.'/place', $payment, $first)->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('coupon_redemptions', 0);
        $offer->inventory()->update(['quantity_on_hand' => 20]);
        $placed = $this->postJson($path.'/place', $payment, $first)->assertCreated();
        $this->withoutVite();
        Notification::fake();
        config(['cache.default' => 'database']);
        $tracking = ['order_number' => $placed->json('data.order_number'), 'email' => $data['email']];
        $this->post('/track/send', ['email' => 'unrelated@example.com'] + $tracking)->assertRedirect('/track');
        Notification::assertNothingSent();
        $this->post('/track/send', $tracking)->assertRedirect('/track');
        $code = null;
        Notification::assertSentOnDemand(EmailOtpNotification::class, function ($notification) use (&$code): bool {
            $code = $notification->otp;

            return true;
        });
        $this->post('/track/verify', ['code' => '000000'])->assertSessionHasErrors('code');
        $link = $this->post('/track/verify', ['code' => $code])->assertRedirect()->headers->get('Location');
        $this->get($link)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')->assertSee($tracking['order_number'])->assertSee('Order history')->assertDontSee($data['email']);
        $this->get($link.'&changed=1')->assertForbidden();
        $this->post('/track/verify', ['code' => $code])->assertForbidden();
        $this->travel(16)->minutes();
        $this->get($link)->assertForbidden();
        $this->travelBack();
        $this->getJson($path, $first)->assertOk()->assertJsonPath('data.guest_email', $data['email']);
        $this->postJson($path.'/place', $payment, $first)->assertConflict();
        $this->postJson('/api/v1/checkout/'.$duplicate->json('data.public_id').'/place', $payment, $first)->assertConflict();
        $this->postJson('/api/v1/checkout/'.$competing->json('data.public_id').'/place', $payment, $second)->assertUnprocessable();
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('coupon_redemptions', 1);
        $this->assertDatabaseHas('inventory_items', ['seller_offer_id' => $offer->id, 'quantity_on_hand' => 19]);
        $this->assertDatabaseHas('stock_movements', ['actor_id' => null, 'movement_type' => 'order_commit', 'quantity_before' => 20, 'quantity_after' => 19]);
    }

    public function test_registered_checkout_rejects_another_customers_billing_address_and_quote(): void
    {
        [$customer, , , $offer] = $this->purchasableOffer();
        $other = User::factory()->create();
        $owned = $customer->addresses()->create($this->address(['state' => 'Gujarat']));
        $foreign = $other->addresses()->create($this->address(['state' => 'Gujarat']));
        $headers = $this->authHeaders($customer);
        $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 1], $headers)->assertCreated();
        $this->postJson('/api/v1/checkout/quote', ['address_id' => $owned->id, 'billing_address_id' => $foreign->id], $headers)->assertNotFound();
        $quote = $this->postJson('/api/v1/checkout/quote', ['address_id' => $owned->id], $headers)->assertCreated();
        $owned->update(['city' => 'Surat']);
        $path = '/api/v1/checkout/'.$quote->json('data.public_id');
        $this->getJson($path, $this->authHeaders($other))->assertNotFound();
        $this->getJson($path, $headers)->assertOk()->assertJsonPath('data.pricing_snapshot.shipping_address.city', 'Ahmedabad');
    }

    public function test_razorpay_retry_and_capture_confirm_one_multi_seller_order(): void
    {
        [, , , $first] = $this->purchasableOffer();
        [, , , $second] = $this->purchasableOffer();
        $headers = $this->guestCart($first);
        $this->guestCart($second, $headers);
        $this->configureRazorpayCheckout($first, $second);
        $quote = $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $headers)->assertCreated();
        $path = '/api/v1/checkout/'.$quote->json('data.public_id');
        $payment = ['id' => 'pay_retry', 'order_id' => 'order_fixture', 'amount' => 25100, 'currency' => 'INR', 'status' => 'authorized', 'method' => 'netbanking'];
        $failed = [...$payment, 'id' => 'pay_failed', 'status' => 'failed'];
        $providerPayment = $payment;

        Http::preventStrayRequests();
        Http::fake([
            'https://api.razorpay.com/v1/orders' => function (Request $request) {
                $this->assertSame('POST', $request->method());
                $this->assertSame(25100, $request['amount']);
                $this->assertSame('INR', $request['currency']);

                return Http::response(['id' => 'order_fixture', ...$request->data()]);
            },
            'https://api.razorpay.com/v1/orders/order_fixture/payments' => Http::sequence()
                ->push(['items' => [$failed]])->push(['items' => [[...$payment, 'status' => 'captured'], $failed]]),
            'https://api.razorpay.com/v1/payments/pay_retry' => function () use (&$providerPayment) {
                return Http::response($providerPayment);
            },
        ]);

        $placement = ['payment_method' => 'online', 'amount' => 1];
        $this->postJson($path.'/place', $placement, ['X-Guest-Cart-Token' => str_repeat('x', 48)])->assertNotFound();
        $this->postJson($path.'/place', $placement, $headers)->assertOk()
            ->assertJsonPath('data.checkout.amount', 25100)->assertJsonPath('data.checkout.key', 'rzp_test_fixture')
            ->assertJsonPath('data.confirmation', null)
            ->assertDontSee('payment-fixture-secret')->assertDontSee('webhook-fixture-secret');
        $this->postJson($path.'/place', $placement, $headers)->assertOk()
            ->assertJsonPath('data.status', 'failed')->assertJsonPath('data.checkout.order_id', 'order_fixture')
            ->assertJsonPath('data.confirmation', null);
        $this->assertDatabaseHas('orders', ['payment_status' => 'pending']);

        $verification = [
            'razorpay_order_id' => 'order_fixture', 'razorpay_payment_id' => 'pay_retry',
            'razorpay_signature' => hash_hmac('sha256', 'order_fixture|pay_retry', 'payment-fixture-secret'),
        ];
        $this->postJson($path.'/payment/verify', [...$verification, 'razorpay_order_id' => 'order_other'], $headers)->assertUnprocessable();
        $this->postJson($path.'/payment/verify', [...$verification, 'razorpay_signature' => str_repeat('0', 64)], $headers)->assertUnprocessable();
        $this->travel(61)->seconds();
        foreach ([['amount' => 25099], ['currency' => 'USD'], ['id' => 'pay_other']] as $mismatch) {
            $providerPayment = [...$payment, ...$mismatch];
            $this->postJson($path.'/payment/verify', $verification, $headers)->assertUnprocessable();
        }
        $providerPayment = $payment;
        $this->postJson($path.'/payment/verify', $verification, $headers)->assertOk()
            ->assertJsonPath('data.status', 'authorized')->assertJsonPath('data.order_number', null)
            ->assertJsonPath('data.confirmation', null);
        $providerPayment = [...$payment, 'status' => 'failed'];
        $this->postJson($path.'/payment/verify', $verification, $headers)->assertOk()->assertJsonPath('data.status', 'authorized');
        $this->assertDatabaseHas('orders', ['payment_status' => 'pending']);

        $confirmed = $this->postJson($path.'/payment/reconcile', [], $headers)->assertOk()
            ->assertJsonPath('data.status', 'captured');
        $this->assertNotEmpty($confirmed->json('data.order_number'));
        $this->postJson($path.'/payment/reconcile', [], $headers)->assertOk()
            ->assertJsonPath('data.order_number', $confirmed->json('data.order_number'))
            ->assertJsonPath('data.status', 'captured');
        $confirmed->assertJsonPath('data.confirmation.order_number', $confirmed->json('data.order_number'))
            ->assertJsonPath('data.confirmation.status', 'confirmed')
            ->assertJsonPath('data.confirmation.payment_status', 'paid')
            ->assertJsonPath('data.confirmation.payment_method', 'netbanking')
            ->assertJsonCount(2, 'data.confirmation.items')
            ->assertJsonPath('data.confirmation.items.0.product_name', 'Cart Product')
            ->assertJsonPath('data.confirmation.items.0.variant_name', 'Standard')
            ->assertJsonPath('data.confirmation.items.0.seller_name', 'Cart Seller')
            ->assertJsonMissingPath('data.confirmation.shipping_address_snapshot');
        $this->getJson('/api/v1/cart', $headers)->assertOk()->assertJsonPath('data.items', []);
        $this->postJson($path.'/payment/reconcile', [], ['X-Guest-Cart-Token' => str_repeat('x', 48)])->assertNotFound();
        $providerPayment = [...$payment, 'status' => 'captured'];
        $this->postJson($path.'/payment/verify', $verification, $headers)->assertOk()
            ->assertJsonPath('data.order_number', $confirmed->json('data.order_number'));
        $this->sendRazorpayEvent('evt_unknown', 'payment.captured', [...$payment, 'order_id' => 'order_unknown'])->assertNotFound();
        $this->sendRazorpayEvent('evt_amount', 'payment.captured', [...$payment, 'amount' => 25101])->assertUnprocessable();
        $this->sendRazorpayEvent('evt_currency', 'payment.captured', [...$payment, 'currency' => 'USD'])->assertUnprocessable();
        $providerPayment = [...$payment, 'status' => 'authorized'];
        $this->sendRazorpayEvent('evt_late', 'payment.authorized', $payment)->assertOk()->assertJsonPath('data.duplicate', false);
        $this->sendRazorpayEvent('evt_late', 'payment.authorized', $payment)->assertOk()->assertJsonPath('data.duplicate', true);
        $this->assertDatabaseHas('payment_intents', ['status' => 'captured', 'provider_payment_id' => 'pay_retry']);
        $groupId = SellerOrder::query()->firstOrFail()->id;
        $this->patchJson('/api/v1/admin/seller-orders/'.$groupId.'/cancellation', [
            'status' => 'cancelled', 'reason' => 'Payment review needed',
        ], $this->adminHeaders())->assertConflict();
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payment_intents', 1);
        $this->assertDatabaseCount('payment_transactions', 2);
        $this->assertDatabaseCount('seller_orders', 2);
        foreach ([$first, $second] as $offer) {
            $this->assertDatabaseHas('seller_orders', ['seller_account_id' => $offer->seller_account_id, 'status' => 'confirmed']);
            $this->assertDatabaseHas('inventory_items', ['seller_offer_id' => $offer->id, 'quantity_on_hand' => 19, 'quantity_reserved' => 0]);
        }
    }

    public function test_captured_receipt_is_private_to_the_authenticated_buyer(): void
    {
        [, , , $offer] = $this->purchasableOffer();
        $this->configureRazorpayCheckout($offer);
        $buyer = User::factory()->create();
        $headers = ['Authorization' => 'Bearer '.$buyer->createToken('checkout')->plainTextToken];
        $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 1], $headers)->assertCreated();
        $quote = $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $headers)->assertCreated();
        $path = '/api/v1/checkout/'.$quote->json('data.public_id');
        Http::preventStrayRequests();
        Http::fake([
            'https://api.razorpay.com/v1/payments/pay_buyer/refund' => Http::response(['id' => 'rfnd_test', 'amount' => 12550, 'currency' => 'INR', 'status' => 'pending', 'payment_id' => 'pay_buyer']),
            'https://api.razorpay.com/v1/refunds/rfnd_test' => Http::response(['id' => 'rfnd_test', 'payment_id' => 'pay_buyer', 'amount' => 12550, 'currency' => 'INR', 'status' => 'processed']),
            'https://api.razorpay.com/v1/refunds/rfnd_wrong' => Http::response(['id' => 'rfnd_wrong', 'payment_id' => 'pay_buyer', 'amount' => 12551, 'currency' => 'INR', 'status' => 'processed']),
            'https://api.razorpay.com/v1/orders' => fn (Request $request) => Http::response(['id' => 'order_buyer', ...$request->data()]),
            'https://api.razorpay.com/v1/payments/pay_buyer' => Http::response([
                'id' => 'pay_buyer', 'order_id' => 'order_buyer', 'amount' => 12550,
                'currency' => 'INR', 'status' => 'captured', 'method' => 'upi',
            ]),
        ]);
        $this->postJson($path.'/place', ['payment_method' => 'online'], $headers)->assertOk();

        $this->postJson($path.'/payment/verify', [
            'razorpay_order_id' => 'order_buyer', 'razorpay_payment_id' => 'pay_buyer',
            'razorpay_signature' => hash_hmac('sha256', 'order_buyer|pay_buyer', 'payment-fixture-secret'),
        ], $headers)->assertOk()->assertJsonPath('data.confirmation.payment_method', 'upi')
            ->assertJsonPath('data.confirmation.items.0.quantity', 1)->assertJsonPath('data.checkout', null);
        $this->getJson('/api/v1/cart', $headers)->assertOk()->assertJsonPath('data.items', []);
        $this->postJson($path.'/payment/reconcile', [], [
            'Authorization' => 'Bearer '.User::factory()->create()->createToken('other')->plainTextToken,
        ])->assertNotFound();
        $id = SellerOrder::query()->sole()->id;
        $reason = ['reason' => 'Changed plans'];
        $this->postJson('/api/v1/seller-orders/'.$id.'/cancellation', $reason, $headers)->assertCreated();
        $this->patchJson('/api/v1/admin/seller-orders/'.$id.'/cancellation', ['status' => 'cancelled'] + $reason, $this->adminHeaders())->assertOk();
        $this->assertDatabaseHas('order_adjustments', ['seller_order_id' => $id, 'amount_minor' => 12550, 'status' => 'refund_pending']);
        $this->assertDatabaseHas('orders', ['status' => 'cancelled', 'payment_status' => 'paid']);
        $this->assertDatabaseHas('inventory_items', ['seller_offer_id' => $offer->id, 'quantity_on_hand' => 20]);
        $admin = $this->adminHeaders();
        $adjust = '/api/v1/adjustments/'.$this->getJson('/api/v1/adjustments', $admin)->assertOk()->json('data.requests.data.0.id');
        $this->patchJson($adjust, ['status' => 'approved'] + $reason, $admin)->assertOk();
        $this->patchJson($adjust, ['status' => 'refunded', 'reference' => 'rfnd_wrong'] + $reason, $admin)->assertConflict();
        $this->postJson($adjust.'/test-refund', [], $admin)->assertStatus(503);
        config(['razorpay.submit_test_refunds' => true]);
        $this->postJson($adjust.'/test-refund', [], $headers)->assertForbidden();
        $this->postJson($adjust.'/test-refund', [], $admin)->assertCreated()->assertJsonPath('data.status', 'pending');
        $this->postJson($adjust.'/test-refund', [], $admin)->assertConflict();
        $key = DB::table('refund_submissions')->value('request_key');
        Http::assertSent(fn (Request $r): bool => $r->hasHeader('X-Refund-Idempotency', $key) && $r['amount'] === 12550 && $r['receipt'] === $key);
        $this->patchJson($adjust, ['status' => 'refunded', 'reference' => 'rfnd_test'] + $reason, $admin)->assertOk();
        $this->assertDatabaseHas('refund_submissions', ['status' => 'reconciled']);
        $this->patchJson($adjust, ['status' => 'refunded', 'reference' => 'rfnd_test'] + $reason, $admin)->assertConflict();
        $this->assertDatabaseHas('orders', ['payment_status' => 'refunded']);
        $this->assertDatabaseHas('payment_transactions', ['transaction_type' => 'refund', 'amount' => 125.50, 'status' => 'processed']);
    }

    public function test_seller_dashboard_queries_are_bounded_and_private_as_orders_grow(): void
    {
        [$owner,$seller,,$offer] = $this->purchasableOffer();
        $this->configureRazorpayCheckout($offer);
        config(['marketplace.priced_checkout_placement_enabled' => true, 'marketplace.cod_enabled' => true, 'razorpay.enabled' => false]);
        $buyer = $this->authHeaders(User::factory()->create());
        $staff = $this->authHeaders($owner);
        $path = "/api/v1/seller/accounts/$seller->id/portal";
        $counts = [];
        for ($i = 1; $i <= 6; $i++) {
            $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 1], $buyer)->assertCreated();
            $quote = $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $buyer)->assertCreated();
            $this->postJson('/api/v1/checkout/'.$quote->json('data.public_id').'/place', ['payment_method' => 'cod'], $buyer)->assertCreated();
            if ($i === 1 || $i === 6) {
                DB::flushQueryLog();
                DB::enableQueryLog();
                $response = $this->getJson($path, $staff)->assertOk()->assertJsonPath('data.counts.confirmed', $i);
                $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
                $counts[] = count(DB::getQueryLog());
                DB::disableQueryLog();
            }
        }
        $this->assertLessThanOrEqual($counts[0] + 1, $counts[1]);
    }

    public function test_invoice_history_accepts_verified_null_fallback_and_blocks_conflicting_snapshots(): void
    {
        [,,,$offer] = $this->purchasableOffer();
        $this->configureRazorpayCheckout($offer);
        config(['marketplace.priced_checkout_placement_enabled' => true, 'marketplace.cod_enabled' => true, 'razorpay.enabled' => false]);
        $buyer = $this->authHeaders(User::factory()->create());
        $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 1], $buyer)->assertCreated();
        $quote = $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $buyer)->assertCreated();
        $this->postJson('/api/v1/checkout/'.$quote->json('data.public_id').'/place', ['payment_method' => 'cod'], $buyer)->assertCreated();
        $order = Order::with('sellerOrders.items')->sole();
        $item = $order->sellerOrders->first()->items->first();
        $pricing = app(HistoricalPricing::class);
        $verified = $pricing->groups($order)->all();
        $snapshot = $item->tax_snapshot;
        $this->assertIsArray($snapshot);
        $item->tax_snapshot = null;
        $this->assertSame($verified, $pricing->groups($order)->all());
        $this->artisan('marketplace:invoice-review')->expectsOutputToContain('Orders checked 1, mapped NULL items 0, invalid pricing 0');
        $item->tax_snapshot = ['seller_account_id' => 0] + $snapshot;
        $this->expectException(HttpException::class);
        $pricing->groups($order);
    }

    public function test_split_packing_rejects_excess_units_and_early_dispatch(): void
    {
        [$owner,$seller,,$offer] = $this->purchasableOffer();
        $this->configureRazorpayCheckout($offer);
        config(['marketplace.priced_checkout_placement_enabled' => true, 'marketplace.cod_enabled' => true, 'razorpay.enabled' => false]);
        $buyer = $this->authHeaders(User::factory()->create());
        $staff = $this->authHeaders($owner);
        $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 3], $buyer)->assertCreated();
        $quote = $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $buyer)->assertCreated();
        $group = $this->postJson('/api/v1/checkout/'.$quote->json('data.public_id').'/place', ['payment_method' => 'cod'], $buyer)->assertCreated()->json('data.seller_orders.0');
        $item = $group['items'][0]['id'];
        $path = '/api/v1/seller/accounts/'.$seller->id.'/orders/'.$group['id'];
        foreach (['accepted', 'processing', 'packed'] as $status) {
            $this->patchJson($path.'/status', compact('status'), $staff)->assertOk();
        }
        config(['marketplace.couriers.local' => 'https://courier.example.test/track/{tracking}']);
        $parcel = ['carrier_name' => 'Local', 'tracking_number' => 'AAA'];
        $this->postJson($path.'/shipments', ['quantities' => [99999 => 1]] + $parcel, $staff)->assertUnprocessable();
        $this->postJson($path.'/shipments', ['quantities' => [$item => 1]] + $parcel, $staff)->assertCreated()->assertJsonPath('data.tracking_url', 'https://courier.example.test/track/AAA');
        $this->patchJson($path.'/status', ['status' => 'shipped'], $staff)->assertConflict();
        $this->postJson($path.'/shipments', $parcel, $staff)->assertConflict();
        $id = DB::table('shipments')->value('id');
        $dispatch = $path.'/shipments/'.$id.'/dispatch';
        $this->patchJson($dispatch, [], $buyer)->assertNotFound();
        $this->patchJson($path.'/shipments/99999/dispatch', [], $staff)->assertNotFound();
        $this->patchJson($dispatch, [], $staff)->assertOk()->assertJsonPath('data.status', 'in_transit')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->patchJson($dispatch, [], $staff)->assertConflict();
        $sent = DB::table('shipments')->where('id', $id)->value('shipped_at');
        $this->travel(2)->minutes();
        $parcel['tracking_number'] = 'BBB';
        $this->postJson($path.'/shipments', ['quantities' => [$item => 3]] + $parcel, $staff)->assertUnprocessable();
        $this->postJson($path.'/shipments', $parcel, $staff)->assertCreated()->assertJsonPath('data.items.0.quantity', 2);
        $this->patchJson($path.'/status', ['status' => 'shipped'], $staff)->assertOk();
        $this->assertDatabaseCount('shipments', 2);
        $this->assertDatabaseHas('shipments', ['id' => $id, 'shipped_at' => $sent, 'status' => 'in_transit']);
        $this->assertDatabaseHas('marketplace_audits', ['actor_id' => $owner->id, 'action' => 'api.v1.seller.orders.shipments.dispatch', 'method' => 'PATCH']);
        $viewer = User::factory()->create();
        $seller->users()->attach($viewer->id, ['membership_role' => 'staff', 'status' => 'active', 'permissions' => json_encode(['orders.view'])]);
        $headers = $this->authHeaders($viewer);
        $base = '/api/v1/seller/accounts/'.$seller->id;
        $this->getJson($base.'/orders', $headers)->assertOk()->assertJsonMissingPath('data.data.0.order.shipping_address_snapshot')->assertDontSee('Checkout Customer');
        $this->getJson($base.'/portal', $headers)->assertOk()->assertJsonMissingPath('data.orders.data.0.destination')->assertJsonMissingPath('data.sales');
        $this->patchJson($dispatch, [], $headers)->assertForbidden();
        $this->patchJson($path.'/status', ['status' => 'delivered'], $headers)->assertForbidden();
        $this->getJson('/api/v1/seller/accounts/'.$seller->id.'/portal', $staff)->assertOk()->assertJsonPath('data.orders.data.0.items.0.unpacked', 0)->assertJsonPath('data.orders.data.0.destination.recipient_name', 'Checkout Customer')->assertJsonPath('data.orders.data.0.timeline.3.to_status', 'parcel_shipped')->assertJsonPath('data.orders.data.0.timeline.4.to_status', 'shipped');
    }

    public function test_delivered_quantity_constrains_returns_and_seller_inspection(): void
    {
        Http::preventStrayRequests();
        [$owner,$seller,$product,$offer] = $this->purchasableOffer();
        $this->configureRazorpayCheckout($offer);
        config(['marketplace.priced_checkout_placement_enabled' => true, 'marketplace.cod_enabled' => true, 'razorpay.enabled' => false, 'marketplace.returns.categories.'.$product->category_id => 7]);
        $buyer = $this->authHeaders(User::factory()->create());
        $staff = $this->authHeaders($owner);
        $financeAdmin = $this->adminHeaders();
        $rule = ['seller_account_id' => $seller->id, 'rate_bps' => 1000, 'hold_days' => 1];
        $this->postJson('/api/v1/admin/commissions', $rule, $staff)->assertForbidden();
        $this->postJson('/api/v1/admin/commissions', $rule, $financeAdmin)->assertCreated();
        $other = $this->adminHeaders('seller_owner');
        $admin = $this->adminHeaders();
        $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 3], $buyer)->assertCreated();
        $quote = $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $buyer)->assertCreated();
        $receipt = $this->postJson('/api/v1/checkout/'.$quote->json('data.public_id').'/place', ['payment_method' => 'cod'], $buyer)->assertCreated();
        $group = $receipt->json('data.seller_orders.0');
        $item = $group['items'][0]['id'];
        $path = '/api/v1/seller/accounts/'.$seller->id.'/orders/'.$group['id'];
        $return = '/api/v1/order-items/'.$item.'/returns';
        $reason = ['reason' => 'Defect'];
        $reviewUrl = '/api/v1/products/'.$product->id.'/review';
        $rating = ['rating' => 4, 'body' => 'Delivered safely'];
        $this->postJson($reviewUrl, $rating, $buyer)->assertForbidden();
        $this->postJson($return, ['quantity' => 1] + $reason, $buyer)->assertConflict();
        $this->postJson('/api/v1/seller-orders/'.$group['id'].'/cancellation', ['quantities' => [$item => 1]] + $reason, $buyer)->assertCreated();
        foreach (['cancelled', 'accepted', 'processing', 'packed'] as $status) {
            $this->patchJson($path.'/status', compact('status') + $reason, $staff)->assertOk();
        }
        $this->postJson($path.'/shipments', ['carrier_name' => 'Test', 'tracking_number' => 'ABC'], $staff)->assertCreated()->assertJsonPath('data.items.0.quantity', 2);
        foreach (['shipped', 'delivered'] as $status) {
            $this->patchJson($path.'/status', compact('status'), $staff)->assertOk();
        }
        $this->getJson('/api/v1/orders/'.$receipt->json('data.id'), $buyer)->assertOk()->assertJsonPath('data.seller_orders.0.items.0.returnable_quantity', 2);
        $this->postJson($reviewUrl, ['rating' => 6] + $rating, $buyer)->assertUnprocessable();
        $this->postJson($reviewUrl, $rating, $buyer)->assertCreated();
        $this->postJson($reviewUrl, $rating, $buyer)->assertConflict();
        $this->putJson($reviewUrl, $rating, $other)->assertForbidden();
        $this->getJson('/api/v1/admin/reviews', $staff)->assertForbidden();
        $moderate = '/api/v1/admin/reviews/'.$this->getJson('/api/v1/admin/reviews', $admin)->assertOk()->json('data.data.0.id');
        $this->patchJson($moderate, ['status' => 'approved'], $admin)->assertOk();
        $this->withoutVite();
        $this->get('/products/'.$product->slug)->assertOk()->assertSee('Delivered safely')->assertSee('4.0 / 5');
        $this->putJson($reviewUrl, ['body' => 'Edited review'] + $rating, $buyer)->assertOk();
        $this->get('/products/'.$product->slug)->assertOk()->assertDontSee('Edited review');
        $this->patchJson($moderate, ['status' => 'rejected'], $admin)->assertUnprocessable();
        $this->postJson($return, ['quantity' => 1] + $reason, $other)->assertNotFound();
        config(['marketplace.returns.products.'.$product->id => 0]);
        $this->postJson($return, ['quantity' => 1] + $reason, $buyer)->assertConflict();
        config(['marketplace.returns.products.'.$product->id => 2]);
        $this->postJson($return, ['quantity' => 3] + $reason, $buyer)->assertUnprocessable();
        $this->postJson($return, ['quantity' => 1, 'evidence' => UploadedFile::fake()->create('bad.txt')] + $reason, $buyer)->assertUnprocessable();
        Storage::fake('local');
        $id = $this->postJson($return, ['quantity' => 1, 'evidence' => UploadedFile::fake()->image('proof.jpg')] + $reason, $buyer)->assertCreated()->json('data.id');
        $proof = "/api/v1/adjustments/$id/evidence";
        foreach ([$buyer, $staff, $admin] as $allowed) {
            $this->getJson($proof, $allowed)->assertOk()->assertDownload()->assertHeader('X-Content-Type-Options', 'nosniff');
        }
        $this->getJson($proof, $other)->assertNotFound();
        $this->postJson($return, ['quantity' => 1] + $reason, $buyer)->assertConflict();
        $review = '/api/v1/adjustments/'.$id;
        $this->patchJson($review, ['status' => 'accepted'] + $reason, $other)->assertNotFound();
        foreach (['accepted', 'received', 'refund_pending'] as $status) {
            $this->patchJson($review, compact('status') + $reason + ['restock' => true], $staff)->assertOk();
        }
        $this->patchJson($review, ['status' => 'refund_pending', 'restock' => true] + $reason, $staff)->assertConflict();
        $this->assertDatabaseHas('inventory_items', ['seller_offer_id' => $offer->id, 'quantity_on_hand' => 19]);
        $this->patchJson($review, ['status' => 'approved'] + $reason, $staff)->assertForbidden();
        $this->patchJson($review, ['status' => 'approved'] + $reason, $admin)->assertConflict();
        config(['marketplace.cod.refunds' => 'manual']);
        $collection = '/api/v1/admin/seller-orders/'.$group['id'].'/collection';
        $record = ['reference' => 'COD-001', 'amount' => '251.00'];
        $this->postJson($collection, $record, $staff)->assertForbidden();
        $this->postJson($collection, ['amount' => '376.50'] + $record, $admin)->assertConflict();
        $this->getJson('/api/v1/seller/accounts/'.$seller->id.'/finance', $staff)->assertOk()->assertJsonPath('data.issues.0.reason', 'Payment or refund mismatch');
        $this->postJson($collection, $record, $admin)->assertCreated();
        $this->postJson($collection, $record, $admin)->assertUnprocessable();
        $this->patchJson($review, ['status' => 'approved'] + $reason, $admin)->assertOk();
        $this->patchJson($review, ['status' => 'refunded', 'reference' => 'COD-RETURN-1'] + $reason, $admin)->assertOk();
        $this->assertDatabaseHas('cod_collections', ['amount_minor' => 25100]);
        $base = '/api/v1/seller/accounts/'.$seller->id;
        $this->postJson('/api/v1/admin/commissions', ['rate_bps' => 2000] + $rule, $financeAdmin)->assertCreated();
        $this->getJson($base.'/portal', $staff)->assertOk()->assertJsonPath('data.sales.net', 11295)->assertJsonPath('data.sales.commission', 1255)->assertJsonPath('data.returned_orders', 1)->assertJsonMissingPath('data.orders.data.0.destination');
        $this->getJson($base.'/finance', $other)->assertNotFound();
        $this->getJson($base.'/finance', $staff)->assertOk()->assertJsonPath('data.balance.pending', 11295)->assertJsonPath('data.balance.commission', 1255);
        config(['marketplace.onboarding.document' => false, 'marketplace.onboarding.gst' => false]);
        $profile = $this->postJson($base.'/profile', ['display_name' => 'Store', 'contact_email' => 'test@example.test', 'contact_mobile' => '9999999999', 'address' => 'Test', 'bank_account' => '12345678', 'holder' => 'Synthetic Seller', 'ifsc' => 'TEST0123456'], $staff)->assertCreated()->json('data.id');
        $this->patchJson('/api/v1/admin/seller-profiles/'.$profile, ['status' => 'approved'], $financeAdmin)->assertOk();
        $payout = ['amount_minor' => 11295, 'request_key' => (string) Str::uuid()];
        $this->postJson($base.'/payouts', $payout, $staff)->assertConflict();
        $this->travel(2)->days();
        $payoutId = $this->postJson($base.'/payouts', $payout, $staff)->assertCreated()->json('data.id');
        $this->postJson($base.'/payouts', $payout, $staff)->assertConflict();
        $this->getJson($base.'/finance', $staff)->assertOk()->assertJsonPath('data.balance.available', 0);
        $this->patchJson('/api/v1/admin/payouts/'.$payoutId, ['status' => 'approved'] + $reason, $staff)->assertForbidden();
        $this->patchJson('/api/v1/admin/payouts/'.$payoutId, ['status' => 'approved'] + $reason, $financeAdmin)->assertOk();
        $instruction = "/api/v1/admin/payouts/$payoutId/instructions";
        $this->getJson($instruction, $staff)->assertForbidden();
        foreach ([1, 2] as $attempt) {
            $this->getJson($instruction, $financeAdmin)->assertOk()->assertJsonPath('data.reference', $payout['request_key'])->assertJsonPath('data.profile_id', $profile)->assertJsonPath('data.amount_minor', 11295)->assertDontSee('12345678');
        }
        $this->assertDatabaseCount('payout_events', 2);
        $this->getJson('/api/v1/admin/audits', $staff)->assertForbidden();
        $this->getJson('/api/v1/admin/audits', $admin)->assertOk()->assertJsonFragment(['transition' => 'refunded'])->assertDontSee('COD-RETURN-1')->assertDontSee('Defect');
        $this->travel(3)->days();
        $this->postJson($return, ['quantity' => 1] + $reason, $buyer)->assertConflict();
        Http::assertNothingSent();
    }

    public function test_razorpay_pending_checkout_expires_without_a_charge(): void
    {
        [$customer, , , $offer] = $this->purchasableOffer();
        $this->configureRazorpayCheckout($offer);
        $headers = $this->authHeaders($customer);
        $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 1], $headers)->assertCreated();
        $quote = $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $headers)->assertCreated();
        $path = '/api/v1/checkout/'.$quote->json('data.public_id');
        Http::preventStrayRequests();
        $gatewayOrder = null;
        $failed = ['id' => 'pay_abandoned', 'order_id' => 'order_fixture', 'amount' => 12550, 'currency' => 'INR', 'status' => 'failed'];
        Http::fake([
            'https://api.razorpay.com/v1/payments/pay_abandoned' => Http::response($failed),
            'https://api.razorpay.com/v1/orders*' => function (Request $request) use (&$gatewayOrder) {
                if ($request->method() === 'POST') {
                    $this->assertNull($gatewayOrder);
                    $gatewayOrder = ['id' => 'order_fixture', ...$request->data()];

                    return Http::failedConnection();
                }
                if (str_contains($request->url(), '/payments')) {
                    return Http::response(['items' => []]);
                }
                $this->assertStringContainsString('receipt='.$gatewayOrder['receipt'], $request->url());

                return Http::response(['items' => [$gatewayOrder]]);
            },
        ]);
        config(['razorpay.mode' => 'live']);
        $this->postJson($path.'/place', ['payment_method' => 'online'], $headers)->assertServiceUnavailable();
        Http::assertNothingSent();
        config(['razorpay.mode' => 'test']);
        $this->postJson($path.'/place', ['payment_method' => 'online'], $headers)->assertServiceUnavailable();
        $this->assertDatabaseHas('payment_intents', ['status' => 'created', 'provider_reference' => null]);
        $this->postJson($path.'/place', ['payment_method' => 'online'], $headers)->assertOk()
            ->assertJsonPath('data.status', 'pending')->assertJsonPath('data.checkout.order_id', 'order_fixture');
        $this->sendRazorpayEvent('evt_failed', 'payment.failed', $failed)->assertOk()->assertJsonPath('data.duplicate', false);
        $this->assertDatabaseHas('payment_intents', ['status' => 'failed', 'provider_payment_id' => 'pay_abandoned']);
        $this->travelTo(now()->parse($quote->json('data.expires_at'))->addSecond());
        $this->postJson($path.'/payment/reconcile', [], $headers)->assertOk()
            ->assertJsonPath('data.status', 'expired')->assertJsonPath('data.checkout', null);
        $this->assertDatabaseHas('inventory_items', ['seller_offer_id' => $offer->id, 'quantity_on_hand' => 20, 'quantity_reserved' => 0]);
        $this->assertDatabaseMissing('orders', ['payment_status' => 'paid']);
    }

    private function configureRazorpayCheckout(SellerOffer ...$offers): void
    {
        config([
            'razorpay.enabled' => true, 'razorpay.mode' => 'test',
            'razorpay.key_id' => 'rzp_test_fixture', 'razorpay.key_secret' => 'payment-fixture-secret',
            'razorpay.webhook_secret' => 'webhook-fixture-secret',
        ]);
        $market = $this->adminHeaders();
        $this->putJson('/api/v1/admin/checkout-rules/shipping/*', [
            'serviceable' => true, 'charge' => '0', 'gst_rate' => '0', 'gst_mode' => 'exclusive',
        ], $market)->assertOk();
        foreach ($offers as $offer) {
            $this->putJson("/api/v1/admin/checkout-rules/tax/$offer->id", ['hsn' => '1234', 'rate' => '0', 'mode' => 'exclusive'], $market)->assertOk();
        }
    }

    public function test_cod_requires_every_seller_and_does_not_create_a_prepaid_payment(): void
    {
        [, , , $first] = $this->purchasableOffer();
        [, , , $second] = $this->purchasableOffer();
        $headers = $this->guestCart($first);
        $this->guestCart($second, $headers);
        $this->configureRazorpayCheckout($first, $second);
        Http::preventStrayRequests();
        config(['marketplace.priced_checkout_placement_enabled' => true, 'marketplace.cod_enabled' => false]);
        $quote = $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $headers)->assertCreated()
            ->assertJsonPath('data.payment_methods', ['online']);
        $path = '/api/v1/checkout/'.$quote->json('data.public_id').'/place';
        $input = ['payment_method' => 'cod'];
        $this->postJson($path, $input, $headers)->assertUnprocessable();
        config([
            'marketplace.cod_enabled' => true,
            'marketplace.cod' => [
                'multi_seller' => true, 'sellers' => [$first->seller_account_id, $second->seller_account_id],
                'pins' => ['380001'], 'minimum' => 25100, 'maximum' => 25100,
            ],
        ]);
        foreach ([
            'multi_seller' => false,
            'sellers' => [$first->seller_account_id],
            'pins' => ['400001'],
            'minimum' => 25101,
            'maximum' => 25099,
        ] as $rule => $denied) {
            $allowed = config('marketplace.cod.'.$rule);
            config(['marketplace.cod.'.$rule => $denied]);
            $this->postJson($path, $input, $headers)->assertUnprocessable();
            config(['marketplace.cod.'.$rule => $allowed]);
        }
        $this->postJson($path, $input, $headers)->assertCreated()->assertJsonPath('data.payment_status', 'pending')
            ->assertJsonPath('data.payment_method', 'cod');
        $this->assertDatabaseCount('seller_orders', 2);
        $this->assertDatabaseCount('payment_intents', 0);
        Http::assertNothingSent();
    }

    public function test_demo_rules_and_capped_discount_support_registered_multi_seller_cod(): void
    {
        Http::preventStrayRequests();
        config(['marketplace.priced_checkout_placement_enabled' => true, 'marketplace.cod_enabled' => true]);
        config(['razorpay.enabled' => false]);
        $buyer = $this->authHeaders(User::factory()->create());
        $admin = $this->adminHeaders();
        foreach ([1, 2] as $number) {
            [, $seller, $product, $offer] = $this->purchasableOffer();
            $seller->update(['slug' => "demo-qa-seller-$number"]);
            $product->update(['slug' => "demo-qa-product-$number"]);
            $offer->update(['seller_sku' => "DEMO-QA-$number-1"]);
            $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 3 - $number], $buyer)->assertCreated();
        }
        $this->seed(DemoCheckoutSeeder::class);
        $this->seed(DemoCheckoutSeeder::class);
        $this->assertDatabaseCount('checkout_rules', 14);
        $path = '/api/v1/admin/checkout-rules/coupon/CAP';
        $coupon = $this->coupon(['kind' => 'percentage', 'value' => '20', 'minimum' => '376.50', 'registered_only' => true, 'customer_limit' => 1]);
        $this->putJson($path, $coupon + ['maximum_discount' => '0'], $admin)->assertUnprocessable();
        $this->putJson($path, $coupon + ['maximum_discount' => '30'], $admin)->assertOk();
        $input = ['shipping' => $this->address(), 'coupon_code' => 'cap'];
        $this->postJson('/api/v1/checkout/quote', $this->quoteInput(['coupon_code' => 'CAP']), $this->guestCart($offer))->assertUnprocessable();
        $this->postJson('/api/v1/checkout/quote', ['shipping' => $this->address(['state' => '27', 'postal_code' => '400001']), 'coupon_code' => 'cap'], $buyer)->assertCreated()
            ->assertJsonPath('data.pricing_snapshot.gst.igst', '62.64')->assertJsonPath('data.pricing_snapshot.gst.cgst', '0.00');
        $this->postJson('/api/v1/checkout/quote', ['shipping' => $this->address(['postal_code' => '380002'])], $buyer)->assertCreated()
            ->assertJsonPath('data.pricing_snapshot.rules_pending', ['shipping'])->assertJsonPath('data.payment_methods', []);
        $quote = $this->postJson('/api/v1/checkout/quote', $input, $buyer)->assertCreated()
            ->assertJsonPath('data.pricing_snapshot.lines.0.discount', '20.00')
            ->assertJsonPath('data.pricing_snapshot.lines.1.discount', '10.00')
            ->assertJsonPath('data.pricing_snapshot.shipping_total', '55.00')
            ->assertJsonPath('data.pricing_snapshot.tax_total', '55.44')
            ->assertJsonPath('data.pricing_snapshot.grand_total', '432.19')
            ->assertJsonPath('data.payment_methods', ['cod']);
        $place = '/api/v1/checkout/'.$quote->json('data.public_id').'/place';
        $payment = ['payment_method' => 'cod'];
        config(['marketplace.cod.excluded_offers' => [$offer->id]]);
        $this->postJson('/api/v1/checkout/quote', $input, $buyer)->assertCreated()->assertJsonPath('data.payment_methods', []);
        $this->postJson($place, $payment, $buyer)->assertUnprocessable();
        config(['marketplace.cod.excluded_offers' => []]);
        $receipt = $this->postJson($place, $payment, $buyer)->assertCreated()->assertJsonPath('data.payment_status', 'pending')->assertJsonCount(2, 'data.seller_orders');
        $search = '/api/v1/orders?q='.rawurlencode($receipt->json('data.seller_orders.0.items.0.product_name'));
        $this->getJson($search.'&status=confirmed', $buyer)->assertOk()->assertJsonPath('data.total', 1);
        $this->getJson($search.'&status=cancelled', $buyer)->assertOk()->assertJsonPath('data.total', 0);
        $this->getJson('/api/v1/orders?q=%25', $buyer)->assertOk()->assertJsonPath('data.total', 0);
        $this->getJson('/api/v1/orders?q[]=invalid', $buyer)->assertUnprocessable();
        $other = $this->authHeaders(User::factory()->create());
        $this->getJson($search, $other)->assertOk()->assertJsonPath('data.total', 0);
        $this->getJson('/api/v1/orders/'.$receipt->json('data.id'), $other)->assertNotFound();
        $this->postJson($place, $payment, $buyer)->assertConflict();
        $this->assertDatabaseCount('coupon_redemptions', 1);
        $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 3], $buyer)->assertCreated();
        $this->postJson('/api/v1/checkout/quote', $input, $buyer)->assertUnprocessable()->assertJsonPath('error.fields.coupon_code.0', 'You have reached the usage limit for this coupon.');
        $this->assertDatabaseCount('order_items', 2);
        $this->assertDatabaseHas('inventory_items', ['quantity_on_hand' => 18, 'quantity_reserved' => 0]);
        $this->assertDatabaseHas('inventory_items', ['quantity_on_hand' => 19, 'quantity_reserved' => 0]);
        $this->assertDatabaseCount('payment_intents', 0);
        $line = collect($receipt->json('data.seller_orders'))->pluck('items')->collapse()->firstWhere('seller_offer_id', $offer->id);
        $reorder = '/api/v1/order-items/'.$line['id'].'/reorder';
        $this->postJson($reorder, ['quantity' => 1], $other)->assertNotFound();
        $this->postJson($reorder, ['quantity' => 0], $buyer)->assertUnprocessable();
        $this->postJson($reorder, ['quantity' => 18], $buyer)->assertUnprocessable();
        $offer->update(['price' => '175.25']);
        $this->postJson($reorder, ['quantity' => 1, 'seller_offer_id' => 999999], $buyer)
            ->assertCreated()->assertJsonPath('data.quantity', 4)->assertJsonPath('data.offer.price', '175.25');
        $offer->inventory()->update(['quantity_on_hand' => 0]);
        $this->postJson($reorder, ['quantity' => 1], $buyer)->assertUnprocessable();
        $offer->inventory()->update(['quantity_on_hand' => 19]);
        $path = '/seller-orders/'.$line['seller_order_id'].'/cancellation';
        $this->getJson('/api/v1/orders/'.$receipt->json('data.id'), $buyer)
            ->assertOk()->assertJsonPath('data.seller_orders.0.can_cancel', true);
        $cancel = '/api/v1'.$path;
        $review = '/api/v1/admin'.$path;
        $reason = ['reason' => 'Ordered by mistake'];
        $admin = $this->adminHeaders();
        $this->postJson($cancel, $reason, $other)->assertNotFound();
        $this->postJson($cancel, [], $buyer)->assertUnprocessable();
        config(['marketplace.cancellation_statuses' => []]);
        $this->postJson($cancel, $reason, $buyer)->assertConflict();
        config(['marketplace.cancellation_statuses' => ['confirmed']]);
        $this->postJson($cancel, $reason, $buyer)->assertCreated();
        $this->postJson($cancel, $reason, $buyer)->assertConflict();
        $owner = $this->authHeaders($offer->sellerAccount->users()->firstOrFail());
        $outsider = $this->adminHeaders('seller_owner');
        $this->getJson('/api/v1/cancellations', $buyer)->assertForbidden();
        $this->getJson('/api/v1/cancellations', $owner)->assertOk()->assertJsonPath('data.requests.data.0.reason', $reason['reason'])
            ->assertJsonMissingPath('data.requests.data.0.order');
        $this->getJson('/api/v1/cancellations', $outsider)->assertOk()->assertJsonPath('data.requests.total', 0);
        $this->getJson('/api/v1/cancellations', $admin)->assertOk()->assertJsonPath('data.requests.total', 1);
        $sellerPath = '/api/v1/seller/accounts/'.$offer->seller_account_id.'/orders/'.$line['seller_order_id'].'/status';
        $this->patchJson($sellerPath, ['status' => 'cancelled'], $outsider)->assertNotFound();
        $this->patchJson($sellerPath, ['status' => 'accepted'], $owner)->assertConflict();
        $this->patchJson($review, ['status' => 'cancelled'] + $reason, $buyer)->assertForbidden();
        $this->patchJson($sellerPath, ['status' => 'declined', 'reason' => 'Please confirm'], $owner)
            ->assertOk()->assertJsonPath('data.status', 'confirmed');
        $this->postJson($cancel, $reason, $buyer)->assertCreated();
        $this->patchJson($review, ['status' => 'cancelled'] + $reason, $admin)
            ->assertOk()->assertJsonPath('data.status', 'cancelled')->assertJsonMissingPath('data.order');
        $this->patchJson($review, ['status' => 'cancelled'] + $reason, $admin)->assertConflict();
        $this->assertSame(20, (int) $offer->inventory()->value('quantity_on_hand'));
        $first = collect($receipt->json('data.seller_orders'))->pluck('items')->collapse()->firstWhere('quantity', 2);
        $detail = '/api/v1/orders/'.$receipt->json('data.id');
        $start = $this->getJson($detail, $buyer)->assertOk()->assertJsonPath('data.grand_total', fn ($amount): bool => (string) $amount === $receipt->json('data.grand_total'))->json('data.collection_due');
        $partial = '/seller-orders/'.$first['seller_order_id'].'/cancellation';
        $requestPath = '/api/v1'.$partial;
        $reviewPath = '/api/v1/admin'.$partial;
        foreach ([[$line['id'] => 1], [$first['id'] => 3], [$first['id'] => 0]] as $invalid) {
            $this->postJson($requestPath, $reason + ['quantities' => $invalid], $buyer)->assertUnprocessable();
        }
        $one = $reason + ['quantities' => [$first['id'] => 1]];
        $this->postJson($requestPath, $one, $buyer)->assertCreated();
        $this->getJson($detail, $buyer)->assertJsonPath('data.collection_due', $start);
        $this->patchJson($reviewPath, ['status' => 'cancelled'] + $reason, $admin)->assertOk()->assertJsonPath('data.status', 'confirmed');
        $this->assertDatabaseHas('inventory_items', ['seller_offer_id' => $first['seller_offer_id'], 'quantity_on_hand' => 19]);
        $this->patchJson($reviewPath, ['status' => 'cancelled'] + $reason, $admin)->assertConflict();
        $this->assertDatabaseHas('order_adjustments', ['seller_order_id' => $first['seller_order_id'], 'shipping_minor' => 0, 'status' => 'adjusted']);
        $this->postJson($requestPath, $one, $buyer)->assertCreated();
        $this->patchJson($reviewPath, ['status' => 'cancelled'] + $reason, $admin)->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->getJson($detail, $buyer)->assertJsonPath('data.collection_due', '0.00')->assertJsonPath('data.status', 'cancelled')->assertJsonPath('data.grand_total', fn ($amount): bool => (string) $amount === $receipt->json('data.grand_total'));
        $this->assertDatabaseHas('inventory_items', ['seller_offer_id' => $first['seller_offer_id'], 'quantity_on_hand' => 20]);
        $documents = $detail.'/documents';
        $selection = ['seller_order_id' => $first['seller_order_id']];
        $this->postJson($documents, [], $other)->assertNotFound();
        $this->postJson($documents, $selection, $owner)->assertNotFound();
        $this->postJson($documents, [], $buyer)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $file = $this->postJson($documents, $selection, $buyer)->assertOk();
        $this->assertStringStartsWith('%PDF-', $file->getContent());
        $this->postJson($documents, $selection, $buyer)->assertOk()->assertHeader('Content-Disposition', $file->headers->get('Content-Disposition'));
        $adjustmentId = DB::table('order_adjustments')->where('seller_order_id', $first['seller_order_id'])->where('status', 'adjusted')->value('id');
        $this->postJson($documents, $selection + ['credit_id' => $adjustmentId], $buyer)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->postJson($documents, ['seller_order_id' => $line['seller_order_id'], 'credit_id' => $adjustmentId], $buyer)->assertNotFound();
        $issuer = SellerOrder::findOrFail($first['seller_order_id'])->sellerAccount;
        $issuerOwner = $issuer->users()->wherePivot('membership_role', 'owner')->firstOrFail();
        $issuerHeaders = $this->authHeaders($issuerOwner);
        $credit = $selection + ['credit_id' => $adjustmentId];
        $portal = '/api/v1/seller/accounts/'.$issuer->id.'/portal';
        $this->getJson($portal, $issuerHeaders)->assertOk()->assertJsonPath('data.orders.data.0.documents.invoice', true)->assertJsonPath('data.orders.data.0.documents.credits.0', $adjustmentId);
        $this->postJson($documents, [], $issuerHeaders)->assertNotFound();
        $this->postJson($documents, $selection, $issuerHeaders)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->postJson($documents, $credit, $issuerHeaders)->assertOk();
        $this->postJson($documents, $selection, $admin)->assertOk();
        $staff = User::factory()->create();
        $issuer->users()->attach($staff->id, ['membership_role' => 'staff', 'status' => 'active', 'permissions' => json_encode(['orders.manage'])]);
        $staffHeaders = $this->authHeaders($staff);
        $this->getJson($portal, $staffHeaders)->assertOk()->assertJsonMissingPath('data.orders.data.0.documents');
        $this->postJson($documents, $selection, $staffHeaders)->assertNotFound();
        $unverified = User::factory()->unverified()->create();
        $issuer->users()->attach($unverified->id, ['membership_role' => 'owner', 'status' => 'active']);
        $unverifiedHeaders = $this->authHeaders($unverified);
        $this->postJson($documents, $selection, $unverifiedHeaders)->assertNotFound();
        $this->postJson($documents, $credit, $unverifiedHeaders)->assertNotFound();
        $issuer->users()->updateExistingPivot($issuerOwner->id, ['status' => 'inactive']);
        $this->postJson($documents, $credit, $issuerHeaders)->assertNotFound();
        $issuer->users()->updateExistingPivot($issuerOwner->id, ['status' => 'active']);
        $issuer->update(['status' => 'suspended']);
        $this->postJson($documents, $selection, $issuerHeaders)->assertNotFound();
        $issuer->update(['status' => 'approved']);
        $this->assertDatabaseCount('invoice_versions', 3);
        foreach (['invoice_versions', 'seller_ledger', 'marketplace_audits'] as $table) {
            $history = DB::table($table);
            $this->assertGreaterThan(0, $history->count());
            try {
                $history->update(['created_at' => now()]);
                $this->fail("Mutable history in $table");
            } catch (QueryException $exception) {
                $this->assertStringContainsString('Append-only history', $exception->getMessage());
            }
        }
        $this->assertSame(43219, (int) DB::table('order_adjustments')->where('status', 'adjusted')->sum('amount_minor'));
        Http::assertNothingSent();
    }

    public function test_coupon_window_minimum_and_fixed_discount_floor(): void
    {
        [, , , $offer] = $this->purchasableOffer();
        $headers = $this->guestCart($offer);
        $admin = $this->adminHeaders();
        $this->configureRazorpayCheckout($offer);
        config(['marketplace.cod_enabled' => true, 'marketplace.priced_checkout_placement_enabled' => true]);
        $path = '/api/v1/admin/checkout-rules/coupon/BOUNDARY';
        $input = $this->quoteInput(['coupon_code' => 'BOUNDARY']);
        $endpoint = '/api/v1/checkout/quote';
        $this->postJson($endpoint, $input, $headers)->assertUnprocessable();
        foreach ([['starts_at' => now()->addMinutes(5)->toIso8601String()], ['minimum' => '125.51'], ['active' => false]] as $changes) {
            $this->putJson($path, $this->coupon($changes), $admin)->assertOk();
            $this->postJson($endpoint, $input, $headers)->assertUnprocessable()->assertJsonStructure(['error' => ['fields' => ['coupon_code']]]);
        }
        $this->putJson($path, $this->coupon(['value' => '200', 'minimum' => '125.50']), $admin)->assertOk();
        $this->postJson($endpoint, $input, $headers)->assertCreated()->assertJsonPath('data.pricing_snapshot.discount_total', '125.50')
            ->assertJsonPath('data.pricing_snapshot.grand_total', '0.00')->assertJsonPath('data.payment_methods', []);
        $this->postJson($endpoint, $this->quoteInput(), $headers)->assertCreated()->assertJsonPath('data.pricing_snapshot.discount_total', '0.00');
    }

    public function test_cod_rechecks_shipping_and_rejects_stale_cart(): void
    {
        [, , , $offer] = $this->purchasableOffer();
        $this->configureRazorpayCheckout($offer);
        config(['marketplace.cod_enabled' => true, 'marketplace.priced_checkout_placement_enabled' => true]);
        $headers = $this->guestCart($offer);
        $id = $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $headers)->assertCreated()->json('data.public_id');
        $path = "/api/v1/checkout/$id/place";
        $this->putJson('/api/v1/admin/checkout-rules/shipping/380001', ['serviceable' => false, 'charge' => '0'], $this->adminHeaders())->assertOk();
        $this->postJson($path, ['payment_method' => 'cod'], $headers)->assertUnprocessable();
        $this->guestCart($offer, $headers);
        $this->postJson($path, ['payment_method' => 'cod'], $headers)->assertConflict();
        $this->assertDatabaseCount('orders', 0);
    }

    private function sendRazorpayEvent(string $id, string $event, array $payment)
    {
        $body = json_encode(['event' => $event, 'payload' => ['payment' => ['entity' => $payment]]], JSON_THROW_ON_ERROR);

        return $this->call('POST', '/api/v1/webhooks/payments/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_RAZORPAY_EVENT_ID' => $id,
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'webhook-fixture-secret'),
        ], $body);
    }

    private function address(array $changes = []): array
    {
        return [
            'recipient_name' => 'Checkout Customer', 'mobile' => '9876543210', 'address_line_1' => 'Checkout Road',
            'city' => 'Ahmedabad', 'state' => '24', 'country_code' => 'IN', 'postal_code' => '380001',
            ...$changes,
        ];
    }

    private function quoteInput(array $changes = []): array
    {
        return ['shipping' => $this->address(), 'email' => 'guest@example.test', ...$changes];
    }

    private function coupon(array $changes = []): array
    {
        return [
            'active' => true, 'kind' => 'fixed', 'value' => '10.00', 'starts_at' => now()->subHour()->toIso8601String(),
            'ends_at' => now()->addHour()->toIso8601String(), 'registered_only' => false, 'reduces_taxable_value' => true,
            ...$changes,
        ];
    }

    private function guestCart(SellerOffer $offer, array $headers = []): array
    {
        $response = $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 1], $headers)->assertCreated();

        return ['X-Guest-Cart-Token' => $response->headers->get('X-Guest-Cart-Token')];
    }

    private function adminHeaders(string $role = 'super_admin'): array
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', $role)->value('id'));

        return $this->authHeaders($admin);
    }

    private function authHeaders(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('checkout-test')->plainTextToken];
    }
}
