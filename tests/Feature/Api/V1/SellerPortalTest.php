<?php

namespace Tests\Feature\Api\V1;

use App\Models\CheckoutRule;
use App\Models\Role;
use App\Models\SellerAccount;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshDatabase;
use Tests\TestCase;

class SellerPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_review_masks_bank_details_and_documents_are_private(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'super_admin')->value('id'));
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        Sanctum::actingAs($owner);
        $seller = $this->postJson('/api/v1/seller/accounts', ['legal_business_name' => 'Test Store'])->assertCreated()->json('data.id');
        $base = '/api/v1/seller/accounts/'.$seller;
        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/admin/sellers/$seller/approve")->assertConflict();
        Sanctum::actingAs($owner);
        $profile = ['show_store' => '1', 'store_description' => 'Test shop', 'logo' => UploadedFile::fake()->image('store.png'), 'display_name' => 'Seller One', 'contact_email' => 'one@example.test', 'contact_mobile' => '9876543210', 'address' => 'Market Street', 'holder' => 'Test Seller', 'gstin' => '24DEMOQ0001X1Z0', 'bank_account' => '9999991234', 'ifsc' => 'TEST0123456'];
        $this->postJson($base.'/profile', $profile)->assertUnprocessable();
        $id = $this->post($base.'/profile', $profile + ['document' => UploadedFile::fake()->create('proof.pdf', 5, 'application/pdf')], ['Accept' => 'application/json'])->assertCreated()->json('data.id');
        $this->assertStringNotContainsString($profile['bank_account'], DB::table('seller_profiles')->value('details'));
        $this->getJson($base.'/portal')->assertOk()->assertJsonPath('data.profiles.0.bank_account', '****1234')->assertDontSee($profile['bank_account']);
        $file = $base.'/profiles/'.$id.'/document';
        $this->getJson($file)->assertOk();
        $review = '/api/v1/admin/seller-profiles/'.$id;
        $this->patchJson($review, ['status' => 'approved'])->assertForbidden();
        Sanctum::actingAs($outsider);
        $this->getJson($file)->assertNotFound();
        $this->getJson($base.'/portal')->assertNotFound();
        Sanctum::actingAs($admin);
        $this->patchJson($review, ['status' => 'rejected', 'reason' => 'Replace proof'])->assertOk();
        $this->assertDatabaseHas('seller_accounts', ['id' => $seller, 'status' => 'rejected']);
        Sanctum::actingAs($owner);
        $this->postJson($base.'/profile', $profile)->assertUnprocessable();
        $this->assertDatabaseHas('seller_accounts', ['id' => $seller, 'status' => 'rejected']);
        $profile['logo'] = UploadedFile::fake()->image('replacement.png');
        $id = $this->post($base.'/profile', $profile + ['document' => UploadedFile::fake()->create('replacement.pdf', 5, 'application/pdf')], ['Accept' => 'application/json'])->assertCreated()->json('data.id');
        $this->assertDatabaseHas('seller_accounts', ['id' => $seller, 'status' => 'pending_review']);
        Sanctum::actingAs($admin);
        $this->patchJson($review, ['status' => 'approved'])->assertConflict();
        $review = '/api/v1/admin/seller-profiles/'.$id;
        $this->patchJson($review, ['status' => 'approved'])->assertOk();
        $this->patchJson($review, ['status' => 'approved'])->assertConflict();
        Sanctum::actingAs($owner);
        $this->get("/store/$seller/logo/$id")->assertOk();
        $this->putJson("$base/checkout-rules/seller_gst/profile", [])->assertConflict();
        $this->assertSame('Market Street', CheckoutRule::where('scope', $seller)->where('type', 'seller_gst')->firstOrFail()->settings['address']);
        $this->getJson($base.'/portal')->assertOk()->assertJsonPath('data.sales.booked', 0)->assertJsonPath('data.inventory.products', 0);
        $outsider->roles()->attach(Role::where('name', 'seller_owner')->value('id'));
        $this->postJson($base.'/invite', ['email' => $outsider->email])->assertOk();
        Sanctum::actingAs($outsider);
        $this->getJson($base.'/portal')->assertNotFound();
        $this->postJson($base.'/accept')->assertOk();
        $this->getJson($base.'/orders')->assertForbidden();
        $this->getJson($base.'/portal')->assertOk()->assertJsonMissingPath('data.sales')->assertJsonMissingPath('data.profiles')->assertJsonMissingPath('data.inventory');
        $grant = $base.'/staff/'.$outsider->id;
        $this->patchJson($grant, ['status' => 'active', 'permissions' => ['orders.manage']])->assertForbidden();
        Sanctum::actingAs($owner);
        $this->patchJson($grant, ['status' => 'active', 'permissions' => ['finance.view']])->assertUnprocessable();
        $this->patchJson($grant, ['status' => 'active', 'permissions' => ['orders.view']])->assertOk();
        Sanctum::actingAs($outsider);
        $this->getJson($base.'/orders')->assertOk();
        $this->getJson($file)->assertForbidden();
        Sanctum::actingAs($owner);
        $this->patchJson($grant, ['status' => 'inactive', 'permissions' => []])->assertOk();
        Sanctum::actingAs($outsider);
        $this->getJson($base.'/orders')->assertNotFound();
        Sanctum::actingAs($owner);
        SellerAccount::findOrFail($seller)->update(['status' => 'suspended']);
        $this->getJson($base.'/portal')->assertForbidden();
    }
}
