<?php

namespace Tests\Feature\Api\V1;

use App\Http\Controllers\Api\V1\Shopping\ReviewController;
use App\Jobs\DeliverOrderNotice;
use App\Models\Address;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\CheckoutRule;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\SellerAccount;
use App\Models\SellerOffer;
use App\Models\SellerOrder;
use App\Models\User;
use App\Notifications\EmailOtpNotification;
use App\Services\CampaignPreview;
use App\Services\Checkout\CheckoutPricing;
use App\Services\Checkout\HistoricalPricing;
use App\Services\Checkout\Replacements;
use App\Services\CreditNoteReview;
use App\Services\OrderNotices;
use App\Support\IsolatedSimulation;
use Database\Seeders\DemoCheckoutSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\RefreshDatabase;
use Tests\TestCase;

class ShoppingCheckoutOrdersTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as private refreshSqlite;
    }

    public function refreshDatabase(): void
    {
        if (! getenv('QA_REPLACEMENT_ONLY')) {
            $this->refreshSqlite();

            return;
        }
        $this->assertSame('test_replacement_requires_separate_approval_and_original_seller', $this->name());
        $this->assertSame('mysql', DB::connection()->getDriverName());
        IsolatedSimulation::ensure();
    }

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
        if (! getenv('QA_REPLACEMENT_ONLY') || ! getenv('QA_VOUCHER_RACER')) {
            $this->seed(RolePermissionSeeder::class);
        }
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

    public function test_clothing_manifest_proposes_only_unlinked_demo_products_and_rejects_stale_mappings(): void
    {
        [, $seller, $product, $offer] = $this->purchasableOffer();
        [, , $manual] = $this->purchasableOffer();
        $product->category->update(['slug' => 'demo-qa-books']);
        $brand = Brand::create(['name' => 'Demo Books Select', 'slug' => 'demo-books-select']);
        $product->update(['brand_id' => $brand->id, 'slug' => 'demo-qa-books-cart-product', 'description' => 'Demo catalogue item: Cart Product. For local marketplace testing only.']);
        $offer->variant->update(['attribute_values' => ['Edition' => 'Standard']]);
        $offer->update(['seller_sku' => 'DEMO-QA-001-1']);
        $premium = $product->variants()->create(['name' => 'Premium', 'attribute_values' => ['Edition' => 'Premium']]);
        $second = $premium->offers()->create(['seller_account_id' => $seller->id, 'seller_sku' => 'DEMO-QA-001-2', 'condition' => 'new', 'price' => '159.50', 'status' => 'active']);
        $second->inventory()->create(['quantity_on_hand' => 12]);
        $directory = Storage::fake('manifest')->path('');
        Storage::fake('public');
        $original = storage_path();
        try {
            app()->useStoragePath($directory);
            $this->artisan('catalogue:manifest')->assertSuccessful();
            $path = storage_path('app/catalogue-refresh/catalogue-image-manifest.json');
            $json = file_get_contents($path);
            $this->artisan('catalogue:manifest --limited')->expectsOutput('Limited checkpoint mismatch.')->assertFailed();
            $this->artisan('catalogue:manifest --limited --dry-run')->expectsOutput('Requires isolated local MySQL restore.')->assertFailed();
            $this->artisan('catalogue:manifest --limited --approved=invalid')->expectsOutput('Requires approved local development database.')->assertFailed();
            $this->assertFileDoesNotExist(dirname($path).'/limited-staging.json');
            $this->assertSame($json, file_get_contents($path));
            $manifest = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame([$manual->id], $manifest['summary']['protected_ids']);
            $this->assertSame('mens-round-neck-t-shirts', $manifest['products'][0]['proposed_category_slug']);
            $this->assertSame('Cart Product', $product->refresh()->name);
            $this->artisan('catalogue:manifest')->assertSuccessful();
            $this->assertSame($json, file_get_contents($path));
            $cart = $this->guestCart($offer);
            $this->artisan('catalogue:manifest --check')->expectsOutput('Missing package or stale mapping.')->assertFailed();
            $this->artisan('catalogue:manifest')->assertSuccessful();
            $updated = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
            $this->assertContains('cart_or_checkout', $updated['products'][0]['protected_reasons']);
            $this->assertNull($updated['products'][0]['filename']);
            DB::table('cart_items')->where('seller_offer_id', $offer->id)->delete();
            $this->artisan('catalogue:manifest')->assertSuccessful();
            $incoming = storage_path('app/catalogue-refresh/incoming');
            mkdir($incoming);
            $hashes = [];
            foreach ([...$manifest['categories'], ...$manifest['products'][0]['images']] as $index => $image) {
                $file = $incoming.'/'.$image['filename'];
                imagewebp(imagecreatetruecolor(32 + $index, 40), $file);
                $hashes[$image['filename']] = hash_file('sha256', $file);
            }
            file_put_contents(storage_path('app/catalogue-refresh/checksums.json'), json_encode($hashes, JSON_THROW_ON_ERROR));
            $this->artisan('catalogue:manifest --rehearse')->assertFailed();
            $this->assertSame('Cart Product', $product->refresh()->name);
            $this->assertEmpty(Storage::disk('public')->allFiles());
            foreach ([$offer, $second] as $source) {
                CheckoutRule::create(['scope' => 0, 'type' => 'tax', 'code' => (string) $source->id, 'settings' => ['offer_id' => (string) $source->id, 'rate' => '0', 'mode' => 'exclusive', 'hsn' => '0000']]);
            }
            $this->artisan('catalogue:manifest')->assertSuccessful();
            $this->artisan('catalogue:manifest --check')->assertSuccessful();
            $saved = file_get_contents($file);
            $firstName = array_key_first($hashes);
            copy($incoming.'/'.$firstName, $file);
            $duplicate = $hashes;
            $duplicate[basename($file)] = $hashes[$firstName];
            file_put_contents(storage_path('app/catalogue-refresh/checksums.json'), json_encode($duplicate, JSON_THROW_ON_ERROR));
            $this->artisan('catalogue:manifest --check')->assertFailed();
            file_put_contents($file, $saved);
            file_put_contents(storage_path('app/catalogue-refresh/checksums.json'), json_encode($hashes, JSON_THROW_ON_ERROR));
            $this->artisan('catalogue:manifest --rehearse')->assertSuccessful();
            $this->artisan('catalogue:manifest --rehearse')->assertSuccessful();
            $this->assertCount(5, $product->refresh()->media);
            $this->assertCount(10, $product->variants);
            $this->assertSame('Cart Product', $manual->refresh()->name);
            $this->assertSame(20, $offer->refresh()->variant->product->variants->flatMap->offers->filter(fn (SellerOffer $item): bool => $item->price === '125.50')->sum('inventory.quantity_on_hand'));
            $this->assertSame(32, (int) DB::table('inventory_items')->whereIn('seller_offer_id', $product->variants->flatMap->offers->pluck('id'))->sum('quantity_on_hand'));
            $this->assertSame(0, (int) DB::table('stock_movements')->selectRaw('SUM(quantity_after - quantity_before) AS delta')->value('delta'));
            $choice = SellerOffer::where('seller_sku', 'MC-P001-C2-XL')->sole();
            $this->assertSame('159.50', $choice->price);
            $this->assertSame(2, $choice->inventory->quantity_on_hand);
            $this->guestCart($choice, $cart);
            $this->assertDatabaseHas('cart_items', ['seller_offer_id' => $choice->id, 'quantity' => 1]);
            $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $choice->id, 'quantity' => 3], $cart)->assertUnprocessable();
            $this->get('/products/'.$product->slug)->assertOk()->assertSee('data-choice="size"', false)->assertSee('data-choice="colour"', false)->assertSee('MC-P001-C2-XL')->assertSee('data-gallery-item', false);
        } finally {
            app()->useStoragePath($original);
        }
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
        $brand = Brand::create(['name' => 'Fixture maker', 'slug' => 'fixture-maker', 'is_active' => true]);
        $brand->forceFill(['meta_title' => 'Maker directory'])->save();
        $product->update(['brand_id' => $brand->id]);
        $operator = User::factory()->create();
        $operator->roles()->attach(Role::where('name', 'operations_admin')->firstOrFail());
        $this->actingAs($operator, 'web')->post('/admin/products/'.$product->id.'/metadata', ['meta_title' => 'Custom product title', 'meta_description' => 'Sample description'])->assertSessionHas('status');
        $this->get('/products/'.$product->slug)->assertOk()->assertSee('Custom product title')->assertSee('Sample description');
        $this->get('/brands/fixture-maker')->assertOk()->assertSee('Maker directory')->assertSee($product->name);
        $oldSlug = $product->slug;
        $this->post('/admin/products/'.$product->id, ['name' => $product->name, 'category_id' => $product->category_id, 'slug' => 'new-product-link'])->assertRedirect('/admin/products');
        $product->refresh();
        $this->get('/products/'.$oldSlug)->assertStatus(301)->assertRedirect('/products/new-product-link');
        $this->assertStringContainsString('/brands/fixture-maker', $this->get('/sitemap.xml')->streamedContent());
        $brand->update(['is_active' => false]);
        $this->get('/brands/fixture-maker')->assertNotFound();
        $this->get('/products/'.$product->slug)->assertNotFound();
        $brand->update(['is_active' => true]);
        config(['storefront.public_url' => 'https://shop.example.test']);
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
        $this->get('/products/'.$product->slug)->assertOk()->assertSee('application/ld+json')->assertSee('BreadcrumbList')->assertSee('noindex,follow')->assertSee('https://shop.example.test/products/'.$product->slug)->assertDontSee('aggregateRating');
        $this->get('/categories/'.$product->category->slug)->assertOk()->assertSee($product->name);
        $this->get('/products?q=test')->assertOk()->assertSee('noindex,follow');
        $this->assertStringContainsString($product->slug, $this->get('/sitemap.xml')->assertOk()->streamedContent());
        $offer->inventory()->update(['quantity_on_hand' => 0]);
        $this->assertStringNotContainsString($product->slug, $this->get('/sitemap.xml')->assertOk()->streamedContent());
        $this->get('/products/'.$product->slug)->assertNotFound();
    }

    public function test_customer_product_responses_exclude_moderation_and_staff_fields(): void
    {
        [$owner, , $product, $offer] = $this->purchasableOffer();
        $product->update(['approved_by' => $owner->id, 'moderation_note' => 'Internal assessment']);
        $catalog = '/api/v1/catalog/products';
        $this->getJson($catalog.'?sort=unknown_column')->assertUnprocessable();
        $this->getJson($catalog.'?q=O%27Brien')->assertOk()->assertJsonPath('data.data', []);
        $list = $this->getJson($catalog)->assertOk();
        $detail = $this->getJson($catalog.'/'.$product->slug)->assertOk();

        Sanctum::actingAs(User::factory()->create());
        $line = $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 1])->assertCreated();
        $updated = $this->patchJson('/api/v1/cart/items/'.$line->json('data.id'), ['quantity' => 2])->assertOk();
        $wish = $this->postJson('/api/v1/wishlist/items', ['product_id' => $product->id])->assertCreated();

        foreach ([
            [$list, 'data.data.0'], [$detail, 'data'],
            [$line, 'data.offer.variant.product'], [$updated, 'data.offer.variant.product'],
            [$this->getJson('/api/v1/cart')->assertOk(), 'data.items.0.offer.variant.product'],
            [$wish, 'data.product'], [$this->getJson('/api/v1/wishlist')->assertOk(), 'data.items.0.product'],
        ] as [$response, $path]) {
            $response->assertJsonPath($path.'.name', $product->name)
                ->assertJsonMissingPath($path.'.moderation_note')
                ->assertJsonMissingPath($path.'.created_by')
                ->assertJsonMissingPath($path.'.approved_by');
        }
    }

    public function test_product_page_escapes_the_seller_supplied_name(): void
    {
        $this->withoutVite();
        [, , $product] = $this->purchasableOffer();
        $product->update(['name' => '<b>Books & Maps</b>']);

        $this->get('/products/'.$product->slug)->assertOk()
            ->assertSee($product->name)->assertDontSee($product->name, false);
    }

    public function test_guest_cart_token_is_returned_and_cart_is_token_scoped(): void
    {
        [, $seller, $product, $offer] = $this->purchasableOffer();
        $seller->update(['contact_email' => 'private@example.test', 'reviewer_note' => 'Internal review']);
        foreach (['/api/v1/catalog/products', '/api/v1/catalog/products/'.$product->slug] as $path) {
            $this->getJson($path)->assertOk()->assertSee($seller->slug)->assertDontSee('private@example.test')->assertDontSee('Internal review');
        }
        $response = $this->postJson('/api/v1/cart/items', [
            'seller_offer_id' => $offer->id, 'quantity' => 2,
        ])->assertCreated();

        $token = $response->headers->get('X-Guest-Cart-Token');
        $this->assertNotEmpty($token);
        $this->withHeader('X-Guest-Cart-Token', $token)->getJson('/api/v1/cart')
            ->assertOk()->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.items.0.offer.seller_account.display_name', 'Cart Seller')
            ->assertJsonMissingPath('data.items.0.offer.seller_account.contact_email')
            ->assertJsonMissingPath('data.items.0.offer.seller_account.reviewer_note')
            ->assertJsonMissingPath('data.items_subtotal');
        $this->getJson('/api/v1/cart?presentation=storefront')->assertOk()
            ->assertJsonPath('data.items_subtotal', '251.00')
            ->assertJsonPath('data.items.0.line_subtotal', '251.00')
            ->assertJsonPath('data.items.0.available', true)
            ->assertJsonMissingPath('data.items.0.offer.variant.product.media');
        $offer->update(['status' => 'inactive']);
        $this->getJson('/api/v1/cart?presentation=storefront')->assertOk()->assertJsonPath('data.items.0.available', false);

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
        $this->getJson('/api/v1/wishlist?presentation=storefront')->assertOk()
            ->assertJsonPath('data.items.0.product.id', $product->id)->assertJsonMissingPath('data.items.0.product.media');

        $other = User::factory()->create();
        Sanctum::actingAs($other);
        $this->getJson('/api/v1/cart')->assertOk()->assertJsonPath('data.items', []);
        $this->getJson('/api/v1/wishlist')->assertOk()->assertJsonPath('data.items', []);
    }

    public function test_checkout_quote_uses_server_offer_price_and_customer_owned_address(): void
    {
        [$customer, $seller, , $offer] = $this->purchasableOffer();
        $seller->update(['display_name' => null]);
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
        $this->assertDatabaseHas('checkout_items', ['checkout_session_id' => $quote->json('data.id'), 'seller_name' => $seller->slug]);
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
        [$anotherOwner,,,$secondOffer] = $this->purchasableOffer();
        $this->putJson($endpoint.'/shipping/380001', $shipping, $this->authHeaders($anotherOwner))->assertNotFound();
        $this->putJson($endpoint.'/shipping/000000', $shipping, $sellerHeaders)->assertUnprocessable();
        $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $secondOffer->id, 'quantity' => 1], $headers)->assertCreated();
        $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $headers)->assertCreated()->assertJsonPath('data.shipping_total', '30.00');
        $address = $this->quoteInput();
        $address['shipping']['postal_code'] = '000001';
        $this->postJson('/api/v1/checkout/quote', $address, $headers)->assertUnprocessable();
        $this->putJson($endpoint.'/shipping/380001', ['state_code' => '27'] + $shipping, $sellerHeaders)->assertOk();
        $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $headers)->assertUnprocessable();
        $this->putJson($endpoint.'/shipping/380001', $shipping, $sellerHeaders)->assertOk();
        $this->putJson('/api/v1/admin/checkout-rules/shipping/380001', [...$shipping, 'serviceable' => false], $market)->assertOk();
        $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $headers)->assertUnprocessable();
    }

    public function test_finance_can_reuse_a_tax_class_without_replacing_the_source(): void
    {
        [, , , $first] = $this->purchasableOffer();
        [, , , $second] = $this->purchasableOffer();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'finance_admin')->firstOrFail());
        $this->actingAs($admin, 'web')->withoutVite();
        $url = '/admin/checkout/tax';
        $terms = ['revision' => 'new', 'current_password' => 'password', 'hsn' => '1234', 'tax_class' => 'Books', 'mode' => 'exclusive', 'rate' => '5'];
        $this->post($url, ['code' => (string) $first->id] + $terms)->assertSessionHas('status');
        $id = DB::table('checkout_rules')->where('type', 'tax')->sole()->id;
        $this->get($url.'?copy='.$id)->assertOk()->assertSee('Copied from offer')->assertViewHas('revision', 'new');
        $this->get($url.'?copy='.$id.'&edit='.$id)->assertSessionHasErrors('copy');
        $this->post($url, ['code' => (string) $first->id] + $terms)->assertConflict();
        $this->post($url, ['code' => (string) $second->id] + $terms)->assertSessionHas('status');
        $this->get($url.'?tax_class=Books')->assertOk()->assertViewHas('rules', fn ($rules) => $rules->total() === 2);
        $this->get($url.'?tax_class=Music')->assertOk()->assertSee('No rules found.');
    }

    public function test_offer_tax_window_and_region_block_unmatched_quotes_and_preserve_existing_terms(): void
    {
        $this->freezeSecond();
        [, , , $offer] = $this->purchasableOffer();
        $finance = $this->adminHeaders('finance_admin');
        $path = "/api/v1/admin/checkout-rules/tax/$offer->id";
        $rule = ['hsn' => '1234', 'rate' => '0', 'mode' => 'inclusive', 'destination_state' => '24',
            'tax_class' => 'Books', 'effective_from' => now()->addMinute()->toIso8601String(),
            'effective_until' => now()->addMinutes(2)->toIso8601String()];
        $this->putJson($path, ['destination_state' => 'XX', 'effective_until' => $rule['effective_from']] + $rule, $finance)
            ->assertUnprocessable()->assertJsonValidationErrors(['destination_state', 'effective_until'], 'error.fields');
        $this->putJson($path, $rule, $finance)->assertOk();
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.checkout.tax', 'transition' => 'created']);
        $this->putJson('/api/v1/admin/checkout-rules/shipping/*', ['serviceable' => true, 'charge' => '0', 'gst_rate' => '0', 'gst_mode' => 'exclusive'], $this->adminHeaders())->assertOk();
        $headers = $this->guestCart($offer);
        $url = '/api/v1/checkout/quote';
        $this->postJson($url, $this->quoteInput(), $headers)->assertCreated()
            ->assertJsonPath('data.pricing_snapshot.rules_pending', ['tax'])->assertJsonPath('data.payment_methods', []);
        $this->travelTo(now()->parse($rule['effective_from']));
        $other = $this->address(['state' => '27', 'city' => 'Mumbai', 'postal_code' => '400001']);
        $this->postJson($url, $this->quoteInput(['shipping' => $other]), $headers)->assertCreated()
            ->assertJsonPath('data.pricing_snapshot.rules_pending', ['tax']);
        $quote = $this->postJson($url, $this->quoteInput(), $headers)->assertCreated()
            ->assertJsonPath('data.pricing_snapshot.rules_pending', [])
            ->assertJsonPath('data.pricing_snapshot.lines.0.tax_rule.tax_class', 'Books');
        $this->travelTo(now()->parse($rule['effective_until']));
        $this->postJson($url, $this->quoteInput(), $headers)->assertCreated()
            ->assertJsonPath('data.pricing_snapshot.rules_pending', ['tax'])->assertJsonPath('data.payment_methods', []);
        $this->putJson($path, ['tax_class' => 'Updated'] + $rule, $finance)->assertOk();
        $snapshot = DB::table('checkout_sessions')->where('id', $quote->json('data.id'))->value('pricing_snapshot');
        $this->assertSame('Books', json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR)['lines'][0]['tax_rule']['tax_class']);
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

    public function test_coupon_audience_is_private_and_rechecked_at_redemption(): void
    {
        [$owner, $seller, $product, $offer] = $this->purchasableOffer();
        [, , $otherProduct, $otherOffer] = $this->purchasableOffer();
        $customer = User::factory()->create();
        $customer->roles()->attach(Role::where('name', 'customer')->value('id'));
        $buyer = $this->authHeaders($customer);
        $group = DB::table('customer_groups')->insertGetId(['name' => 'Regular', 'active' => true, 'default_slot' => true]);
        $admin = $this->adminHeaders();
        $path = '/api/v1/admin/checkout-rules/coupon/PRIVATE';
        $sellerPath = "/api/v1/seller/accounts/$seller->id/checkout-rules/coupon/MINE";
        $sellerHeaders = $this->authHeaders($owner);
        $settings = $this->coupon(['customer_ids' => [$customer->id], 'customer_group_ids' => [$group], 'product_ids' => [$product->id]]);
        $this->putJson($sellerPath, $settings, $sellerHeaders)->assertUnprocessable();
        $this->putJson($sellerPath, $this->coupon(['product_ids' => [$otherProduct->id]]), $sellerHeaders)->assertUnprocessable();
        $this->putJson($sellerPath, $this->coupon(['product_ids' => [$product->id]]), $sellerHeaders)->assertOk();
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'seller.checkout.coupon', 'actor_id' => $owner->id]);
        $this->putJson($path, ['customer_ids' => [$owner->id]] + $settings, $admin)->assertUnprocessable();
        $this->putJson($path, $settings, $admin)->assertOk();
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.checkout.coupon']);
        $endpoint = '/api/v1/checkout/quote';
        $data = $this->quoteInput(['coupon_code' => 'PRIVATE']);
        $this->postJson($endpoint, $data, $this->guestCart($offer))->assertUnprocessable();
        foreach ([$offer, $otherOffer] as $item) {
            $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $item->id, 'quantity' => 1], $buyer)->assertCreated();
        }
        $this->postJson($endpoint, $data + ['coupon_codes' => ['MINE']], $buyer)->assertUnprocessable();
        $quote = $this->postJson($endpoint, $data, $buyer)->assertCreated()->assertJsonPath('data.pricing_snapshot.lines.1.discount', '0.00')
            ->assertJsonPath('data.discount_total', '10.00')->assertJsonMissingPath('data.pricing_snapshot.coupon.settings.customer_ids')
            ->assertJsonMissingPath('data.pricing_snapshot.coupon.settings.customer_group_ids');
        DB::table('customer_memberships')->insert(['user_id' => $customer->id, 'group_id' => $group]);
        DB::table('customer_groups')->where('id', $group)->update(['active' => false]);
        $this->postJson($endpoint, $data, $buyer)->assertUnprocessable();
        try {
            app(CheckoutPricing::class)->redeem($quote->json('data.pricing_snapshot'), 123, $customer->id, $customer->email);
            $this->fail('Disabled group allowed redemption.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('coupon_code', $exception->errors());
        }
        $this->assertDatabaseCount('coupon_redemptions', 0);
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
        DB::table('shipments')->insert(['seller_order_id' => DB::table('seller_orders')->value('id'), 'carrier_name' => 'Postal', 'tracking_number' => 'GUEST-01', 'status' => 'created']);
        $this->get($link)->assertOk()->assertSee('GUEST-01')->assertSee('Parcel #');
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
        $order = DB::table('orders')->sole();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'super_admin')->value('id'));
        $this->actingAs($admin, 'web')->get('/admin/checkout/coupon')->assertOk()->assertSee('Order #'.$order->id);
        $directory = Storage::fake('manifest')->path('');
        $original = storage_path();
        try {
            app()->useStoragePath($directory);
            $this->artisan('catalogue:manifest')->assertSuccessful();
            $manifest = json_decode(file_get_contents(storage_path('app/catalogue-refresh/catalogue-image-manifest.json')), true, flags: JSON_THROW_ON_ERROR);
            $row = collect($manifest['products'])->firstWhere('id', $offer->variant->product_id);
            $this->assertTrue($row['historical_order']);
            $this->assertNull($row['filename']);
            $this->artisan('catalogue:manifest --check')->assertFailed();
            $incoming = storage_path('app/catalogue-refresh/incoming');
            mkdir($incoming);
            $hashes = [];
            foreach ($manifest['categories'] as $index => $category) {
                $file = $incoming.'/'.$category['filename'];
                imagewebp(imagecreatetruecolor(12 + $index, 15), $file);
                $hashes[$category['filename']] = hash_file('sha256', $file);
            }
            file_put_contents(storage_path('app/catalogue-refresh/checksums.json'), json_encode($hashes, JSON_THROW_ON_ERROR));
            $this->artisan('catalogue:manifest --check')->assertSuccessful();
            file_put_contents($file, 'corrupt');
            $this->artisan('catalogue:manifest --check')->assertFailed();
        } finally {
            app()->useStoragePath($original);
        }
        $this->assertEquals($order, DB::table('orders')->sole());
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
        $reviewer = User::factory()->create();
        $reviewer->roles()->attach(Role::where('name', 'finance_admin')->firstOrFail());
        $this->app['auth']->shouldUse('web');
        $this->post('/admin/login', ['email' => $reviewer->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->withoutVite()->get('/admin/finance/payments')->assertOk()->assertSee('Matched');
        $this->get('/admin/finance/payments?provider_payment_id=pay_retry')->assertOk()->assertViewHas('records', fn ($records) => $records->total() === 1);
        $this->get('/admin/finance/payments?provider=missing')->assertOk()->assertViewHas('records', fn ($records) => $records->isEmpty());
        $transactions = '/admin/finance/transactions?provider_transaction_id=pay_retry&transaction_type=payment';
        $this->get($transactions)->assertOk()->assertViewHas('records', fn ($records) => $records->total() === 1);
        $this->assertStringContainsString('pay_retry', $this->get($transactions.'&format=csv')->assertOk()->streamedContent());
        $this->assertStringNotContainsString('pay_retry', $this->get('/admin/finance/transactions?transaction_type=refund&format=csv')->assertOk()->streamedContent());
        $this->get('/admin/finance/discrepancies')->assertOk()->assertDontSee('pay_retry');
        DB::table('payment_intents')->where('provider_payment_id', 'pay_retry')->update(['provider_payment_id' => 'pay_mismatched_fixture']);
        $this->get('/admin/finance/discrepancies')->assertOk()->assertSee('Capture mismatch')->assertSee('pay_mismatched_fixture');
        $url = '/admin/finance/payments/'.DB::table('payment_intents')->value('id').'/review';
        $input = ['current_password' => 'password', 'reason' => 'Compare captured receipt'];
        $this->post($url, ['decision' => 'open'] + $input)->assertRedirect();
        $this->post($url, ['decision' => 'resolved'] + $input)->assertConflict();
        DB::table('payment_intents')->update(['provider_payment_id' => 'pay_retry']);
        $this->get('/admin/finance/discrepancies')->assertSee('Resolve review');
        $this->post($url, ['decision' => 'resolved'] + $input)->assertRedirect();
        $this->get('/admin/finance/discrepancies')->assertDontSee('pay_retry');
        $this->assertDatabaseCount('payment_reviews', 2);
    }

    public function test_captured_receipt_is_private_to_the_authenticated_buyer(): void
    {
        $this->verifyBuyerRefund(false);
    }

    public function test_coupon_refund_reconciles_the_discounted_capture_once(): void
    {
        $this->verifyBuyerRefund(true);
    }

    private function verifyBuyerRefund(bool $discounted): void
    {
        $amount = $discounted ? 11550 : 12550;
        $input = $this->quoteInput();
        [, , , $offer] = $this->purchasableOffer();
        $this->configureRazorpayCheckout($offer);
        if ($discounted) {
            $this->putJson('/api/v1/admin/checkout-rules/coupon/REFUND', $this->coupon(), $this->adminHeaders())->assertOk();
            $input['coupon_code'] = 'REFUND';
        }
        $buyer = User::factory()->create();
        DB::table('notification_preferences')->insert(['user_id' => $buyer->id, 'email' => true, 'updated_at' => now()]);
        DB::table('notice_templates')->insert(['topic' => 'payment_confirmation', 'channel' => 'email', 'body' => 'Paid :number', 'subject' => 'Receipt', 'active' => true, 'actor_id' => $buyer->id, 'created_at' => now()]);
        $headers = ['Authorization' => 'Bearer '.$buyer->createToken('checkout')->plainTextToken];
        $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 1], $headers)->assertCreated();
        $quote = $this->postJson('/api/v1/checkout/quote', $input, $headers)->assertCreated();
        $path = '/api/v1/checkout/'.$quote->json('data.public_id');
        Http::preventStrayRequests();
        Http::fake([
            'https://api.razorpay.com/v1/payments/pay_buyer/refund' => Http::response(['id' => 'rfnd_test', 'amount' => $amount, 'currency' => 'INR', 'status' => 'pending', 'payment_id' => 'pay_buyer']),
            'https://api.razorpay.com/v1/refunds/rfnd_test' => Http::response(['id' => 'rfnd_test', 'payment_id' => 'pay_buyer', 'amount' => $amount, 'currency' => 'INR', 'status' => 'processed']),
            'https://api.razorpay.com/v1/refunds/rfnd_wrong' => Http::response(['id' => 'rfnd_wrong', 'payment_id' => 'pay_buyer', 'amount' => $amount + 1, 'currency' => 'INR', 'status' => 'processed']),
            'https://api.razorpay.com/v1/orders' => fn (Request $request) => Http::response(['id' => 'order_buyer', ...$request->data()]),
            'https://api.razorpay.com/v1/payments/pay_buyer' => Http::response([
                'id' => 'pay_buyer', 'order_id' => 'order_buyer', 'amount' => $amount,
                'currency' => 'INR', 'status' => 'captured', 'method' => 'upi',
            ]),
        ]);
        $this->postJson($path.'/place', ['payment_method' => 'online'], $headers)->assertOk();

        $this->postJson($path.'/payment/verify', [
            'razorpay_order_id' => 'order_buyer', 'razorpay_payment_id' => 'pay_buyer',
            'razorpay_signature' => hash_hmac('sha256', 'order_buyer|pay_buyer', 'payment-fixture-secret'),
        ], $headers)->assertOk()->assertJsonPath('data.confirmation.payment_method', 'upi')
            ->assertJsonPath('data.confirmation.items.0.quantity', 1)->assertJsonPath('data.checkout', null);
        $this->assertDatabaseHas('notice_deliveries', ['user_id' => $buyer->id, 'channel' => 'email', 'message' => 'Paid '.DB::table('orders')->value('order_number')]);
        $this->getJson('/api/v1/cart', $headers)->assertOk()->assertJsonPath('data.items', []);
        $this->postJson($path.'/payment/reconcile', [], [
            'Authorization' => 'Bearer '.User::factory()->create()->createToken('other')->plainTextToken,
        ])->assertNotFound();
        $id = SellerOrder::query()->sole()->id;
        $snapshot = Order::query()->sole()->pricing_snapshot;
        if ($discounted) {
            $this->putJson('/api/v1/admin/checkout-rules/coupon/REFUND', $this->coupon(['value' => '50']), $this->adminHeaders())->assertOk();
        }
        $reason = ['reason' => 'Changed plans'];
        $this->postJson('/api/v1/seller-orders/'.$id.'/cancellation', $reason, $headers)->assertCreated();
        $this->patchJson('/api/v1/admin/seller-orders/'.$id.'/cancellation', ['status' => 'cancelled'] + $reason, $this->adminHeaders())->assertOk();
        $this->assertDatabaseHas('order_adjustments', ['seller_order_id' => $id, 'amount_minor' => $amount, 'status' => 'refund_pending']);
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
        Http::assertSent(fn (Request $r): bool => $r->hasHeader('X-Refund-Idempotency', $key) && $r['amount'] === $amount && $r['receipt'] === $key);
        $this->patchJson($adjust, ['status' => 'refunded', 'reference' => 'rfnd_test'] + $reason, $admin)->assertOk();
        $this->assertDatabaseHas('refund_submissions', ['status' => 'reconciled']);
        $this->patchJson($adjust, ['status' => 'refunded', 'reference' => 'rfnd_test'] + $reason, $admin)->assertConflict();
        $this->assertSame($snapshot, Order::query()->sole()->pricing_snapshot);
        $this->assertDatabaseCount('coupon_redemptions', $discounted ? 1 : 0);
        $this->assertDatabaseHas('orders', ['payment_status' => 'refunded']);
        $this->assertDatabaseHas('payment_transactions', ['transaction_type' => 'refund', 'amount' => $amount / 100, 'status' => 'processed']);
    }

    public function test_visit_conversion_counts_sessions_once_across_multiple_placed_orders(): void
    {
        [, , , $offer] = $this->purchasableOffer();
        $this->configureRazorpayCheckout($offer);
        config(['marketplace.measure_visits' => true, 'marketplace.synthetic_visits' => true, 'marketplace.priced_checkout_placement_enabled' => true, 'marketplace.cod_enabled' => true, 'razorpay.enabled' => false]);
        $this->withHeader('User-Agent', 'Mozilla/5.0');
        $this->get('/cart', ['DNT' => '1'])->assertOk()->assertCookieMissing('market_visit');
        $this->get('/cart', ['User-Agent' => 'Googlebot'])->assertOk()->assertCookieMissing('market_visit');
        $this->assertDatabaseCount('storefront_visits', 0);
        $this->travel(-7)->days();
        $this->get('/cart')->assertOk()->assertCookie('market_visit', null, false);
        $this->travelBack();
        $this->get('/cart')->assertOk();
        $this->travel(6)->minutes();
        $cookie = $this->get('/cart')->assertOk()->getCookie('market_visit', false);
        $this->withUnencryptedCookie('market_visit', $cookie->getValue())->withCredentials();
        $this->get('/cart')->assertOk();
        $this->assertDatabaseCount('storefront_visits', 3);
        $buyer = $this->authHeaders(User::factory()->create());
        for ($i = 0; $i < 2; $i++) {
            $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 1], $buyer)->assertCreated();
            $quote = $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $buyer)->assertCreated();
            $this->postJson('/api/v1/checkout/'.$quote->json('data.public_id').'/place', ['payment_method' => 'cod'], $buyer)->assertCreated();
        }
        $this->assertDatabaseCount('visit_quotes', 2);
        $reviewer = User::factory()->create();
        $reviewer->roles()->attach(Role::where('name', 'finance_admin')->firstOrFail());
        $this->previousAuthorization = null;
        auth()->forgetGuards();
        $this->withoutVite()->actingAs($reviewer, 'web')->get('/admin')->assertOk()->assertSee('Visits 2 · Converted 1 · Conversion 50.00%')->assertSee('Visits 1 · Converted 0')->assertSee('last five minutes) · 1');
        $this->get('/cart')->assertCookieMissing('market_visit');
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
        $finance = User::factory()->create();
        $finance->roles()->attach(Role::where('name', 'finance_admin')->firstOrFail());
        $url = '/admin/finance/gst-review';
        $this->app['auth']->shouldUse('web');
        $this->get($url)->assertRedirect(route('admin.login'));
        $this->post('/admin/login', ['email' => $finance->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->withoutVite()->get($url)->assertOk()->assertSee($order->order_number)
            ->assertViewHas('records', function ($records) use ($order): bool {
                $row = $records->first();

                return $row->cgst === $order->pricing_snapshot['gst']['cgst']
                    && $row->igst === $order->pricing_snapshot['gst']['igst']
                    && ! property_exists($row, 'pricing_snapshot');
            });
        $csv = $this->get($url.'?format=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString($order->order_number, $csv);
        $this->assertStringNotContainsString('pricing_snapshot', $csv);
        $this->assertStringNotContainsString($order->order_number, $this->get($url.'?format=csv&status=unmatched')->assertOk()->streamedContent());
        $snapshot = $item->tax_snapshot;
        $this->assertIsArray($snapshot);
        $item->tax_snapshot = null;
        $this->assertSame($verified, $pricing->groups($order)->all());
        $this->artisan('marketplace:invoice-review')->expectsOutputToContain('Orders checked 1, mapped NULL items 0, invalid pricing 0');
        $item->tax_snapshot = ['seller_account_id' => 0] + $snapshot;
        $this->expectException(HttpException::class);
        $pricing->groups($order);
    }

    public function test_homepage_batches_card_relationships_across_populated_collections(): void
    {
        $this->withoutVite();
        [, , $product, $offer] = $this->purchasableOffer();
        $categories = [$product->category_id];
        for ($i = 1; $i < 4; $i++) {
            $categories[] = Category::create(['name' => "Shelf $i", 'slug' => "shelf-$i"])->id;
        }

        $counts = [];
        foreach ([1, 128] as $size) {
            for ($i = 1; $i < $size; $i++) {
                $copy = $product->replicate();
                $copy->fill(['slug' => "book-$i", 'category_id' => $categories[$i % 4]])->save();
                $variant = $copy->variants()->create(['name' => 'Standard']);
                $stock = $offer->replicate();
                $stock->fill(['product_variant_id' => $variant->id, 'seller_sku' => "BOOK-$i"])->save();
                $stock->inventory()->create(['quantity_on_hand' => 5]);
            }
            DB::flushQueryLog();
            DB::enableQueryLog();
            $response = $this->get('/')->assertOk()->assertSee('125.50');
            $counts[] = count(DB::getQueryLog());
            DB::disableQueryLog();
        }

        $this->assertCount(8, $response->viewData('featuredProducts'));
        $this->assertCount(4, $response->viewData('categoryCollections'));
        foreach ($response->viewData('categoryCollections') as $collection) {
            $this->assertCount(4, $collection['products']);
            $this->assertSame([$collection['category']->id], $collection['products']->pluck('category_id')->unique()->all());
        }
        $this->assertLessThanOrEqual($counts[0] + 1, $counts[1], json_encode($counts));
    }

    public function test_catalogue_filters_ignore_inactive_variant_prices_and_break_ties_by_id(): void
    {
        $this->withoutVite();
        [, , $product, $offer] = $this->purchasableOffer();
        [, , $next] = $this->purchasableOffer();
        $inactive = $product->variants()->create(['name' => 'Archived', 'is_active' => false]);
        $cheap = $offer->replicate();
        $cheap->fill(['product_variant_id' => $inactive->id, 'seller_sku' => 'ARCHIVED', 'price' => 1])->save();
        $cheap->inventory()->create(['quantity_on_hand' => 5]);

        $query = '?q=Cart&category_id='.$product->category_id.'&min_price=0&max_price=2';
        $this->get('/products'.$query)->assertOk()->assertViewHas('products', fn ($rows) => $rows->total() === 0);
        $this->getJson('/api/v1/catalog/products'.$query)->assertOk()->assertJsonPath('data.total', 0);
        foreach (['name_asc', 'price_desc'] as $sort) {
            $this->get('/products?sort='.$sort)->assertOk()->assertViewHas('products', fn ($rows) => $rows->first()->is($next));
            $url = '/api/v1/catalog/products?per_page=1&sort='.$sort;
            $this->getJson($url)->assertOk()->assertJsonPath('data.data.0.id', $next->id);
            $this->getJson($url.'&page=2')->assertOk()->assertJsonPath('data.data.0.id', $product->id);
        }
    }

    public function test_featured_collection_orders_available_child_products_and_clears_schedules(): void
    {
        [, , $first, $offer] = $this->purchasableOffer();
        [, , $second] = $this->purchasableOffer();
        $parent = Category::create(['name' => 'Readers', 'slug' => 'readers']);
        $first->category->update(['parent_id' => $parent->id]);
        $second->update(['category_id' => $parent->id, 'approved_at' => now()]);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'super_admin')->firstOrFail());
        $auditor = User::factory()->create();
        $auditor->roles()->attach(Role::where('name', 'auditor_analyst')->firstOrFail());
        $path = "/admin/categories/$parent->id/feature";
        $product = "/admin/products/$first->id/feature";
        $schedule = ['featured_position' => 1, 'featured_from' => now()->addHour()->format('Y-m-d\TH:i'), 'featured_until' => now()->addHours(2)->format('Y-m-d\TH:i')];
        $this->withoutVite()->actingAs($auditor)->post($path, $schedule)->assertForbidden();
        $this->post($product, $schedule)->assertForbidden();
        $this->actingAs($admin)->post("/admin/categories/$first->category_id/feature", $schedule)->assertConflict();
        $this->post($path, ['featured_until' => $schedule['featured_from']] + $schedule)->assertSessionHasErrors('featured_until');
        $this->post($path, $schedule)->assertSessionHas('status');
        $this->post($product, $schedule)->assertSessionHas('status');
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.category.feature', 'transition' => 'featured']);
        $this->get('/')->assertViewHas('categoryCollections', fn ($rows) => $rows->firstWhere('category.id', $parent->id)['products']->first()->is($second));
        $this->travel(90)->minutes();
        $this->get('/')->assertSee('Readers')->assertViewHas('categoryCollections', fn ($rows) => $rows->first()['products']->first()->is($first));
        $this->get('/?q=Cart')->assertViewHas('categoryCollections', fn ($rows) => $rows->isEmpty());
        $offer->inventory()->update(['quantity_on_hand' => 0]);
        $this->get('/')->assertViewHas('categoryCollections', fn ($rows) => $rows->first()['products']->sole()->is($second));
        $this->post($path, ['featured_position' => null] + $schedule)->assertSessionHas('status');
        $this->assertDatabaseHas('categories', ['id' => $parent->id, 'featured_position' => null, 'featured_from' => null, 'featured_until' => null]);
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.category.feature', 'transition' => 'unfeatured']);
    }

    public function test_featured_placement_respects_schedule_and_offer_eligibility(): void
    {
        [,,$featured,$offer] = $this->purchasableOffer();
        [,,$latest] = $this->purchasableOffer();
        $latest->update(['approved_at' => now()]);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'operations_admin')->firstOrFail());
        $this->withoutVite()->actingAs($admin);
        $path = '/admin/products/'.$featured->id.'/feature';
        $this->post($path, ['featured_position' => 1, 'featured_until' => now()->addDay()->format('Y-m-d\TH:i')])->assertSessionHas('status');
        $this->get('/')->assertOk()->assertViewHas('featuredProducts', fn ($products) => $products->first()->is($featured));
        $this->travel(2)->days();
        $this->get('/')->assertViewHas('featuredProducts', fn ($products) => $products->first()->is($latest));
        $this->travelBack();
        $offer->update(['status' => 'inactive']);
        $this->get('/')->assertViewHas('featuredProducts', fn ($products) => ! $products->contains($featured));
    }

    public function test_commission_priority_and_disabled_fallback_preserve_the_prior_snapshot(): void
    {
        Http::preventStrayRequests();
        [, $seller, $product, $offer] = $this->purchasableOffer();
        $this->configureRazorpayCheckout($offer);
        config(['marketplace.priced_checkout_placement_enabled' => true, 'marketplace.cod_enabled' => true, 'razorpay.enabled' => false]);
        $admin = $this->adminHeaders();
        $url = '/api/v1/admin/commissions';
        $fallback = $this->postJson($url, ['seller_account_id' => $seller->id, 'rate_bps' => 1000, 'hold_days' => 1], $admin)->assertCreated()->json('data.id');
        $preferred = $this->postJson($url, ['category_id' => $product->category_id, 'priority' => 5, 'rate_bps' => 200, 'hold_days' => 2], $admin)->assertCreated()->json('data.id');
        $reviewer = User::factory()->create();
        $reviewer->roles()->attach(Role::where('name', 'finance_admin')->firstOrFail());
        foreach ([$preferred, $fallback] as $expected) {
            $buyer = $this->authHeaders(User::factory()->create());
            $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 1], $buyer)->assertCreated();
            $quote = $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $buyer)->assertCreated();
            $group = $this->postJson('/api/v1/checkout/'.$quote->json('data.public_id').'/place', ['payment_method' => 'cod'], $buyer)->assertCreated()->json('data.seller_orders.0');
            $entry = DB::table('seller_ledger')->where('seller_order_id', $group['id'])->sole();
            $this->assertSame($expected, json_decode($entry->lines, true)[$group['items'][0]['id']]['rule']);
            if ($expected === $preferred) {
                $original = $entry;
                $this->app['auth']->shouldUse('web');
                $this->post('/admin/login', ['email' => $reviewer->email, 'password' => 'password'])->assertRedirect('/admin');
                $this->post('/admin/finance/commissions/'.$preferred, ['active' => 0, 'reason' => 'End fixture', 'current_password' => 'password'])->assertSessionHas('status');
                $this->post('/admin/logout')->assertRedirect();
            }
        }
        $this->assertEquals($original, DB::table('seller_ledger')->find($original->id));
        Http::assertNothingSent();
    }

    public function test_split_packing_rejects_excess_units_and_early_dispatch(): void
    {
        [$owner,$seller,$product,$offer] = $this->purchasableOffer();
        $admin = $this->adminHeaders();
        $this->postJson('/api/v1/admin/commissions', ['seller_account_id' => $seller->id, 'rate_bps' => 1000, 'hold_days' => 1], $admin)->assertCreated();
        $categoryTerms = ['category_id' => $product->category_id, 'rate_bps' => 350, 'hold_days' => 2];
        foreach ([['priority' => 0], ['priority' => 10, 'effective_from' => now()->addDay()->format('Y-m-d\TH:i')], ['priority' => 20, 'effective_until' => now()->subDay()->format('Y-m-d\TH:i')]] as $terms) {
            $this->postJson('/api/v1/admin/commissions', $terms + $categoryTerms, $admin)->assertCreated();
        }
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
        $this->postJson('/api/v1/seller-orders/'.$group['id'].'/cancellation', ['reason' => 'After dispatch'], $buyer)->assertConflict();
        $this->patchJson($path.'/status', ['status' => 'delivered'], $staff)->assertConflict();
        $this->patchJson($dispatch, [], $staff)->assertConflict();
        $sent = DB::table('shipments')->where('id', $id)->value('shipped_at');
        $this->travel(2)->minutes();
        $parcel['tracking_number'] = 'BBB';
        $this->postJson($path.'/shipments', ['quantities' => [$item => 3]] + $parcel, $staff)->assertUnprocessable();
        $this->postJson($path.'/shipments', $parcel, $staff)->assertCreated()->assertJsonPath('data.items.0.quantity', 2);
        $second = DB::table('shipments')->max('id');
        $edit = $path.'/shipments/'.$second.'/tracking';
        $change = ['previous_carrier' => 'Local', 'previous_number' => 'BBB', 'carrier_name' => 'Local', 'tracking_number' => 'BBB-2'];
        $this->patchJson($edit, ['tracking_number' => 'AAA'] + $change, $staff)->assertConflict();
        $this->patchJson($edit, $change, $staff)->assertOk()->assertJsonPath('data.tracking_number', 'BBB-2');
        $this->patchJson($edit, $change, $staff)->assertConflict();
        $this->patchJson($edit, ['previous_number' => 'BBB-2', 'tracking_number' => 'BBB'] + $change, $staff)->assertOk();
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
        $this->patchJson($edit, $change, $headers)->assertForbidden();
        $this->patchJson($edit, $change, $staff)->assertConflict();
        $orderPath = '/api/v1/orders/'.DB::table('orders')->value('id');
        $this->getJson($orderPath, $headers)->assertNotFound();
        $this->getJson($orderPath, $buyer)->assertOk()->assertJsonCount(2, 'data.seller_orders.0.shipments')->assertJsonPath('data.seller_orders.0.shipments.0.items.0.quantity', 1);
        $this->patchJson($dispatch, [], $headers)->assertForbidden();
        $this->patchJson($path.'/status', ['status' => 'delivered'], $headers)->assertForbidden();
        $this->getJson('/api/v1/seller/accounts/'.$seller->id.'/portal', $staff)->assertOk()->assertJsonPath('data.orders.data.0.items.0.unpacked', 0)->assertJsonPath('data.orders.data.0.destination.recipient_name', 'Checkout Customer')->assertJsonPath('data.orders.data.0.timeline.3.to_status', 'parcel_shipped')->assertJsonPath('data.orders.data.0.timeline.4.to_status', 'tracking_updated')->assertJsonPath('data.orders.data.0.timeline.6.to_status', 'shipped');
        $this->patchJson($path.'/status', ['status' => 'delivered'], $staff)->assertOk();
        $finance = $base.'/finance';
        $this->getJson($finance, $staff)->assertOk()->assertJsonPath('data.balance.exceptions', 1);
        $this->postJson('/api/v1/admin/seller-orders/'.$group['id'].'/collection', ['amount' => '376.50', 'reference' => 'COD-SPLIT-123'], $admin)->assertCreated();
        $this->travel(2)->days();
        DB::table('shipments')->where('tracking_number', 'BBB')->update(['delivered_at' => now()]);
        $this->getJson($finance, $staff)->assertOk()->assertJsonPath('data.balance.pending_orders', 1)->assertJsonPath('data.balance.pending', 33885)->assertJsonPath('data.balance.available', 0);
        $this->travel(2)->days();
        $this->getJson($finance, $staff)->assertOk()->assertJsonPath('data.balance.pending_orders', 0)->assertJsonPath('data.balance.available', 33885);
        $reviewer = User::factory()->create();
        $reviewer->roles()->attach(Role::where('name', 'finance_admin')->firstOrFail());
        $this->app['auth']->shouldUse('web');
        $this->post('/admin/login', ['email' => $reviewer->email, 'password' => 'password'])->assertRedirect('/admin');
        $url = '/admin/settlements/'.$seller->id;
        $selection = ['orders' => [$group['id']]];
        $this->withoutVite()->get($url)->assertOk()->assertSee('338.85');
        $previewUrl = $url.'?selected[]='.$group['id'];
        $operator = User::factory()->create();
        $operator->roles()->attach(Role::where('name', 'operations_admin')->firstOrFail());
        $this->actingAs($operator, 'web')->get($previewUrl)->assertForbidden();
        $this->post($url, $selection)->assertForbidden();
        $this->actingAs($reviewer, 'web');
        $fingerprint = $this->get($previewUrl)->assertOk()->assertSee('Amount INR 376.50')->assertSee('Commission INR 37.65')
            ->assertSee('Statement net INR 338.85')->viewData('fingerprint');
        $this->get($previewUrl.'&selected[]='.$group['id'])->assertSessionHasErrors('selected.0');
        $this->get($url.'?selected[]=999999')->assertConflict();
        $this->post($url, $selection + ['preview' => str_repeat('a', 64)])->assertConflict();
        $this->assertDatabaseCount('seller_settlements', 0);
        $selection['preview'] = $fingerprint;
        $this->post($url, $selection)->assertRedirect($url);
        $this->post($url, $selection)->assertConflict();
        $decision = ['current_password' => 'password', 'reason' => 'Fixture reconciliation'];
        $this->post($url.'/1', ['status' => 'paid'] + $decision)->assertSessionHasErrors('status');
        $this->post($url.'/1', ['status' => 'rejected', 'current_password' => 'incorrect'] + $decision)->assertSessionHasErrors('current_password');
        $this->assertDatabaseHas('seller_settlements', ['id' => 1, 'status' => 'pending']);
        $this->post($url.'/1', ['status' => 'rejected'] + $decision)->assertSessionHas('status');
        $this->post($url.'/1', ['status' => 'approved'] + $decision)->assertConflict();
        $this->post($url, $selection)->assertRedirect($url);
        $this->post($url.'/2', ['status' => 'approved'] + $decision)->assertForbidden();
        $approver = User::factory()->create();
        $approver->roles()->attach(Role::where('name', 'finance_admin')->firstOrFail());
        $this->actingAs($approver, 'web')->post($url.'/2', ['status' => 'approved'] + $decision)->assertSessionHas('status');
        $this->post($url.'/2', ['status' => 'approved'] + $decision)->assertConflict();
        $this->post($url, $selection)->assertConflict();
        $this->get($url)->assertSee('Fixture reconciliation')->assertSee('approved')->assertSee('Ledger total and claims match this statement.');
        $this->get($url.'/1/statement?format=csv')->assertConflict();
        $statement = $url.'/2/statement?format=';
        $this->get($statement.'pdf')->assertSessionHasErrors('format');
        $rows = $this->get($statement.'csv')->assertOk()->streamedContent();
        $this->assertStringContainsString(',37650,3765,33885,', $rows);
        $this->assertStringStartsWith('PK', $this->get($statement.'xlsx')->assertOk()->streamedContent());
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.settlements.export', 'actor_id' => $approver->id]);
        $otherSeller = SellerAccount::create(['legal_business_name' => 'Unrelated', 'slug' => 'unrelated-statement', 'status' => 'approved']);
        $this->get('/admin/settlements/'.$otherSeller->id.'?selected[]='.$group['id'])->assertConflict();
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.settlement.pending', 'actor_id' => $reviewer->id]);
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.settlement.rejected', 'actor_id' => $reviewer->id]);
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.settlement.approved', 'actor_id' => $approver->id]);
        $this->assertSame(2, DB::table('marketplace_audits')->where('action', 'admin.settlement.pending')->count());
        $this->get('/admin/settlements/'.$otherSeller->id.'/2/statement?format=csv')->assertNotFound();
        $this->assertDatabaseHas('settlement_entries', ['seller_settlement_id' => 1, 'claimed_ledger_id' => null]);
        DB::table('seller_settlements')->insert(['seller_account_id' => $seller->id, 'status' => 'pending', 'created_by' => $reviewer->id, 'net_minor' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $this->get($url)->assertOk()->assertSee('Review required. Ledger entries');
        $this->post($url.'/3', ['status' => 'approved'] + $decision)->assertConflict();
        $this->assertDatabaseHas('seller_settlements', ['status' => 'approved', 'net_minor' => 33885]);
        $this->get('/admin/finance/ledger?seller_order_id='.$group['id'])->assertOk()->assertSee('1000 basis points')->assertSee('Basis (minor) 37650');
        $this->get('/admin/finance/settlements?status=approved&seller_account_id='.$seller->id)->assertOk()->assertViewHas('records', fn ($records) => $records->total() === 1);
        $this->assertDatabaseCount('seller_payouts', 0);
        $this->get('/admin/finance/ledger?format=csv&seller_account_id='.$seller->id)->assertOk()->assertStreamedContent("id,seller_account_id,seller_order_id,event_key,amount_minor,commission_minor,hold_days,created_at,net_minor\n".'1,'.$seller->id.','.$group['id'].',order-'.$group['id'].',37650,3765,1,"'.DB::table('seller_ledger')->value('created_at').'",33885'."\n");
        $this->travel(2)->minutes();
        $adjust = ['seller_account_id' => $seller->id, 'seller_order_id' => $group['id'], 'amount_minor' => 100, 'direction' => 'credit', 'reference' => (string) Str::uuid()] + $decision;
        $ledger = '/admin/finance/ledger';
        $this->post($ledger, $adjust)->assertSessionHas('status');
        $this->post($ledger, $adjust)->assertConflict();
        $this->get('/admin/balances/'.$seller->id)->assertOk()->assertSee('Available after reservations · INR 339.85');
        $debit = ['direction' => 'debit', 'reference' => (string) Str::uuid()] + $adjust;
        $this->post($ledger, ['amount_minor' => 40000] + $debit)->assertConflict();
        $this->post($ledger, $debit)->assertSessionHas('status');
        $this->assertDatabaseCount('seller_ledger', 3);
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.ledger.credit']);
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.ledger.debit']);
        $this->get($ledger.'?statement_id=2')->assertOk()->assertSee('Statement #2')->assertViewHas('records', fn ($rows) => $rows->total() === 1);
        $this->get($ledger.'?statement_id=1')->assertOk()->assertSee('No matching records.');
        $this->get($ledger.'?entry_type=debit')->assertOk()->assertSee('manual-'.$debit['reference'])->assertDontSee('manual-'.$adjust['reference']);
        $this->get('/admin/balances/'.$seller->id)->assertOk()->assertSee('Net commission · INR 37.65')->assertSee('Available after reservations · INR 338.85');
        $this->get($ledger.'?from=2026-10-02&until=2026-10-01&format=csv')->assertSessionHasErrors('until');
        $periods = $this->get('/admin')->assertOk()->viewData('finance')['comparison'];
        $this->assertSame([1, 0], array_column($periods, 'orders'));
        $this->assertSame(3765, (int) $periods[0]['revenue']->sole()->fees);
        $this->assertTrue($periods[1]['revenue']->isEmpty());
        $later = $this->get('/admin?until='.today()->addWeek()->toDateString())->assertOk()->viewData('finance')['comparison'];
        $this->assertSame([0, 1], array_column($later, 'orders'));
        $this->assertSame(3765, (int) $later[1]['revenue']->sole()->fees);
        $filter = '?event_key=order-'.$group['id'];
        $this->get($ledger.$filter)->assertOk()->assertViewHas('records', fn ($records) => $records->total() === 1);
        $csv = $this->get($ledger.$filter.'&format=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString(',order-'.$group['id'].',', $csv);
        $this->assertCount(2, explode("\n", trim($csv)));
        $this->assertDatabaseHas('cod_collections', ['amount_minor' => 37650]);
        $this->get('/admin/balances/'.$seller->id)->assertOk()->assertSee('Available after reservations · INR 338.85');
    }

    public function test_cart_simulation_rechecks_inactivity_before_queue_and_after_conversion(): void
    {
        Queue::fake();
        $this->withoutVite();
        [, , , $offer] = $this->purchasableOffer();
        $buyer = User::factory()->create();
        $buyer->roles()->sync([Role::where('name', 'customer')->firstOrFail()->id]);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'super_admin')->firstOrFail());
        DB::table('notification_preferences')->insert(['user_id' => $buyer->id, 'marketing' => true, 'email' => true, 'updated_at' => now()]);
        $cart = Cart::create(['user_id' => $buyer->id, 'status' => 'active']);
        $item = $cart->items()->create(['seller_offer_id' => $offer->id, 'quantity' => 2]);
        $password = ['current_password' => 'password'];
        $this->actingAs($admin, 'web')->post('/admin/notices', $password + ['topic' => 'abandoned_cart', 'channel' => 'email',
            'active' => 0, 'revision' => 0, 'template_name' => 'Cart', 'subject' => 'Cart reminder', 'body' => 'Cart :link'])->assertSessionHas('status');
        $this->post('/admin/campaigns', $password + ['template_id' => DB::table('notice_templates')->sole()->id, 'name' => 'Reminder'])->assertSessionHas('status');
        $path = '/admin/campaigns/'.DB::table('marketing_campaigns')->sole()->id;
        $data = $password + ['customer_id' => $buyer->id, 'mode' => 'queue'];
        $this->get('/admin/campaigns')->assertOk()->assertSee('inactive_before='.today()->toDateString());
        $this->post($path, $data)->assertSessionHasErrors('customer_id');
        $this->assertDatabaseCount('notice_deliveries', 0);
        $this->freezeTime();
        $cart->forceFill(['updated_at' => now()->subHours(23)])->save();
        $item->forceFill(['updated_at' => now()->subHours(24)])->save();
        $this->post($path, $data)->assertSessionHasErrors('customer_id');
        $cart->forceFill(['updated_at' => now()->subHours(24)])->save();
        $this->post($path, $data)->assertSessionHas('status', 'Simulation queued. External delivery disabled.');
        $id = DB::table('notice_deliveries')->sole()->id;
        Queue::assertPushed(DeliverOrderNotice::class, fn ($job) => $job->deliveryId === $id);
        $this->assertDatabaseHas('notice_deliveries', ['id' => $id, 'reminder_cart_id' => $cart->id]);
        $cart->update(['status' => 'converted']);
        (new DeliverOrderNotice($id))->handle(app(OrderNotices::class));
        $this->assertDatabaseHas('notice_deliveries', ['id' => $id, 'status' => 'suppressed']);

        $cart->forceFill(['status' => 'active', 'updated_at' => now()->subDays(2)])->save();
        $campaign = DB::table('marketing_campaigns')->sole();
        $preview = app(CampaignPreview::class);
        $this->assertSame($cart->id, $preview->eligibleCart($campaign, $buyer->id));
        DB::table('notice_deliveries')->where('id', $id)->update(['status' => 'simulated', 'reminded_at' => now()]);
        $this->travel(7)->days();
        $this->assertFalse($preview->eligibleCart($campaign, $buyer->id));
        $cart->update(['status' => 'converted']);
        $next = Cart::create(['user_id' => $buyer->id, 'status' => 'active']);
        $next->items()->create(['seller_offer_id' => $offer->id, 'quantity' => 1]);
        $this->travel(1)->day();
        DB::table('notice_deliveries')->where('id', $id)->update(['reminded_at' => now()->subDays(6)]);
        $this->assertFalse($preview->eligibleCart($campaign, $buyer->id));
        $this->travel(1)->day();
        $this->assertSame($next->id, $preview->eligibleCart($campaign, $buyer->id));
    }

    public function test_cart_inactivity_report_excludes_recent_converted_and_unsubscribed_carts(): void
    {
        [,,,$offer] = $this->purchasableOffer();
        $buyer = User::factory()->create();
        $buyer->roles()->sync([Role::where('name', 'customer')->firstOrFail()->id]);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'super_admin')->firstOrFail());
        $this->actingAs($admin, 'web')->withoutVite();
        $cart = Cart::create(['user_id' => $buyer->id, 'status' => 'active']);
        $item = $cart->items()->create(['seller_offer_id' => $offer->id, 'quantity' => 2]);
        DB::table('notification_preferences')->insert(['user_id' => $buyer->id, 'marketing' => true, 'email' => true, 'updated_at' => now()]);
        $url = '/admin/marketing?inactive_before=';
        $this->get($url.today()->toDateString())->assertOk()->assertSee('Matching carts 0');
        $this->travel(2)->days();
        $url .= today()->toDateString();
        $this->get($url)->assertOk()->assertSee('Matching carts 1')->assertSee('Units 2');
        DB::table('notification_preferences')->where('user_id', $buyer->id)->update(['marketing' => false]);
        $this->get($url)->assertSee('Matching carts 0');
        DB::table('notification_preferences')->where('user_id', $buyer->id)->update(['marketing' => true]);
        $item->update(['quantity' => 1]);
        $this->get($url)->assertSee('Matching carts 0');
        $cart->update(['status' => 'converted']);
        $this->travel(2)->days();
        $this->get('/admin/marketing?inactive_before='.today()->toDateString())->assertSee('Matching carts 0');
    }

    public function test_product_filters_match_one_variant_and_one_seller_offer(): void
    {
        [, $seller, $product, $offer] = $this->purchasableOffer();
        [, $second] = $this->purchasableOffer();
        $offer->variant->update(['barcode' => '00123']);
        $product->variants()->create(['name' => 'Large', 'barcode' => '00456']);
        $offer->variant->offers()->create(['seller_account_id' => $second->id, 'seller_sku' => 'another', 'condition' => 'new', 'price' => 100, 'status' => 'active']);
        $operator = User::factory()->create();
        $operator->roles()->attach(Role::where('name', 'operations_admin')->firstOrFail());
        $url = '/admin/products?seller='.$seller->id.'&sku='.urlencode($offer->seller_sku);
        $this->actingAs($operator, 'web')->withoutVite()->get($url.'&barcode=00123')->assertOk()->assertSee('Cart Product')->assertDontSee(' available)');
        $this->get($url.'&barcode=00456')->assertOk()->assertDontSee('Cart Product');
        $super = User::factory()->create();
        $super->roles()->attach(Role::where('name', 'super_admin')->firstOrFail());
        $offer->inventory()->update(['quantity_reserved' => 2, 'quantity_damaged' => 1]);
        $reviewPage = '/admin/products/'.$product->id.'/review';
        $this->get($reviewPage)->assertOk()->assertDontSee('17 available)');
        $this->actingAs($super, 'web')->get($reviewPage)->assertOk()->assertSee('17 available)')->assertSee('No stock record for offer');
        $inventory = '/admin/inventory?seller_offer_id='.$offer->id;
        $link = '/admin/products?product_id='.$product->id.'&variant_id='.$offer->product_variant_id;
        $this->get($inventory)->assertOk()->assertSee($reviewPage.'#variant-'.$offer->product_variant_id);
        $this->get($link)->assertOk()->assertSee('Cart Product')->assertSee($link.'&format=csv');
        $this->get($link.'&barcode=00456')->assertOk()->assertDontSee('Cart Product');
        $this->getJson('/admin/products?variant_id=0')->assertUnprocessable();
        $warehouse = User::factory()->create();
        $warehouse->roles()->attach(Role::where('name', 'warehouse_fulfilment')->firstOrFail());
        $this->actingAs($warehouse, 'web')->get($inventory)->assertOk()->assertDontSee('View variant #');
        $this->get($link)->assertForbidden();
        $this->actingAs($operator, 'web');
        $import = '/admin/products/import-metadata';
        $upload = fn (string $rows): array => ['sheet' => UploadedFile::fake()->createWithContent('catalogue.csv', "id,meta_title,meta_description\n".$rows)];
        $line = "{$product->id},Updated,New text\n";
        $this->post($import, $upload($line.$line))->assertSessionHasErrors('sheet');
        $this->post($import, $upload($line."999999,Unknown,Other\n"))->assertNotFound();
        $this->assertNotSame('Updated', $product->fresh()->meta_title);
        $this->post($import, $upload($line))->assertSessionHas('status');
        $this->assertSame('Updated', $product->fresh()->meta_title);
        $extended = fn (string $rows): array => ['sheet' => UploadedFile::fake()->createWithContent('catalogue.csv', "id,meta_title,meta_description,description\n".$rows)];
        $row = "{$product->id},Book,Details,\"First, revised\"\n";
        $this->post($import, $extended($row."99999,Missing,Summary,Text\n"))->assertNotFound();
        $this->assertNull($product->fresh()->description);
        $this->post($import, $extended($row))->assertSessionHas('status');
        $this->assertSame('First, revised', $product->fresh()->description);
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.product.import', 'actor_id' => $operator->id]);
        $this->actingAs($super, 'web');
        $this->assertStringContainsString('Cart Product', $this->get($url.'&barcode=00123&format=csv')->assertOk()->streamedContent());
        $this->assertStringNotContainsString('Cart Product', $this->get($url.'&barcode=00456&format=csv')->assertOk()->streamedContent());
        $this->assertStringStartsWith('PK', $this->get($url.'&format=xlsx')->assertOk()->streamedContent());
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.products.export', 'actor_id' => $super->id]);
        $this->actingAs($operator, 'web');
        $this->get('/admin/products?seller='.$seller->id.'&sku=another')->assertOk()->assertDontSee('Cart Product');
    }

    public function test_dashboard_separates_approval_queues_and_counts_reserved_stock(): void
    {
        [$owner, $approved, $product, $offer] = $this->purchasableOffer();
        [, $pending] = $this->purchasableOffer();
        $pending->update(['status' => 'pending_review']);
        $product->update(['status' => 'pending_review']);
        $offer->inventory()->update(['quantity_on_hand' => 10, 'quantity_reserved' => 8, 'low_stock_threshold' => 2]);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'super_admin')->firstOrFail());
        $customer = User::factory()->create();
        $customer->roles()->attach(Role::where('name', 'customer')->firstOrFail());
        $metrics = $this->actingAs($admin, 'web')->get('/admin')->assertOk()->viewData('metrics');
        $this->assertSame(1, $metrics['Customers']);
        $this->assertSame(2, $metrics['Sellers']);
        $this->assertSame(1, $metrics['Sellers / approved']);
        $this->assertSame(1, $metrics['Sellers / pending review']);
        $this->assertSame(1, $metrics['Products / pending review']);
        $this->assertSame(1, $metrics['Low-stock offers']);
        $this->assertSame(0, $metrics['Orders']);
        $this->assertSame(0, $metrics['Open returns']);
        $this->assertSame(0, $metrics['Requested payouts']);
        $profile = DB::table('seller_profiles')->insertGetId(['seller_account_id' => $approved->id, 'submitted_by' => $owner->id, 'details' => encrypt([]), 'status' => 'approved', 'created_at' => now()]);
        foreach (['requested', 'approved', 'rejected'] as $state) {
            DB::table('seller_payouts')->insert(['seller_account_id' => $approved->id, 'seller_profile_id' => $profile, 'requested_by' => $owner->id, 'request_key' => fake()->uuid(), 'amount_minor' => 100, 'status' => $state]);
        }
        $this->assertSame(1, $this->get('/admin')->assertOk()->viewData('metrics')['Requested payouts']);
    }

    public function test_inactive_cart_report_respects_activity_and_consent(): void
    {
        [, , , $offer] = $this->purchasableOffer();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'super_admin')->firstOrFail());
        $customer = User::factory()->create();
        $customer->roles()->attach(Role::where('name', 'customer')->firstOrFail());
        DB::table('notification_preferences')->insert(['user_id' => $customer->id, 'email' => true, 'marketing' => true, 'updated_at' => now()]);
        $cart = DB::table('carts')->insertGetId(['user_id' => $customer->id, 'status' => 'active', 'updated_at' => today()->subDay()]);
        $url = '/admin/marketing?inactive_before='.today()->toDateString();
        $this->actingAs($admin, 'web')->get($url)->assertOk()->assertSee('Matching carts 0');
        DB::table('cart_items')->insert(['cart_id' => $cart, 'seller_offer_id' => $offer->id, 'quantity' => 2, 'updated_at' => today()]);
        $this->get($url)->assertSee('Matching carts 0');
        DB::table('cart_items')->where('cart_id', $cart)->update(['updated_at' => today()->subDay()]);
        $this->get($url)->assertSee('Matching carts 1')->assertSee('Units 2');
        $session = DB::table('checkout_sessions')->insertGetId([
            'public_id' => fake()->uuid(), 'user_id' => $customer->id, 'cart_id' => $cart,
            'subtotal' => 10, 'grand_total' => 10, 'pricing_snapshot' => '{}',
            'updated_at' => today()->subDay(), 'expires_at' => now()->addHour(),
        ]);
        $this->get($url)->assertSee('Matching carts 0');
        DB::table('checkout_sessions')->where('id', $session)->update(['expires_at' => now()->subHour(), 'updated_at' => today()]);
        $this->get($url)->assertSee('Matching carts 0');
        DB::table('checkout_sessions')->where('id', $session)->update(['updated_at' => today()->subDay()]);
        $this->get($url)->assertSee('Matching carts 1');
        DB::table('notification_preferences')->where('user_id', $customer->id)->update(['marketing' => false]);
        $this->get($url)->assertSee('Matching carts 0');
    }

    public function test_inventory_monitor_filters_reservations_and_exports_only_selected_offers(): void
    {
        [, $seller, $product,$offer] = $this->purchasableOffer();
        [,,,$other] = $this->purchasableOffer();
        $offer->update(['seller_sku' => '=unsafe']);
        $offer->inventory()->update(['quantity_reserved' => 19, 'low_stock_threshold' => 2]);
        $other->inventory()->update(['quantity_on_hand' => 0]);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('name', 'finance_admin')->firstOrFail());
        $this->actingAs($user, 'web')->get('/admin/inventory?format=csv')->assertForbidden();
        $warehouse = User::factory()->create();
        $warehouse->roles()->attach(Role::where('name', 'warehouse_fulfilment')->firstOrFail());
        DB::table('marketplace_preferences')->insert([
            'actor_id' => $user->id,
            'settings' => json_encode(['display_labels' => [
                'in_stock' => ['active' => true, 'position' => 99, 'label' => 'Ready <now>', 'description' => '<b>Available</b>'],
                'out_of_stock' => ['active' => false, 'label' => 'Obsolete'],
            ]], JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
        $this->actingAs($warehouse, 'web')->withoutVite()->get('/admin/inventory?state=low')->assertOk()->assertSee('<th scope="col">Reconciliation</th>', false)->assertSee('Available 1')->assertSee('Ready <now>')->assertSee('<b>Available</b>')->assertDontSee('<b>Available</b>', false)->assertSee('Review required')->assertDontSee($other->seller_sku);
        $this->get('/admin/inventory?state=empty')->assertOk()->assertSee('Out of stock')->assertDontSee('Obsolete')->assertSee($other->seller_sku)->assertDontSee('=unsafe');
        $this->get('/admin/inventory?state=available')->assertOk()->assertSeeInOrder(['Out of stock', 'Ready <now>'])
            ->assertSee('=unsafe')->assertDontSee($other->seller_sku);
        $available = $this->get('/admin/inventory?state=available&format=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=unsafe", $available);
        $this->assertStringNotContainsString($other->seller_sku, $available);
        $this->get('/admin/inventory?state=invalid')->assertSessionHasErrors('state');
        $url = '/admin/inventory?'.http_build_query(['state' => 'review', 'seller_account_id' => $seller->id, 'product_id' => $product->id, 'product_variant_id' => $offer->product_variant_id, 'seller_offer_id' => $offer->id]);
        $this->get($url.'&from=2025-02-29')->assertSessionHasErrors('from');
        $this->get($url.'&from=2026-03-01&until=2026-02-28&format=xlsx')->assertSessionHasErrors('until');
        $this->assertCount(1, explode("\n", trim($this->get($url.'&until=2000-01-01&format=csv')->assertOk()->streamedContent())));
        $url .= '&from='.today()->toDateString().'&until='.today()->toDateString();
        $this->get($url)->assertOk()->assertSee('No stock movements recorded');
        $csv = $this->get($url.'&format=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=unsafe", $csv);
        $this->assertStringNotContainsString($other->seller_sku, $csv);
        $xlsx = $this->get($url.'&format=xlsx')->assertOk()->streamedContent();
        $file = tempnam(sys_get_temp_dir(), 'qa-');
        try {
            file_put_contents($file, $xlsx);
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($file));
            $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
            $zip->close();
            $this->assertStringContainsString('<t>=unsafe</t>', $sheet);
            $this->assertStringNotContainsString('<f>', $sheet);
            $this->assertStringNotContainsString($other->seller_sku, $sheet);
            $this->assertCount(2, simplexml_load_string($sheet)->sheetData->row);
        } finally {
            unlink($file);
        }
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.inventory.export', 'actor_id' => $warehouse->id]);
        $endpoint = '/admin/inventory/'.$offer->id;
        $correction = ['current_password' => 'password', 'reference_id' => (string) Str::uuid(), 'reason' => 'Verified count', 'quantity_change' => 2, 'version' => $offer->inventory()->value('lock_version')];
        $this->post($endpoint, $correction)->assertConflict();
        $offer->inventory()->update(['quantity_reserved' => 0]);
        $this->post($endpoint, ['quantity_change' => -21] + $correction)->assertUnprocessable();
        $this->post($endpoint, $correction)->assertSessionHas('status');
        $this->post($endpoint, $correction)->assertConflict();
        $this->post($endpoint, ['version' => $correction['version'] + 1] + $correction)->assertConflict();
        $this->assertSame(22, $offer->inventory()->value('quantity_on_hand'));
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.inventory.adjust', 'actor_id' => $warehouse->id]);
        $this->get('/admin/inventory?seller_offer_id='.$offer->id)->assertOk()->assertSee('stock_in')->assertDontSee('Review required');
    }

    public function test_replacement_requires_separate_approval_and_original_seller(): void
    {
        if (getenv('QA_REPLACEMENT_ONLY') && getenv('QA_VOUCHER_RACER')) {
            $directory = dirname(getenv('QA_VOUCHER_DATA'));
            $actor = User::findOrFail(DB::table('seller_users')->where('seller_account_id', 1)->value('user_id'));
            touch($directory.'/ready-'.getenv('QA_VOUCHER_RACER'));
            for ($i = 0; $i < 300 && ! file_exists($directory.'/start'); $i++) {
                usleep(100000);
            }
            $this->assertFileExists($directory.'/start');
            try {
                app(Replacements::class)->ship($actor, 1, 'QA-RACE-'.getenv('QA_VOUCHER_RACER'));
                touch($directory.'/won-'.getenv('QA_VOUCHER_RACER'));
            } catch (HttpExceptionInterface $error) {
                $this->assertSame(409, $error->getStatusCode());
            }

            return;
        }
        Http::preventStrayRequests();
        [$owner,$seller,$product,$offer] = $this->purchasableOffer();
        $this->configureRazorpayCheckout($offer);
        config(['marketplace.priced_checkout_placement_enabled' => true, 'marketplace.cod_enabled' => true, 'razorpay.enabled' => false, 'marketplace.returns.categories.'.$product->category_id => 7, 'marketplace.cod.refunds' => 'manual']);
        $customer = User::factory()->create();
        $buyer = $this->authHeaders($customer);
        $staff = $this->authHeaders($owner);
        $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 1], $buyer)->assertCreated();
        $quote = $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $buyer)->assertCreated();
        $receipt = $this->postJson('/api/v1/checkout/'.$quote->json('data.public_id').'/place', ['payment_method' => 'cod'], $buyer)->assertCreated();
        $group = $receipt->json('data.seller_orders.0');
        $path = '/api/v1/seller/accounts/'.$seller->id.'/orders/'.$group['id'];
        foreach (['accepted', 'processing', 'packed'] as $status) {
            $this->patchJson($path.'/status', compact('status'), $staff)->assertOk();
        }
        $this->postJson($path.'/shipments', ['carrier_name' => 'Fixture', 'tracking_number' => 'ABC'], $staff)->assertCreated();
        foreach (['shipped', 'delivered'] as $status) {
            $this->patchJson($path.'/status', compact('status'), $staff)->assertOk();
        }
        $item = $group['items'][0]['id'];
        $service = app(Replacements::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'operations_admin')->firstOrFail());
        [$outsider] = $this->purchasableOffer();
        $this->assertReplacementDenied(422, fn () => $service->request($customer, $item, 2));
        $orderUrl = '/api/v1/orders/'.$receipt->json('data.id');
        $sellerUrl = '/api/v1/seller/accounts/'.$seller->id;
        $requestUrl = '/api/v1/order-items/'.$item.'/replacements';
        $this->getJson($orderUrl, $buyer)->assertJsonPath('data.seller_orders.0.items.0.can_request_replacement', true);
        $this->postJson($requestUrl, ['quantity' => 1], $staff)->assertNotFound();
        $id = $this->postJson($requestUrl, ['quantity' => 1], $buyer)->assertCreated()->json('data.id');
        $this->getJson($orderUrl, $buyer)->assertJsonPath('data.seller_orders.0.items.0.replacement.status', 'requested');
        $this->assertReplacementDenied(409, fn () => $service->request($customer, $item, 1));
        $this->assertReplacementDenied(403, fn () => $service->approve($owner, $id));
        $this->assertReplacementDenied(409, fn () => $service->ship($owner, $id, 'QA-1'));
        $this->app['auth']->shouldUse('web');
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->withoutVite()->get('/admin/orders/'.$receipt->json('data.id'))->assertOk()->assertSee('Approve replacement');
        $this->post('/admin/replacements/'.$id.'/approve', ['current_password' => 'password'])->assertSessionHas('status');
        $this->app['auth']->guard('web')->logout();
        $this->assertReplacementDenied(403, fn () => $service->ship($outsider, $id, 'QA-1'));
        $before = $offer->inventory()->firstOrFail()->quantity_on_hand;
        $offer->inventory()->update(['quantity_on_hand' => 0]);
        try {
            $service->ship($owner, $id, 'QA-1');
            $this->fail('Replacement shipped without inventory.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('quantity', $error->errors());
        }
        $this->assertDatabaseHas('replacements', ['id' => $id, 'status' => 'approved', 'reservation_id' => null]);
        $this->assertDatabaseMissing('stock_reservations', ['reference_type' => 'replacement']);
        $offer->inventory()->update(['quantity_on_hand' => $before]);
        if (getenv('QA_REPLACEMENT_ONLY')) {
            return;
        }
        $shipmentUrl = $sellerUrl.'/replacements/'.$id;
        $this->postJson($shipmentUrl, ['reference' => 'QA-1'], $this->authHeaders($outsider))->assertForbidden();
        $this->postJson($shipmentUrl, ['reference' => 'invalid'], $staff)->assertUnprocessable();
        $this->postJson($shipmentUrl, ['reference' => 'QA-1'], $staff)->assertOk()->assertJsonPath('data.status', 'replacement_sent');
        DB::table('marketplace_preferences')->insert([
            'actor_id' => $admin->id,
            'settings' => json_encode(['display_labels' => ['replacement_sent' => ['label' => 'Replacement dispatched', 'active' => true]]], JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
        $this->getJson($sellerUrl.'/orders', $staff)->assertOk()->assertSee('QA-1')->assertSee('Replacement dispatched');
        $this->getJson($orderUrl, $buyer)->assertJsonPath('data.seller_orders.0.items.0.replacement.status', 'replacement_sent')->assertSee('QA-1');
        $this->getJson($orderUrl, $this->authHeaders($outsider))->assertNotFound()->assertDontSee('QA-1');
        $this->assertReplacementDenied(409, fn () => $service->ship($owner, $id, 'QA-2'));
        $this->assertSame($before - 1, $offer->inventory()->firstOrFail()->quantity_on_hand);
        $this->assertDatabaseHas('replacements', ['id' => $id, 'shipment_reference' => 'QA-1', 'status' => 'shipped']);
        $this->assertSame(3, DB::table('marketplace_audits')->where('action', 'like', 'synthetic.replacement.%')->count());
        $this->postJson('/api/v1/order-items/'.$item.'/returns', ['quantity' => 1, 'reason' => 'Defect'], $buyer)->assertConflict();
        DB::table('replacements')->where('id', $id)->update(['reservation_id' => null]);
        $this->getJson($orderUrl, $buyer)->assertJsonPath('data.seller_orders.0.items.0.replacement.status', 'review')
            ->assertDontSee('Replacement dispatched')->assertDontSee('QA-1');
    }

    private function assertReplacementDenied(int $status, callable $operation): void
    {
        try {
            $operation();
            $this->fail('Replacement operation unexpectedly succeeded.');
        } catch (HttpExceptionInterface $error) {
            $this->assertSame($status, $error->getStatusCode());
        }
    }

    public function test_operations_session_reviews_a_delivered_return_without_duplicate_restock(): void
    {
        Http::preventStrayRequests();
        [$owner,$seller,$product,$offer] = $this->purchasableOffer();
        $this->configureRazorpayCheckout($offer);
        config(['marketplace.priced_checkout_placement_enabled' => true, 'marketplace.cod_enabled' => true, 'razorpay.enabled' => false, 'marketplace.returns.categories.'.$product->category_id => 7, 'marketplace.cod.refunds' => 'manual']);
        $customer = User::factory()->create();
        $buyer = $this->authHeaders($customer);
        $staff = $this->authHeaders($owner);
        $this->postJson('/api/v1/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 1], $buyer)->assertCreated();
        $quote = $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $buyer)->assertCreated();
        $receipt = $this->postJson('/api/v1/checkout/'.$quote->json('data.public_id').'/place', ['payment_method' => 'cod'], $buyer)->assertCreated();
        $group = $receipt->json('data.seller_orders.0');
        $path = '/api/v1/seller/accounts/'.$seller->id.'/orders/'.$group['id'];
        foreach (['accepted', 'processing', 'packed'] as $status) {
            $this->patchJson($path.'/status', compact('status'), $staff)->assertOk();
        }
        $this->postJson($path.'/shipments', ['carrier_name' => 'Fixture', 'tracking_number' => 'ABC'], $staff)->assertCreated();
        foreach (['shipped', 'delivered'] as $status) {
            $this->patchJson($path.'/status', compact('status'), $staff)->assertOk();
        }
        $returnPath = '/api/v1/order-items/'.$group['items'][0]['id'].'/returns';
        DB::table('marketplace_preferences')->insert(['actor_id' => $owner->id, 'settings' => json_encode(['return_reasons' => ['faulty' => 'required', 'other' => 'disabled']]), 'created_at' => now()]);
        $this->postJson($returnPath, ['quantity' => 1, 'reason_code' => 'other', 'reason' => 'Damaged'], $buyer)->assertUnprocessable()->assertJsonValidationErrors('reason_code', 'error.fields');
        $this->postJson($returnPath, ['quantity' => 1, 'reason_code' => 'faulty'], $buyer)->assertUnprocessable()->assertJsonValidationErrors('reason', 'error.fields');
        $case = $this->postJson($returnPath, ['quantity' => 1, 'reason_code' => 'faulty', 'reason' => 'Damaged'], $buyer)->assertCreated()->json('data.id');
        $this->assertDatabaseHas('adjustment_events', ['order_adjustment_id' => $case, 'reason' => '[faulty] Faulty - Damaged']);
        $this->postJson('/api/v1/admin/seller-orders/'.$group['id'].'/collection', ['reference' => 'QA-COLLECTION', 'amount' => '125.50'], $this->adminHeaders())->assertCreated();
        $url = '/admin/cases/'.$case;
        $this->app['auth']->shouldUse('web');
        foreach (['finance_admin', 'operations_admin'] as $role) {
            $actor = User::factory()->create();
            $actor->roles()->attach(Role::where('name', $role)->firstOrFail());
            $this->post('/admin/login', ['email' => $actor->email, 'password' => 'password'])->assertRedirect('/admin');
            if ($role === 'finance_admin') {
                $this->post($url, ['status' => 'accepted'])->assertForbidden();
                $this->get($url.'/evidence')->assertForbidden();
                $this->post('/admin/logout')->assertRedirect();
            }
        }
        $this->withoutVite()->get('/admin/orders/'.$receipt->json('data.id'))->assertOk()->assertSee('Record case decision');
        $this->assertSame(1, $this->get('/admin')->assertOk()->viewData('metrics')['Open returns']);
        $data = ['current_password' => 'password', 'reason' => 'Inspected fixture'];
        $this->post($url, ['status' => 'replacement_sent'] + $data)->assertSessionHasErrors('status');
        $this->assertDatabaseMissing('adjustment_events', ['order_adjustment_id' => $case, 'status' => 'replacement_sent']);
        $this->assertDatabaseCount('shipments', 1);
        $this->post($url, ['status' => 'approved'] + $data)->assertConflict();
        foreach (['accepted', 'received', 'refund_pending', 'approved'] as $status) {
            $this->post($url, ['status' => $status, 'restock' => $status === 'refund_pending'] + $data)->assertSessionHas('status');
        }
        $this->assertReplacementDenied(409, fn () => app(Replacements::class)->request($customer, $group['items'][0]['id'], 1));
        $this->assertDatabaseCount('replacements', 0);
        $offer->inventory->movements()->create(['movement_type' => 'stock_in', 'actor_id' => $owner->id, 'reference_type' => 'order_adjustment', 'reference_id' => (string) $case, 'quantity_before' => 18, 'quantity_after' => 20, 'quantity_change' => 2, 'reason' => 'Unrelated receipt']);
        $this->get('/admin/orders/'.$receipt->json('data.id'))->assertOk()->assertSee('Completed manual COD refund reference')->assertSee('Units restored for case #'.$case.' · 1');
        $refund = ['status' => 'refunded', 'reference' => 'QA-RETURN'] + $data;
        $this->post($url, $refund)->assertSessionHas('status');
        $this->post($url, $refund)->assertConflict();
        $this->assertSame(0, $this->get('/admin')->assertOk()->viewData('metrics')['Open returns']);
        $this->assertDatabaseHas('inventory_items', ['seller_offer_id' => $offer->id, 'quantity_on_hand' => 20]);
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.case.decide', 'transition' => 'refunded']);
        Http::assertNothingSent();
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
        $statement = DB::table('seller_settlements')->insertGetId(['seller_account_id' => $seller->id, 'created_by' => $seller->users()->first()->id, 'status' => 'approved', 'net_minor' => 11295]);
        $payout['seller_settlement_id'] = $statement;
        $this->postJson($base.'/payouts', $payout, $staff)->assertConflict();
        foreach (DB::table('seller_ledger')->where('seller_account_id', $seller->id)->pluck('id') as $entry) {
            DB::table('settlement_entries')->insert(['seller_settlement_id' => $statement, 'ledger_id' => $entry, 'claimed_ledger_id' => $entry]);
        }
        $this->postJson($base.'/payouts', ['seller_settlement_id' => 999] + $payout, $staff)->assertConflict();
        $first = $this->postJson($base.'/payouts', ['request_key' => (string) Str::uuid()] + $payout, $staff)->assertCreated()->json('data.id');
        $this->postJson($base.'/payouts', $payout, $staff)->assertConflict();
        $this->patchJson('/api/v1/admin/payouts/'.$first, ['status' => 'rejected'] + $reason, $financeAdmin)->assertOk();
        $this->getJson($base.'/finance', $staff)->assertOk()->assertJsonPath('data.balance.reserved', 0);
        $payoutId = $this->postJson($base.'/payouts', $payout, $staff)->assertCreated()->json('data.id');
        $this->postJson($base.'/payouts', $payout, $staff)->assertConflict();
        $this->getJson($base.'/finance', $staff)->assertOk()->assertJsonPath('data.balance.available', 0)->assertJsonPath('data.balance.reserved', 11295)->assertJsonPath('data.statement.closing_unreserved_minor', 0);
        $this->getJson($base.'/finance?format=csv', $other)->assertNotFound();
        $this->getJson($base.'/finance?format=xlsx', $staff)->assertOk()->assertDownload();
        $this->getJson($base.'/finance?from=2030-01-01&to=2026-01-01', $staff)->assertUnprocessable();
        $this->patchJson('/api/v1/admin/payouts/'.$payoutId, ['status' => 'approved'] + $reason, $staff)->assertForbidden();
        $this->patchJson('/api/v1/admin/payouts/'.$payoutId, ['status' => 'approved'] + $reason, $financeAdmin)->assertOk();
        $instruction = "/api/v1/admin/payouts/$payoutId/instructions";
        $this->getJson($instruction, $staff)->assertForbidden();
        foreach ([1, 2] as $attempt) {
            $this->getJson($instruction, $financeAdmin)->assertOk()->assertJsonPath('data.reference', $payout['request_key'])->assertJsonPath('data.profile_id', $profile)->assertJsonPath('data.amount_minor', 11295)->assertDontSee('12345678');
        }
        $this->assertDatabaseCount('payout_events', 4);
        $this->getJson('/api/v1/admin/audits', $staff)->assertForbidden();
        $this->getJson('/api/v1/admin/audits', $admin)->assertOk()->assertJsonFragment(['transition' => 'refunded'])->assertDontSee('COD-RETURN-1')->assertDontSee('Defect');
        $this->travel(3)->days();
        $this->postJson($return, ['quantity' => 1] + $reason, $buyer)->assertConflict();
        $reviewer = User::factory()->create();
        $reviewer->roles()->attach(Role::where('name', 'super_admin')->firstOrFail());
        $this->app['auth']->shouldUse('web');
        $this->post('/admin/login', ['email' => $reviewer->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->withoutVite()->get('/admin?balance_seller='.$seller->id)->assertOk()->assertSee('Reserved for payouts · INR 112.95')->assertSee('Available after reservations · INR 0.00');
        $this->get('/admin/balances/'.$seller->id)->assertOk()->assertSee('****'.substr($payout['request_key'], -6))->assertSee('Available after reservations · INR 0.00')->assertDontSee('12345678');
        $this->get('/admin/finance/ledger?entry_type=reversal&seller_account_id='.$seller->id)
            ->assertOk()->assertViewHas('records', fn ($rows) => $rows->total() > 0 && $rows->first()->amount_minor < 0 && $rows->first()->order_adjustment_id !== null);
        $this->get('/admin/finance/payouts?request_key=missing')->assertOk()->assertViewHas('records', fn ($records) => $records->isEmpty());
        $this->get('/admin/finance/payouts')->assertOk()->assertDontSee($payout['request_key'])->assertSee('****5678')->assertDontSee('12345678');
        $this->post('/admin/finance/payouts/'.$payoutId, ['status' => 'approved', 'reason' => 'Duplicate', 'current_password' => 'password'])->assertConflict();
        $this->get('/admin/sellers')->assertOk()->assertSee('Orders with a return request 1')->assertSee('Delivered · 1')->assertDontSee('12345678');
        $this->get('/admin/orders/'.$receipt->json('data.id'))->assertOk()->assertSee('refunded')->assertSee('Download credit note')->assertDontSee('COD-RETURN-1');
        $this->get("/admin/cases/$id/evidence")->assertOk();
        $this->post("/admin/cases/$id", ['current_password' => 'password', 'status' => 'approved', 'reason' => 'Replay'])->assertConflict();
        $reviews = '/admin/ratings?product_id='.$product->id;
        $this->get($reviews)->assertOk()->assertSee('Edited review');
        $row = DB::table('product_reviews')->sole();
        $this->get($reviews.'&rating='.$row->rating.'&sort=highest')->assertOk()->assertSee('Edited review');
        $this->get($reviews.'&rating='.($row->rating === 1 ? 2 : 1))->assertOk()->assertSee('No matching reviews.');
        $this->getJson('/admin/ratings?rating=6&sort=bad')->assertUnprocessable()->assertJsonValidationErrors(['rating', 'sort']);
        $url = '/admin/ratings/'.$row->id;
        $decision = ['status' => 'approved', 'reason' => 'Checked purchase', 'revision' => ReviewController::revision($row)];
        $this->post($url, ['revision' => str_repeat('0', 64)] + $decision)->assertConflict();
        $this->post($url, $decision)->assertSessionHas('status');
        $this->post($url, ['status' => 'hidden', 'revision' => ReviewController::revision(DB::table('product_reviews')->sole())] + $decision)->assertSessionHas('status');
        $this->get($reviews)->assertOk()->assertSee('Checked purchase');
        $this->get('/products/'.$product->slug)->assertDontSee('Edited review');
        $url = '/admin/offers/'.$offer->id;
        $suspend = ['status' => 'suspended', 'reason' => 'Incorrect listing'];
        $this->post($url, $suspend)->assertSessionHas('status');
        $this->post($url, $suspend)->assertConflict();
        $this->assertDatabaseHas('catalogue_moderation_events', ['seller_offer_id' => $offer->id, 'previous' => 'active', 'status' => 'suspended']);
        $this->post('/admin/logout')->assertRedirect();
        foreach (['activate', 'deactivate'] as $action) {
            $this->postJson("/api/v1/seller/accounts/$seller->id/offers/$offer->id/$action", [], $staff)->assertConflict();
        }
        $this->assertSame('suspended', $offer->fresh()->status);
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
        $customer = User::factory()->create();
        $buyer = $this->authHeaders($customer);
        $admin = $this->adminHeaders();
        Queue::fake();
        config(['mail.default' => 'order_capture', 'mail.mailers.order_capture' => ['transport' => 'array']]);
        $recipients = [$customer];
        foreach ([1, 2] as $number) {
            [$recipient, $seller, $product, $offer] = $this->purchasableOffer();
            $recipients[] = $recipient;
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
        foreach ($recipients as $recipient) {
            DB::table('notification_preferences')->insert(['user_id' => $recipient->id, 'email' => true, 'updated_at' => now()]);
        }
        $receipt = $this->postJson($place, $payment, $buyer)->assertCreated()->assertJsonPath('data.payment_status', 'pending')->assertJsonCount(2, 'data.seller_orders');
        $placed = Order::findOrFail($receipt->json('data.id'));
        $notices = app(OrderNotices::class);
        $notices->confirmed($placed);
        $emails = DB::table('notice_deliveries')->where('channel', 'email')->get();
        $this->assertCount(3, $emails);
        $transport = Mail::mailer()->getSymfonyTransport();
        foreach ($emails as $delivery) {
            $job = new DeliverOrderNotice($delivery->id);
            $job->handle($notices);
            $job->handle($notices);
            $mail = $transport->messages()->last()->getOriginalMessage();
            $this->assertSame(User::findOrFail($delivery->user_id)->email, $mail->getTo()[0]->getAddress());
            $this->assertEmpty($mail->getAttachments());
            if ($delivery->user_id === $customer->id) {
                $this->assertStringContainsString('432.19', $mail->getTextBody());
                $this->assertStringContainsString('Payment status: pending', $mail->getTextBody());
            }
            foreach ($placed->sellerOrders as $sale) {
                $visible = $delivery->user_id === $customer->id || $sale->sellerAccount->users->contains('id', $delivery->user_id);
                $this->assertSame($visible, str_contains($mail->getTextBody(), $sale->seller_order_number));
            }
        }
        $this->assertCount(3, $transport->messages());
        $this->withoutVite()->get('/account')->assertOk()->assertSeeInOrder([
            route('storefront.support'), route('storefront.seller'), route('storefront.notifications'), route('storefront.orders'),
        ], false);
        $this->getJson('/api/v1/orders?q='.$placed->order_number.'&page=2', $buyer)
            ->assertOk()->assertJsonPath('data.current_page', 2)->assertJsonCount(0, 'data.data')->assertJsonPath('data.total', 1);
        $this->getJson('/api/v1/orders/'.$placed->id, $buyer)->assertOk()
            ->assertJsonCount(2, 'data.seller_orders')->assertJsonPath('data.included_gst', '24.75')
            ->assertJsonPath('data.pricing_snapshot.exclusive_tax_total', '30.69')
            ->assertJsonPath('data.shipping_address_snapshot', $placed->shipping_address_snapshot)
            ->assertJsonMissingPath('data.histories.0.actor_id')->assertJsonMissingPath('data.seller_orders.0.items.0.variant');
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
        $this->assertDatabaseHas('seller_ledger', [
            'seller_order_id' => $line['seller_order_id'], 'commission_minor' => null, 'hold_days' => null,
        ]);
        $this->assertDatabaseCount('invoice_versions', 0);
        $offer->variant()->update(['name' => 'Changed size']);
        $this->postJson($reorder, ['quantity' => 1], $buyer)->assertUnprocessable();
        $offer->variant()->update(['name' => $line['variant_name']]);
        $product->update(['status' => 'pending_review']);
        $this->getJson('/api/v1/orders/'.$receipt->json('data.id'), $buyer)
            ->assertOk()->assertJsonMissing(['product_url' => route('storefront.product', $product->slug)])
            ->assertJsonFragment(['product_name' => $line['product_name']]);
        $this->postJson($reorder, ['quantity' => 1], $buyer)->assertUnprocessable();
        $product->update(['status' => 'approved']);
        $originalSku = $offer->seller_sku;
        $offer->update(['seller_sku' => 'CHANGED-SKU']);
        $this->postJson($reorder, ['quantity' => 1], $buyer)->assertUnprocessable();
        $offer->update(['seller_sku' => $originalSku, 'price' => 0]);
        $this->postJson($reorder, ['quantity' => 1], $buyer)->assertUnprocessable();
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
        $operator = User::factory()->create();
        $operator->roles()->attach(Role::where('name', 'operations_admin')->firstOrFail());
        $this->app['auth']->shouldUse('web');
        $this->post('/admin/login', ['email' => $operator->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->withoutVite()->get('/admin/orders/'.$receipt->json('data.id'))->assertOk()->assertSee('Review cancellation');
        $webReview = '/admin/cancellations/'.$line['seller_order_id'];
        $decline = ['status' => 'declined', 'reason' => 'Verify request'];
        $this->post($webReview, $decline)->assertSessionHasErrors('current_password');
        $this->post($webReview, $decline + ['current_password' => 'password'])->assertSessionHas('status');
        $this->post($webReview, $decline + ['current_password' => 'password'])->assertConflict();
        $this->post('/admin/logout')->assertRedirect();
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
        $this->assertDatabaseCount('invoice_versions', 1);
        $file = $this->postJson($documents, $selection, $buyer)->assertOk();
        $this->assertDatabaseHas('invoice_versions', ['document_key' => 'invoice-'.$first['seller_order_id']]);
        $this->assertStringStartsWith('%PDF-', $file->getContent());
        $this->postJson($documents, $selection, $buyer)->assertOk()->assertHeader('Content-Disposition', $file->headers->get('Content-Disposition'));
        $adjustmentId = DB::table('order_adjustments')->where('seller_order_id', $first['seller_order_id'])->where('status', 'adjusted')->value('id');
        $this->postJson($documents, $selection + ['credit_id' => $adjustmentId], $buyer)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->postJson($documents, ['seller_order_id' => $line['seller_order_id'], 'credit_id' => $adjustmentId], $buyer)->assertNotFound();
        $issuer = SellerOrder::findOrFail($first['seller_order_id'])->sellerAccount;
        $issuerOwner = $issuer->users()->wherePivot('membership_role', 'owner')->firstOrFail();
        $issuerHeaders = $this->authHeaders($issuerOwner);
        $invoices = DB::table('notice_deliveries')->where('channel', 'email')->where('event_key', 'like', 'invoice-%')->get();
        $this->assertCount(2, $invoices);
        foreach ($invoices as $invoiceMail) {
            $this->assertContains($invoiceMail->user_id, [$customer->id, $issuerOwner->id]);
            (new DeliverOrderNotice($invoiceMail->id))->handle($notices);
            $email = $transport->messages()->last()->getOriginalMessage();
            $this->assertSame(User::findOrFail($invoiceMail->user_id)->email, $email->getTo()[0]->getAddress());
            $this->assertCount(1, $email->getAttachments());
            $bytes = $email->getAttachments()[0]->getBody();
            $this->assertStringStartsWith('%PDF-', $bytes);
            $this->assertStringContainsString('%%EOF', $bytes);
            $this->assertStringContainsString('/Type /Page', $bytes);
            if ($reader = (new ExecutableFinder)->find('pdftotext')) {
                $input = tempnam(sys_get_temp_dir(), 'invoice');
                $output = tempnam(sys_get_temp_dir(), 'extracted');
                try {
                    file_put_contents($input, $bytes);
                    (new Process([$reader, $input, $output]))->mustRun();
                    $text = file_get_contents($output);
                } finally {
                    unlink($input);
                    unlink($output);
                }
                foreach ($placed->sellerOrders as $sale) {
                    $this->assertSame($sale->id === $first['seller_order_id'], str_contains($text, $sale->seller_order_number));
                }
            }
        }
        $style = '/api/v1/seller/accounts/'.$issuer->id.'/email-style';
        $this->postJson($style, ['style' => 'branded', 'revision' => 0], $owner)->assertNotFound();
        $this->postJson($style, ['style' => 'branded', 'revision' => 0, 'recipient' => 'other@example.test'], $issuerHeaders)->assertUnprocessable();
        $this->postJson($style, ['style' => 'branded', 'revision' => 0], $issuerHeaders)->assertOk();
        $this->postJson($style, ['style' => 'platform', 'revision' => 0], $issuerHeaders)->assertConflict();
        $credit = $selection + ['credit_id' => $adjustmentId];
        $unrelated = $this->authHeaders(User::factory()->create());
        foreach ([$selection, $credit] as $requestData) {
            $this->postJson($documents, $requestData, $unrelated)->assertNotFound();
            $this->postJson($documents, $requestData)->assertUnauthorized();
        }
        $this->postJson($documents, ['credit_id' => $adjustmentId], $buyer)->assertUnprocessable();
        $this->postJson($documents, ['seller_order_id' => 0], $buyer)->assertUnprocessable();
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
        $finance = User::factory()->create();
        $finance->roles()->attach(Role::where('name', 'finance_admin')->firstOrFail());
        $this->app['auth']->shouldUse('web');
        $this->post('/admin/login', ['email' => $finance->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->withoutVite()->get('/admin')->assertOk()
            ->assertSee('GMV 376.50')->assertSee('Order totals 432.19')->assertSee('<meter', false)
            ->assertDontSee('Completed refunds')->assertDontSee('Recent orders');
        $this->get('/admin?until=2000-01-01')->assertOk()->assertDontSee('432.19');
        $this->get('/admin/balances/'.$issuer->id)->assertOk()->assertSee('Seller-specific commission history')->assertSee('Balance withheld for reconciliation');
        $this->post('/admin/orders/'.$receipt->json('data.id').'/document', $selection)->assertForbidden();
        $operator = User::factory()->create();
        $operator->roles()->attach(Role::where('name', 'operations_admin')->firstOrFail());
        $this->actingAs($operator, 'web')->get('/admin/orders/'.$receipt->json('data.id'))->assertOk()->assertSee('Download seller invoice')->assertSee('Line discount 20.00')->assertSee('Line discount 10.00')->assertSee('CGST')
            ->assertSee('Back to orders')->assertSee('GST included')->assertSee('Additional GST')->assertSee('Total GST')
            ->assertSee('Payment status')->assertSee('Status history');
        $this->get('/admin/balances/'.$issuer->id)->assertForbidden();
        $this->post('/admin/orders/'.$receipt->json('data.id').'/document', $selection)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $download = '/admin/orders/'.$receipt->json('data.id').'/document';
        $versions = DB::table('invoice_versions')->orderBy('id')->pluck('snapshot')->all();
        $pdf = $this->post($download, $credit)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertTrue($pdf->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($pdf->headers->hasCacheControlDirective('private'));
        $this->post($download, ['seller_order_id' => $line['seller_order_id'], 'credit_id' => $adjustmentId])->assertNotFound();
        $this->assertSame($versions, DB::table('invoice_versions')->orderBy('id')->pluck('snapshot')->all());
        $audit = DB::table('marketplace_audits')->where('actor_id', $operator->id)->where('action', 'admin.document.access')->orderBy('id')->pluck('entities');
        $this->assertCount(2, $audit);
        $this->assertEquals(['order' => $receipt->json('data.id')] + $credit, json_decode($audit->last(), true));

        $this->get('/admin/orders?format=csv')->assertForbidden();
        $super = User::factory()->create();
        $super->roles()->attach(Role::where('name', 'super_admin')->firstOrFail());
        $this->get('/admin/orders?format=xlsx&from=2026-12-01&until=2026-11-30')->assertSessionHasErrors('until');
        $url = '/admin/orders?seller='.$issuer->id.'&format=';
        $csv = $this->actingAs($super, 'web')->get($url.'csv')->assertOk()->streamedContent();
        $this->assertCount(2, explode("\n", trim($csv)));
        $this->assertStringContainsString('432.19', $csv);
        $this->assertStringNotContainsString('address', $csv);
        $this->assertStringStartsWith('PK', $this->get($url.'xlsx')->assertOk()->streamedContent());
        $this->assertCount(1, explode("\n", trim($this->get($url.'csv&until=2000-01-01')->assertOk()->streamedContent())));
        $this->assertDatabaseHas('marketplace_audits', ['actor_id' => $super->id, 'action' => 'admin.orders.export']);
        $overview = $this->get('/admin')->assertOk();
        $metrics = $overview->viewData('metrics');
        $links = $overview->viewData('links');
        $this->assertCount(count($metrics), $links);
        foreach ($links as $label => $destination) {
            $key = match ($label) {
                'Customers' => 'customers',
                'Low-stock offers' => 'items',
                default => 'records',
            };
            $this->assertSame($metrics[$label], $this->get($destination)->assertOk()->viewData($key)->total(), $label);
        }
        $filtered = $this->get('/admin?seller_account_id='.$issuer->id)->assertOk();
        $this->assertSame(0, $filtered->viewData('metrics')['Orders']);
        $this->assertSame(0, $this->get($filtered->viewData('links')['Orders'])->assertOk()->viewData('records')->total());
        $id = $receipt->json('data.id');
        $this->actingAs($operator, 'web')->get('/admin/finance/credit-notes')->assertForbidden();
        $this->actingAs($finance, 'web');
        $taxUrl = '/admin/finance/seller-gst?order_id='.$id;
        $taxRows = $this->get($taxUrl)->assertOk()->viewData('records')->items();
        $this->assertCount(2, $taxRows);
        $this->assertNotEquals($taxRows[0]->seller_account_id, $taxRows[1]->seller_account_id);
        $parts = Order::findOrFail($id)->pricing_snapshot['gst'];
        foreach (['cgst', 'sgst', 'utgst', 'igst'] as $field) {
            $this->assertSame(CheckoutPricing::minor($parts[$field]),
                array_sum(array_map(fn (object $row): int => CheckoutPricing::minor($row->$field), $taxRows)));
        }
        $filteredTax = $taxUrl.'&seller_account_id='.$taxRows[0]->seller_account_id;
        $taxCsv = $this->get($filteredTax.'&format=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString($taxRows[0]->seller_order_number, $taxCsv);
        $this->assertStringNotContainsString($taxRows[1]->seller_order_number, $taxCsv);
        $this->assertStringStartsWith('PK', $this->get($filteredTax.'&format=xlsx')->assertOk()->streamedContent());
        foreach (['issued-invoices' => 'invoice-', 'order-summaries' => 'summary-', 'credit-notes' => 'credit-'] as $section => $prefix) {
            $stored = DB::table('invoice_versions')->where('document_key', 'like', $prefix.'%')->firstOrFail();
            $register = '/admin/finance/'.$section.'?number='.urlencode($stored->number);
            $this->get($register)->assertOk()->assertSee($stored->number)->assertViewHas('records', fn ($records) => $records->total() === 1 && ! property_exists($records->first(), 'snapshot'));
            $csv = $this->get($register.'&format=csv')->assertOk()->streamedContent();
            $this->assertStringContainsString($stored->number, $csv);
            if ($section === 'credit-notes') {
                $credit = $this->get($register)->assertOk()->assertSee('Credit amount matched')->assertSee('Credit issued')->viewData('records')->first();
                $report = '/admin/finance/invoice-gst?seller_account_id='.$issuer->id.'&order_id='.$id;
                $this->get($report)->assertOk()->assertSee('Review invoice or credits')->assertDontSee('Net GST');
                $this->assertSame((int) DB::table('order_adjustments')->where('id', $adjustmentId)->value('amount_minor'), $credit->credit_minor);
                $document = json_decode(Crypt::decryptString($stored->snapshot), true, flags: JSON_THROW_ON_ERROR);
                $creditedGroup = $document['groups'][0];
                foreach (['cgst', 'sgst', 'utgst', 'igst'] as $component) {
                    $expected = array_sum(array_column(array_column($creditedGroup['rows'], 'parts'), $component)) + ($creditedGroup['freight'][$component] ?? 0);
                    $this->assertSame($expected, $credit->{$component.'_minor'});
                }
                $review = app(CreditNoteReview::class);
                $copy = clone $stored;
                $copy->seller_account_id = $credit->seller_account_id;
                $copy->order_reference = Order::findOrFail($stored->order_id)->order_number;
                $copy->group_reference = DB::table('seller_orders')->where('id', $stored->seller_order_id)->value('seller_order_number');
                $copy->adjusted_minor = $credit->credit_minor;
                $this->assertSame($credit->credit_minor, $review->project($copy)->credit_minor);
                $copy->adjusted_minor++;
                $this->assertNull($review->project($copy)->credit_minor);
                $copy->adjusted_minor = $credit->credit_minor;
                $copy->snapshot = 'unreadable';
                $rejected = $review->project($copy);
                $this->assertSame('Review credit history', $rejected->review);
                $this->assertNull($rejected->igst_minor);
                $this->assertFalse(property_exists($rejected, 'snapshot'));
                $this->assertStringNotContainsString($stored->snapshot, $csv);
                $this->assertStringContainsString('Credit amount matched', $csv);
            }
            if ($section === 'order-summaries') {
                $this->assertStringNotContainsString('seller_account_id', $csv);
            } else {
                $owner = DB::table('seller_orders')->where('id', $stored->seller_order_id)->value('seller_account_id');
                $this->assertNotNull($owner);
                $this->assertStringContainsString('seller_account_id', $csv);
                $this->get($register.'&seller_account_id='.$owner)->assertOk()->assertSee($stored->number);
                $excluded = $register.'&seller_account_id='.($owner + 1);
                $this->get($excluded)->assertOk()->assertSee('No matching records.');
                $this->assertStringNotContainsString($stored->number, $this->get($excluded.'&format=csv')->assertOk()->streamedContent());
            }
            $this->assertStringNotContainsString('snapshot', $csv);
        }
        $this->assertDatabaseCount('invoice_versions', 3);
        $remaining = DB::table('order_adjustments')->where('seller_order_id', $first['seller_order_id'])
            ->where('status', 'adjusted')->where('id', '!=', $adjustmentId)->sole();
        $this->actingAs($operator, 'web')->post($download, $selection + ['credit_id' => $remaining->id])->assertOk();
        $reconciled = $this->actingAs($finance, 'web')->get($report)->assertOk()->assertSee('Reconciled')->viewData('records')->first();
        $this->assertSame($reconciled->invoice_amount_minor, $reconciled->credit_amount_minor);
        $this->assertSame(0, $reconciled->net_amount_minor);
        foreach (['cgst', 'sgst', 'utgst', 'igst'] as $key) {
            $this->assertSame($reconciled->{'invoice_'.$key.'_minor'}, $reconciled->{'credit_'.$key.'_minor'});
            $this->assertSame(0, $reconciled->{'net_'.$key.'_minor'});
        }
        $publish = "/admin/orders/$id/customer-notes";
        $message = ['body' => '<b>Order update</b>', 'publish' => 1];
        $this->actingAs($finance, 'web')->post($publish, $message)->assertForbidden();
        $this->actingAs($operator, 'web')->post($publish, ['body' => 'Unconfirmed'])->assertSessionHasErrors('publish');
        $this->post("/admin/notes/order/$id", ['body' => 'Private staff memo'])->assertSessionHas('status');
        $this->post($publish, $message)->assertSessionHas('status');
        $this->get('/admin/orders/'.$receipt->json('data.id'))->assertOk()->assertSee($message['body'])->assertSee('Private staff memo');
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.orders.publish', 'actor_id' => $operator->id]);
        $this->post('/admin/logout')->assertRedirect();
        $this->getJson("/api/v1/orders/$id", $this->authHeaders(User::factory()->create()))->assertNotFound();
        $this->getJson("/api/v1/orders/$id", $buyer)->assertOk()->assertJsonCount(1, 'data.customer_notes')->assertJsonPath('data.customer_notes.0.body', $message['body'])->assertJsonMissingPath('data.customer_notes.0.author_id')->assertDontSee('Private staff memo');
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

    public function test_settings_pause_filters_quotes_and_blocks_stale_placement_without_enabling_disabled_methods(): void
    {
        Http::preventStrayRequests();
        [, , , $offer] = $this->purchasableOffer();
        $this->configureRazorpayCheckout($offer);
        config(['marketplace.cod_enabled' => true, 'marketplace.priced_checkout_placement_enabled' => true]);
        $headers = $this->guestCart($offer);
        $quote = $this->postJson('/api/v1/checkout/quote', $this->quoteInput(), $headers)->assertCreated()->assertJsonPath('data.payment_methods', ['cod', 'online']);
        $path = '/api/v1/checkout/'.$quote->json('data.public_id');
        $actor = User::factory()->create();
        foreach (['online' => ['cod'], 'cod' => ['online'], 'checkout' => []] as $pause => $available) {
            DB::table('marketplace_preferences')->insert(['actor_id' => $actor->id, 'settings' => json_encode(['pause_'.$pause => true]), 'created_at' => now()]);
            $this->getJson($path, $headers)->assertOk()->assertJsonPath('data.payment_methods', $available);
            $this->postJson($path.'/place', ['payment_method' => $pause === 'online' ? 'online' : 'cod'], $headers)->assertServiceUnavailable();
        }
        config(['marketplace.cod_enabled' => false, 'razorpay.enabled' => false]);
        DB::table('marketplace_preferences')->insert(['actor_id' => $actor->id, 'settings' => '{}', 'created_at' => now()]);
        $this->getJson($path, $headers)->assertOk()->assertJsonPath('data.payment_methods', []);
        $this->assertDatabaseCount('orders', 0);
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
