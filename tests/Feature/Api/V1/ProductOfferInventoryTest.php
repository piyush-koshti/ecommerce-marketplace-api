<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\SellerAccount;
use App\Models\SellerOffer;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshDatabase;
use Tests\TestCase;

class ProductOfferInventoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function approvedSeller(): array
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('name', 'seller_owner')->value('id'));
        $seller = SellerAccount::create([
            'legal_business_name' => 'Test Seller Pvt Ltd',
            'display_name' => 'Test Seller',
            'slug' => 'test-seller-'.$user->id,
            'status' => 'approved',
        ]);
        $seller->users()->attach($user->id, [
            'membership_role' => 'owner', 'status' => 'active', 'assigned_by' => $user->id,
        ]);

        return [$user, $seller];
    }

    public function test_duplicate_variant_edit_and_suspended_media_access_are_rejected(): void
    {
        [$user,$seller] = $this->approvedSeller();
        [$other,$different] = $this->approvedSeller();
        Sanctum::actingAs($user);
        Storage::fake('public');
        $url = "/api/v1/seller/accounts/{$seller->id}/products";
        $category = Category::create(['name' => 'Clothing', 'slug' => 'clothing']);
        $red = ['name' => 'Red', 'attribute_values' => ['colour' => 'Red', 'size' => 'M']];
        $input = ['category_id' => $category->id, 'slug' => 'cotton', 'name' => 'Cotton', 'variants' => [$red]];
        $id = $this->postJson($url, $input)->assertCreated()->json('data.id');
        $duplicate = ['name' => 'Second', 'attribute_values' => ['size' => 'm', 'colour' => 'red']];
        $this->putJson("$url/$id", ['variants' => [$duplicate], 'name' => 'Edited'] + $input)->assertUnprocessable();
        $this->assertDatabaseHas('products', ['id' => $id, 'name' => 'Cotton']);
        $this->assertDatabaseCount('product_variants', 1);
        $media = "$url/$id/media";
        $photo = $this->postJson($media, ['file' => UploadedFile::fake()->image('test.jpg')])->assertCreated()->json('data.id');
        $this->getJson("$media/$photo")->assertOk()->assertHeader('Content-Type', 'image/webp');
        Sanctum::actingAs($other);
        $this->getJson("$media/$photo")->assertNotFound();
        $this->deleteJson("/api/v1/seller/accounts/{$different->id}/products/$id/media/$photo")->assertNotFound();
        Sanctum::actingAs($user);
        $seller->update(['status' => 'suspended']);
        $this->getJson("$media/$photo")->assertForbidden();
        $this->deleteJson("$media/$photo")->assertForbidden();
    }

    public function test_seller_can_create_product_and_submit_for_review(): void
    {
        [$user, $seller] = $this->approvedSeller();
        Sanctum::actingAs($user);

        $category = Category::create(['name' => 'Books', 'slug' => 'books']);
        $response = $this->postJson("/api/v1/seller/accounts/{$seller->id}/products", [
            'category_id' => $category->id,
            'name' => 'Laravel Guide',
            'slug' => 'laravel-guide',
            'status' => 'approved', 'approved_by' => $user->id, 'moderation_note' => 'Self approval',
            'variants' => [['name' => 'Paperback', 'attribute_values' => ['format' => 'paperback']]],
        ])->assertCreated();

        $productId = $response->json('data.id');
        $this->assertDatabaseHas('products', [
            'id' => $productId, 'status' => 'draft', 'approved_by' => null, 'moderation_note' => null,
        ]);
        Storage::fake('public');
        $media = "/api/v1/seller/accounts/{$seller->id}/products/{$productId}/media";
        $first = $this->post($media, ['file' => UploadedFile::fake()->image('one.jpg', 60, 60)], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.mime_type', 'image/webp')->json('data.id');
        $second = $this->post($media, ['file' => UploadedFile::fake()->image('two.png', 40, 40)], ['Accept' => 'application/json'])->assertCreated()->json('data.id');
        $this->putJson($media, ['ids' => [$first, 999999]])->assertUnprocessable();
        $this->putJson($media, ['ids' => [$second, $first]])->assertOk()->assertJsonPath('data.0.id', $second);
        $this->deleteJson($media.'/'.$first)->assertOk();
        $this->postJson($media, ['file' => UploadedFile::fake()->image('large.jpg')->size(5121)])->assertUnprocessable();
        for ($index = 1; $index <= 9; $index++) {
            $this->postJson($media, ['file' => UploadedFile::fake()->image('photo.jpg')->size(5120)])->assertCreated();
        }
        $this->postJson($media, ['file' => UploadedFile::fake()->image('extra.png')])->assertUnprocessable();
        $this->assertCount(10, Storage::disk('public')->allFiles());
        $this->postJson("/api/v1/seller/accounts/{$seller->id}/products/{$productId}/submit")
            ->assertOk()->assertJsonPath('data.status', 'pending_review');
    }

    public function test_seller_cannot_read_another_sellers_product(): void
    {
        [$ownerA, $sellerA] = $this->approvedSeller();
        [$ownerB, $sellerB] = $this->approvedSeller();

        $category = Category::create(['name' => 'Books', 'slug' => 'books']);
        $product = Product::create([
            'created_by_seller_account_id' => $sellerA->id,
            'category_id' => $category->id,
            'created_by' => $ownerA->id,
            'name' => 'Private Product',
            'slug' => 'private-product',
            'status' => 'draft',
        ]);

        Sanctum::actingAs($ownerB);
        $this->getJson("/api/v1/seller/accounts/{$sellerB->id}/products/{$product->id}")
            ->assertNotFound();
    }

    public function test_only_admin_can_approve_a_submitted_product(): void
    {
        [$owner, $seller] = $this->approvedSeller();
        $category = Category::create(['name' => 'Books', 'slug' => 'books']);
        $product = Product::create([
            'created_by_seller_account_id' => $seller->id,
            'category_id' => $category->id,
            'created_by' => $owner->id,
            'name' => 'Review Product',
            'slug' => 'review-product',
            'moderation_note' => 'Review pending',
            'status' => 'pending_review',
        ]);

        Sanctum::actingAs($owner);
        $this->getJson("/api/v1/seller/accounts/$seller->id/products/$product->id")
            ->assertOk()->assertJsonPath('data.moderation_note', 'Review pending');
        $this->postJson("/api/v1/admin/products/{$product->id}/approve")->assertForbidden();

        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'operations_admin')->value('id'));
        Sanctum::actingAs($admin);
        $this->getJson('/api/v1/user')->assertOk()->assertJsonPath('data.workspaces.operations', true)->assertJsonPath('data.workspaces.audit', false);
        $this->get('/account/moderation')->assertOk()->assertSee('data-product-queue');
        $this->getJson('/api/v1/admin/products?status=pending_review')->assertOk()->assertJsonPath('data.data.0.id', $product->id)->assertJsonPath('data.data.0.moderation_note', 'Review pending');
        $this->getJson("/api/v1/admin/products/$product->id/images/9999")->assertNotFound();
        $this->postJson("/api/v1/admin/products/{$product->id}/approve")
            ->assertOk()->assertJsonPath('data.status', 'approved');
        $this->postJson("/api/v1/admin/products/$product->id/reject", ['reason' => 'Stale page'])->assertConflict();
    }

    public function test_seller_offer_starts_draft_and_inventory_adjustment_is_ledgered(): void
    {
        [$user, $seller] = $this->approvedSeller();
        $category = Category::create(['name' => 'Books', 'slug' => 'books']);
        $product = Product::create([
            'created_by_seller_account_id' => $seller->id,
            'category_id' => $category->id,
            'created_by' => $user->id,
            'name' => 'Inventory Product',
            'slug' => 'inventory-product',
            'status' => 'approved',
        ]);
        $variant = $product->variants()->create(['name' => 'Standard']);
        Sanctum::actingAs($user);

        $offerResponse = $this->postJson("/api/v1/seller/accounts/{$seller->id}/offers", [
            'product_variant_id' => $variant->id,
            'seller_sku' => 'SELLER-BOOK-001',
            'condition' => 'new',
            'price' => '499.00',
        ])->assertCreated()->assertJsonPath('data.status', 'draft');

        $offerId = $offerResponse->json('data.id');
        $this->postJson("/api/v1/seller/accounts/{$seller->id}/offers/{$offerId}/activate")->assertOk();

        $this->postJson("/api/v1/seller/accounts/{$seller->id}/offers/{$offerId}/inventory/adjust", [
            'quantity_change' => 10,
            'reason' => 'Opening stock',
        ])->assertOk()->assertJsonPath('data.quantity_on_hand', 10);

        $this->assertDatabaseHas('stock_movements', [
            'movement_type' => 'stock_in',
            'quantity_before' => 0,
            'quantity_after' => 10,
        ]);
    }

    public function test_inventory_cannot_be_reduced_below_reserved_quantity(): void
    {
        [$user, $seller] = $this->approvedSeller();
        $category = Category::create(['name' => 'Books', 'slug' => 'books']);
        $product = Product::create([
            'created_by_seller_account_id' => $seller->id,
            'category_id' => $category->id,
            'created_by' => $user->id,
            'name' => 'Reserved Product',
            'slug' => 'reserved-product',
            'status' => 'approved',
        ]);
        $variant = $product->variants()->create(['name' => 'Standard']);
        $offer = SellerOffer::create([
            'seller_account_id' => $seller->id,
            'product_variant_id' => $variant->id,
            'seller_sku' => 'RESERVED-001',
            'condition' => 'new',
            'price' => 100,
            'status' => 'active',
        ]);
        $inventory = $offer->inventory()->create([
            'quantity_on_hand' => 5, 'quantity_reserved' => 3,
        ]);

        Sanctum::actingAs($user);
        $this->postJson("/api/v1/seller/accounts/{$seller->id}/offers/{$offer->id}/inventory/adjust", [
            'quantity_change' => -3,
            'reason' => 'Incorrect count',
        ])->assertUnprocessable();
        $this->assertDatabaseHas('inventory_items', ['id' => $inventory->id, 'quantity_on_hand' => 5]);
    }
}
