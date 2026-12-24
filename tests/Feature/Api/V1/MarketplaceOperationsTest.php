<?php

namespace Tests\Feature\Api\V1;

use App\Jobs\ImportSellerInventory;
use App\Models\Category;
use App\Models\DataOperation;
use App\Models\Product;
use App\Models\Role;
use App\Models\SellerAccount;
use App\Models\SellerOffer;
use App\Models\User;
use App\Notifications\LowStockNotification;
use App\Services\Inventory\StockReservationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshDatabase;
use Tests\TestCase;

class MarketplaceOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
    }

    public function test_seller_can_queue_inventory_import_and_operation_is_owner_scoped(): void
    {
        Queue::fake();
        [$owner, $seller] = $this->approvedSeller();
        Sanctum::actingAs($owner);

        $response = $this->post("/api/v1/seller/accounts/{$seller->id}/inventory/import", [
            'file' => UploadedFile::fake()->createWithContent(
                'inventory.csv',
                "seller_sku,quantity_on_hand,reason\nSKU-100,12,Opening count\n"
            ),
        ], ['Accept' => 'application/json'])->assertAccepted();

        $operationId = $response->json('data.id');

        $this->assertDatabaseHas('data_operations', [
            'id' => $operationId,
            'user_id' => $owner->id,
            'seller_account_id' => $seller->id,
            'operation_type' => 'inventory_import',
            'status' => 'queued',
        ]);

        Queue::assertPushed(ImportSellerInventory::class);

        [$otherUser, $otherSeller] = $this->approvedSeller();
        Sanctum::actingAs($otherUser);

        $this->getJson("/api/v1/seller/accounts/{$otherSeller->id}/data-operations/{$operationId}")
            ->assertNotFound();
    }

    public function test_other_seller_and_viewer_cannot_access_or_mutate_private_operations(): void
    {
        [$owner,$seller,$offer,$stock] = $this->sellerWithInventory();
        [$second,$other] = $this->approvedSeller();
        $base = '/api/v1/seller/accounts/'.$seller->id;
        $own = '/api/v1/seller/accounts/'.$other->id;
        $id = $offer->id;
        Sanctum::actingAs($second);
        foreach (['/portal', '/offers', '/orders', '/finance', '/checkout-rules', '/products', '/offers/'.$id.'/inventory', '/reports/settlements?format=csv', '/reports/commissions?format=csv', '/reports/returns?format=csv', '/profiles/1/document'] as $url) {
            $this->getJson($base.$url)->assertNotFound();
        }
        foreach ([$base, $own] as $path) {
            $this->putJson("$path/offers/$id", ['price' => '1.00'])->assertNotFound();
            $this->postJson("$path/offers/$id/deactivate")->assertNotFound();
            $this->postJson("$path/offers/$id/inventory/adjust", ['quantity_change' => 10, 'reason' => 'Count'])->assertNotFound();
        }
        $this->postJson($base.'/payouts')->assertNotFound();
        $this->postJson($base.'/invite', ['email' => $owner->email])->assertForbidden();
        foreach (['shipping/400001', 'coupon/SALE'] as $rule) {
            $this->putJson("$base/checkout-rules/$rule", [])->assertNotFound();
        }
        $seller->users()->attach($second->id, ['membership_role' => 'staff', 'status' => 'active', 'permissions' => json_encode(['inventory.view', 'products.view'])]);
        $this->getJson("$base/offers/$id/inventory")->assertOk();
        $this->postJson("$base/offers/$id/deactivate")->assertForbidden();
        $this->postJson("$base/offers/$id/inventory/adjust", ['quantity_change' => 10, 'reason' => 'Count'])->assertForbidden();
        $this->getJson("$base/finance")->assertNotFound();
        $this->getJson($base)->assertForbidden();
        $this->patchJson("$base/staff/$second->id", ['status' => 'active', 'permissions' => ['inventory.manage']])->assertForbidden();
        $this->assertSame(10, $stock->fresh()->quantity_on_hand);
        $this->assertSame('active', $offer->fresh()->status);
    }

    public function test_product_tsv_import_is_reviewed_scoped_and_creates_only_drafts(): void
    {
        [$owner,$seller,$offer] = $this->sellerWithInventory();
        $base = "/api/v1/seller/accounts/$seller->id";
        $category = $offer->variant->product->category_id;
        $header = "seller_sku\tprice\tquantity_on_hand\treason\tname\tslug\tcategory_id\tbrand_id\tdescription\tvariant\tcondition\n";
        $row = "NEW1\t10.50\t8\tInitial\tShirt\tshirt\t$category\t\tCotton\tLarge\tnew\n";
        $upload = fn (string $rows, array $extra = []) => $this->post($base.'/bulk', ['file' => UploadedFile::fake()->createWithContent('new.tsv', $header.$rows)] + $extra, ['Accept' => 'application/json']);
        Sanctum::actingAs($owner);
        $upload($row.$row)->assertOk()->assertJsonPath('data.preview', null);
        $key = $upload($row)->assertOk()->assertJsonPath('data.valid', 1)->json('data.preview');
        $this->assertDatabaseMissing('products', ['slug' => 'shirt']);
        $upload($row, ['preview' => $key])->assertOk()->assertJsonPath('data.applied', 1);
        $upload($row, ['preview' => $key])->assertConflict();
        $new = $seller->offers()->where('seller_sku', 'NEW1')->firstOrFail();
        $this->assertSame('draft', $new->variant->product->status);
        $this->assertSame(8, $new->inventory->quantity_on_hand);
        $this->postJson("$base/offers/$new->id/activate")->assertUnprocessable();
        $this->getJson($base.'/reports/commissions?seller_account_id=999999&format=xlsx')->assertUnprocessable();
        $this->getJson($base.'/reports/commissions?from=2026-04-01&to=2026-03-31')->assertUnprocessable();
        foreach (['commissions', 'settlement-batches', 'payouts', 'reconciliation', 'catalogue'] as $report) {
            $this->assertStringStartsWith('PK', $this->getJson($base.'/reports/'.$report.'?format=xlsx&totals=1')->assertOk()->streamedContent());
        }
        $this->assertStringContainsString('NEW1', $this->getJson($base.'/reports/catalogue?format=csv')->assertOk()->streamedContent());
        [$other] = $this->approvedSeller();
        Sanctum::actingAs($other);
        $this->getJson($base.'/reports/catalogue?format=csv')->assertNotFound();
        $this->getJson($base.'/reports/reconciliation?format=xlsx')->assertNotFound();
    }

    public function test_bulk_preview_and_seller_reports_reject_cross_account_access(): void
    {
        [$owner,$seller,$offer,$inventory] = $this->sellerWithInventory();
        [$other] = $this->approvedSeller();
        $base = '/api/v1/seller/accounts/'.$seller->id;
        Sanctum::actingAs($other);
        $this->getJson($base.'/reports/inventory?format=csv')->assertNotFound();
        $this->postJson($base.'/bulk')->assertForbidden();
        Sanctum::actingAs($owner);
        $csv = "seller_sku,price,quantity_on_hand,reason\nSKU-100,{$offer->price},14,Restock\n";
        $file = fn () => UploadedFile::fake()->createWithContent('data.csv', $csv);
        $preview = $this->post($base.'/bulk', ['file' => $file()], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('data.valid', 1)->json('data.preview');
        $this->assertSame(10, $inventory->fresh()->quantity_on_hand);
        $this->post($base.'/bulk', ['file' => $file(), 'preview' => $preview], ['Accept' => 'application/json'])->assertOk();
        $this->assertSame(14, $inventory->fresh()->quantity_on_hand);
        $this->post($base.'/bulk', ['file' => $file(), 'preview' => $preview], ['Accept' => 'application/json'])->assertConflict();
        $this->assertStringContainsString('SKU-100', $this->getJson($base.'/reports/inventory?format=csv')->assertOk()->streamedContent());
        foreach (['sales', 'orders', 'products', 'movements', 'returns', 'refunds', 'commissions', 'settlements', 'payouts', 'coupons'] as $report) {
            $this->getJson($base.'/reports/'.$report)->assertOk();
        }
    }

    public function test_inventory_import_updates_stock_and_writes_a_movement(): void
    {
        [$owner, $seller, $offer, $inventory] = $this->sellerWithInventory();
        $path = UploadedFile::fake()->createWithContent(
            'inventory.csv',
            "seller_sku,quantity_on_hand,reason\nSKU-100,12,Verified stock count\n"
        )->store('marketplace/imports', 'local');

        $operation = DataOperation::create([
            'user_id' => $owner->id,
            'seller_account_id' => $seller->id,
            'operation_type' => 'inventory_import',
            'status' => 'queued',
            'source_path' => $path,
        ]);

        (new ImportSellerInventory($operation->id))->handle();

        $this->assertDatabaseHas('inventory_items', [
            'id' => $inventory->id,
            'quantity_on_hand' => 12,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $inventory->id,
            'actor_id' => $owner->id,
            'movement_type' => 'stock_import_adjustment',
            'quantity_before' => 10,
            'quantity_after' => 12,
        ]);
        $this->assertDatabaseHas('data_operations', [
            'id' => $operation->id,
            'status' => 'completed',
        ]);
    }

    public function test_inventory_import_is_atomic_when_any_sku_is_invalid(): void
    {
        [$owner, $seller, $offer, $inventory] = $this->sellerWithInventory();
        $path = UploadedFile::fake()->createWithContent(
            'inventory.csv',
            "seller_sku,quantity_on_hand,reason\nSKU-100,20,First row\nUNKNOWN-999,5,Invalid row\n"
        )->store('marketplace/imports', 'local');

        $operation = DataOperation::create([
            'user_id' => $owner->id,
            'seller_account_id' => $seller->id,
            'operation_type' => 'inventory_import',
            'status' => 'queued',
            'source_path' => $path,
        ]);

        (new ImportSellerInventory($operation->id))->handle();

        $this->assertDatabaseHas('inventory_items', [
            'id' => $inventory->id,
            'quantity_on_hand' => 10,
        ]);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseHas('data_operations', [
            'id' => $operation->id,
            'status' => 'failed',
        ]);
    }

    public function test_inventory_adjustment_notifies_active_seller_members_when_stock_crosses_threshold(): void
    {
        Notification::fake();
        [$owner, $seller, $offer] = $this->sellerWithInventory();
        $offer->inventory()->update(['low_stock_threshold' => 3]);

        Sanctum::actingAs($owner);

        $this->postJson("/api/v1/seller/accounts/{$seller->id}/offers/{$offer->id}/inventory/adjust", [
            'quantity_change' => -8,
            'reason' => 'Cycle count',
        ])->assertOk();

        Notification::assertSentTo($owner, LowStockNotification::class);
        $details = "/api/v1/seller/accounts/$seller->id/offers/$offer->id/inventory";
        $this->getJson($details)->assertOk()->assertJsonPath('data.review_required', false)->assertJsonPath('data.movements.data.0.quantity_after', 2);
        $stock = $offer->inventory()->firstOrFail();
        $service = app(StockReservationService::class);
        $service->reserve($stock, 'test', 'one', 1);
        Notification::assertSentToTimes($owner, LowStockNotification::class, 1);
        $service->reserve($stock, 'test', 'two', 1);
        Notification::assertSentToTimes($owner, LowStockNotification::class, 2);
        $this->getJson($details)->assertOk()->assertJsonPath('data.review_required', false)->assertJsonPath('data.active_holds', 2);
        Notification::assertSentTo($owner, LowStockNotification::class, fn ($notice) => $notice->toArray($owner)['event'] === 'inventory.out_of_stock');
        $this->getJson("/api/v1/seller/accounts/{$seller->id}/portal")->assertOk()->assertJsonPath('data.inventory.empty_count', 1);
    }

    public function test_seller_notice_preferences_and_inventory_review_are_scoped(): void
    {
        Notification::fake();
        [$owner,$seller,$offer] = $this->sellerWithInventory();
        $staff = User::factory()->create();
        $seller->users()->attach($staff->id, ['membership_role' => 'staff', 'status' => 'active', 'permissions' => json_encode(['inventory.view'])]);
        Sanctum::actingAs($owner);
        $base = "/api/v1/seller/accounts/$seller->id/offers/$offer->id/inventory";
        $this->getJson($base)->assertOk()->assertJsonPath('data.review_required', true);
        $preferences = ['email' => false, 'sms' => false, 'whatsapp' => false, 'in_app' => false, 'marketing' => false];
        $this->putJson('/api/v1/notifications/preferences', $preferences)->assertOk();
        $this->postJson($base.'/adjust', ['quantity_change' => -8, 'reason' => 'Count'])->assertOk();
        Notification::assertNotSentTo($owner, LowStockNotification::class);
        Notification::assertSentTo($staff, LowStockNotification::class);
        $this->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('data.preferences.in_app', false);
        Sanctum::actingAs($staff);
        $this->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('data.preferences.in_app', true);
        $this->postJson($base.'/adjust', ['quantity_change' => 1, 'reason' => 'Denied'])->assertForbidden();
    }

    public function test_inventory_downloads_neutralize_spreadsheet_formulas_and_recheck_access(): void
    {
        [$owner,$seller,$offer] = $this->sellerWithInventory();
        $offer->update(['seller_sku' => '=1+1']);
        $offer->variant->product->update(['name' => " \t@formula"]);
        $offer->variant->update(['name' => '+SUM(1)']);
        Sanctum::actingAs($owner);
        $base = '/api/v1/seller/accounts/'.$seller->id;
        $report = $this->getJson($base.'/reports/inventory?format=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=1+1", $report);
        $id = $this->postJson($base.'/inventory/export')->assertAccepted()->json('data.id');
        $operation = DataOperation::findOrFail($id);
        $this->assertSame('completed', $operation->status);
        $file = Storage::disk('local')->get($operation->result_path);
        foreach (["'=1+1", "' \t@formula", "'+SUM(1)"] as $protected) {
            $this->assertStringContainsString($protected, $file);
        }
        $path = $base.'/data-operations/'.$id.'/download';
        $this->get($path)->assertOk();
        $seller->users()->updateExistingPivot($owner->id, ['status' => 'inactive']);
        $this->getJson($path)->assertNotFound();
    }

    private function approvedSeller(): array
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('name', 'seller_owner')->value('id'));

        $seller = SellerAccount::create([
            'legal_business_name' => 'Operations Test Pvt Ltd',
            'display_name' => 'Operations Test',
            'slug' => 'operations-test-'.$user->id,
            'status' => 'approved',
        ]);

        $seller->users()->attach($user->id, [
            'membership_role' => 'owner',
            'status' => 'active',
            'assigned_by' => $user->id,
        ]);

        return [$user, $seller];
    }

    private function sellerWithInventory(): array
    {
        [$user, $seller] = $this->approvedSeller();
        $category = Category::create(['name' => 'Operations', 'slug' => 'operations-'.$user->id]);
        $product = Product::create([
            'created_by_seller_account_id' => $seller->id,
            'category_id' => $category->id,
            'created_by' => $user->id,
            'name' => 'Operations Product',
            'slug' => 'operations-product-'.$user->id,
            'status' => 'approved',
        ]);
        $variant = $product->variants()->create(['name' => 'Standard']);
        $offer = SellerOffer::create([
            'seller_account_id' => $seller->id,
            'product_variant_id' => $variant->id,
            'seller_sku' => 'SKU-100',
            'condition' => 'new',
            'price' => 100,
            'status' => 'active',
        ]);
        $inventory = $offer->inventory()->create([
            'quantity_on_hand' => 10,
            'quantity_reserved' => 0,
            'quantity_damaged' => 0,
            'low_stock_threshold' => 3,
        ]);

        return [$user, $seller, $offer, $inventory];
    }
}
