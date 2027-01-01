<?php

namespace Tests\Feature\Api\V1;

use App\Models\Role;
use App\Models\SellerAccount;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshDatabase;
use Tests\TestCase;

class SellerAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_real_seller_tokens_require_verification_active_membership_and_unexpired_authentication(): void
    {
        $owner = User::factory()->unverified()->create();
        $staff = User::factory()->create();
        $owner->roles()->attach(Role::where('name', 'seller_owner')->value('id'));
        $seller = SellerAccount::create(['legal_business_name' => 'Token seller', 'slug' => 'token-seller', 'status' => 'approved', 'contact_mobile' => '1234567890']);
        $seller->users()->attach($owner->id, ['membership_role' => 'owner', 'status' => 'active']);
        $seller->users()->attach($staff->id, ['membership_role' => 'staff', 'status' => 'active', 'permissions' => json_encode(['orders.view'])]);
        $path = "/api/v1/seller/accounts/$seller->id/portal";
        $this->getJson($path)->assertUnauthorized();
        $token = $owner->createToken('unverified')->plainTextToken;
        $this->withToken($token)->getJson($path)->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/seller/accounts')->assertOk()->assertJsonMissingPath('data.0.contact_mobile');
        $this->withToken($token)->postJson('/api/v1/seller/accounts', ['legal_business_name' => 'Other'])->assertForbidden();
        $owner->markEmailAsVerified();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson($path)->assertOk()->assertJsonPath('data.owner', true);
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson($path)->assertUnauthorized();
        $token = $staff->createToken('staff')->plainTextToken;
        $this->withToken($token)->getJson($path)->assertOk()->assertJsonMissingPath('data.sales');
        $this->getJson('/api/v1/user')->assertOk()->assertJsonPath('data.workspaces.operations', false);
        $this->travel(config('sanctum.expiration') + 1)->minutes();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson($path)->assertUnauthorized();
    }

    public function test_authenticated_user_can_create_seller_account_and_become_owner(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        DB::table('notification_preferences')->insert(['user_id' => $user->id, 'email' => true, 'updated_at' => now()]);
        DB::table('notice_templates')->insert(['topic' => 'seller_registration', 'channel' => 'email', 'body' => 'Received :seller', 'subject' => 'Receipt', 'active' => true, 'actor_id' => $user->id, 'created_at' => now()]);
        $response = $this->postJson('/api/v1/seller/accounts', [
            'legal_business_name' => 'Example Retail Private Limited',
            'display_name' => 'Example Retail',
            'contact_email' => 'seller@example.test',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'pending_review');

        $this->assertDatabaseHas('seller_users', [
            'seller_account_id' => $response->json('data.id'),
            'user_id' => $user->id,
            'membership_role' => 'owner',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('notice_deliveries', ['user_id' => $user->id, 'channel' => 'email', 'message' => 'Received Example Retail', 'status' => 'unavailable']);
        $this->assertTrue($user->fresh()->hasRole('seller_owner'));
        $this->postJson('/api/v1/seller/accounts', ['legal_business_name' => 'example  Retail PRIVATE Limited'])
            ->assertUnprocessable()->assertJsonValidationErrors('legal_business_name', 'error.fields');
        $this->postJson('/api/v1/seller/accounts', ['legal_business_name' => 'Another', 'contact_email' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors('contact_email', 'error.fields');
        $this->assertDatabaseCount('seller_accounts', 1);
        $this->getJson('/api/v1/seller/accounts/'.$response->json('data.id').'/portal')
            ->assertOk()->assertJsonPath('data.status', 'pending_review')->assertJsonMissingPath('data.orders');
    }

    public function test_seller_owner_can_only_view_own_seller_account(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $seller = SellerAccount::create([
            'legal_business_name' => 'Owner Seller',
            'slug' => 'owner-seller',
            'status' => 'pending_review',
        ]);

        $seller->users()->attach($owner->id, [
            'membership_role' => 'owner',
            'status' => 'active',
        ]);

        Sanctum::actingAs($otherUser);

        $this->getJson('/api/v1/seller/accounts/'.$seller->id)
            ->assertNotFound();
    }

    public function test_seller_owner_can_add_staff_member_to_own_account(): void
    {
        $owner = User::factory()->create();
        $staff = User::factory()->create();
        $seller = SellerAccount::create([
            'legal_business_name' => 'Staff Seller',
            'slug' => 'staff-seller',
            'status' => 'pending_review',
        ]);

        $seller->users()->attach($owner->id, [
            'membership_role' => 'owner',
            'status' => 'active',
        ]);
        $owner->roles()->attach(Role::where('name', 'seller_owner')->value('id'));

        Sanctum::actingAs($owner);

        $this->postJson('/api/v1/seller/accounts/'.$seller->id.'/staff', [
            'user_id' => $staff->id,
        ])->assertCreated();

        $this->assertDatabaseHas('seller_users', [
            'seller_account_id' => $seller->id,
            'user_id' => $staff->id,
            'membership_role' => 'staff',
            'status' => 'active',
        ]);

        $this->assertTrue($staff->fresh()->hasRole('seller_staff'));
    }

    public function test_non_owner_cannot_add_staff_to_seller_account(): void
    {
        $user = User::factory()->create();
        $staff = User::factory()->create();
        $seller = SellerAccount::create([
            'legal_business_name' => 'Protected Seller',
            'slug' => 'protected-seller',
            'status' => 'pending_review',
        ]);

        $seller->users()->attach($user->id, [
            'membership_role' => 'staff',
            'status' => 'active',
        ]);
        $user->roles()->attach(Role::where('name', 'seller_owner')->value('id'));

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/seller/accounts/'.$seller->id.'/staff', [
            'user_id' => $staff->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('seller_users', [
            'seller_account_id' => $seller->id,
            'user_id' => $staff->id,
        ]);
    }
}
