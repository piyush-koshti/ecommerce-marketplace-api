<?php

namespace Tests\Feature\Api\V1;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\SellerAccount;
use App\Models\SellerOffer;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;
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
        $this->postJson($path.'/place', $payment, $first)->assertCreated();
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
