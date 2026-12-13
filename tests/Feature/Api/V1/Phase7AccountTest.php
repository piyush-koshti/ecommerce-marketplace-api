<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshDatabase;
use Tests\TestCase;

class Phase7AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_change_password(): void
    {
        $this->putJson('/api/v1/customer/security/password', [])->assertUnauthorized();
    }

    public function test_password_requires_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);
        Sanctum::actingAs($user);
        $this->putJson('/api/v1/customer/security/password', ['current_password' => 'wrong', 'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertUnprocessable();
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_password_change_revokes_tokens(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);
        $user->createToken('test');
        Sanctum::actingAs($user);
        $this->putJson('/api/v1/customer/security/password', ['current_password' => 'old-password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertOk();
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_billing_default_is_independent(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $data = ['label' => 'home', 'recipient_name' => 'Customer', 'mobile' => '9876543210', 'address_line_1' => 'Test road', 'city' => 'Ahmedabad', 'state' => 'Gujarat', 'country_code' => 'IN', 'postal_code' => '380001', 'is_default' => true, 'is_default_billing' => true];
        $first = $this->postJson('/api/v1/customer/addresses', $data)->assertCreated()->json('data.id');
        $data['is_default'] = false;
        $this->postJson('/api/v1/customer/addresses', $data)->assertCreated();
        $this->assertDatabaseHas('addresses', ['id' => $first, 'is_default' => true, 'is_default_billing' => false]);
    }
}
