<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshDatabase;
use Tests\TestCase;

class CustomerProfileAddressTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_fields_validate_context_owner_and_preserve_retired_answers(): void
    {
        $fields = DB::table('customer_fields');
        $input = [];
        foreach (['text' => 'Sample', 'textarea' => '<b>Private</b>', 'number' => '12.50', 'radio' => 'Blue', 'checkbox' => true, 'select' => 'Red', 'date' => '2026-12-20'] as $kind => $value) {
            $id = $fields->insertGetId(['context' => 'profile', 'label' => $kind, 'kind' => $kind, 'active' => 1, 'required' => 1, 'position' => 10 - count($input), 'choices' => '["Blue","Red"]']);
            $input[$id] = $value;
        }
        $addressField = $fields->insertGetId(['context' => 'address', 'label' => 'Landmark', 'kind' => 'text', 'active' => 1, 'required' => 1, 'position' => 0, 'choices' => '[]']);
        $owner = User::factory()->create();
        Sanctum::actingAs($owner);
        $path = '/api/v1/customer/';
        $this->getJson($path.'fields/profile')->assertOk()->assertJsonCount(7, 'data')->assertJsonPath('data.0.kind', 'date');
        $profile = ['first_name' => 'Sample'];
        $this->putJson($path.'profile', $profile + ['custom_fields' => [1 => [], 2 => [], 3 => '1e2', 4 => 'other', 5 => false, 6 => 'other', 7 => '2026-02-30']])->assertUnprocessable()->assertJsonValidationErrors(array_map(fn (int $key): string => 'custom_fields.'.$key, array_keys($input)), 'error.fields');
        $this->putJson($path.'profile', $profile + ['custom_fields' => $input])->assertOk();
        $this->getJson($path.'fields/profile')->assertJsonPath('data.0.answer', '2026-12-20');
        DB::table('customer_fields')->where('kind', 'checkbox')->update(['required' => false]);
        $this->putJson($path.'profile', $profile + ['custom_fields' => [5 => false]])->assertOk();
        DB::table('customer_fields')->where('kind', 'checkbox')->update(['required' => true]);
        $this->putJson($path.'profile', $profile)->assertUnprocessable()->assertJsonValidationErrors('custom_fields.5', 'error.fields');
        $this->putJson($path.'profile', $profile + ['custom_fields' => [5 => true]])->assertOk();
        $fields->where('kind', 'date')->update(['active' => 0]);
        $this->putJson($path.'profile', $profile + ['custom_fields' => $input])->assertUnprocessable();
        $this->putJson($path.'profile', $profile)->assertOk();
        $this->assertDatabaseHas('customer_field_answers', ['user_id' => $owner->id, 'answer' => '2026-12-20']);
        $this->postJson($path.'addresses', $this->addressPayload())->assertUnprocessable();
        $this->assertDatabaseCount('addresses', 0);
        $address = $this->postJson($path.'addresses', $this->addressPayload() + ['custom_fields' => [$addressField => 'Library']])->assertCreated()->json('data.id');
        $this->getJson($path.'fields/address/'.$address)->assertJsonPath('data.0.answer', 'Library');
        Sanctum::actingAs(User::factory()->create());
        $this->getJson($path.'fields/address/'.$address)->assertNotFound();
        $this->getJson($path.'fields/profile')->assertJsonMissing(['answer' => '<b>Private</b>']);
    }

    public function test_customer_can_create_and_retrieve_own_profile(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/customer/profile', [
            'first_name' => 'Asha',
            'last_name' => 'Patel',
        ])->assertOk()
            ->assertJsonPath('data.first_name', 'Asha');

        $this->getJson('/api/v1/customer/profile')
            ->assertOk()
            ->assertJsonPath('data.last_name', 'Patel');
    }

    public function test_customer_can_create_address_and_set_default(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/customer/addresses', $this->addressPayload())
            ->assertCreated()
            ->assertJsonPath('data.is_default', true);
    }

    public function test_customer_cannot_view_another_users_address(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $address = $owner->addresses()->create($this->addressPayload());

        Sanctum::actingAs($other);

        $this->getJson('/api/v1/customer/addresses/'.$address->id)
            ->assertNotFound();
    }

    public function test_setting_new_default_address_unsets_previous_default(): void
    {
        $user = User::factory()->create();
        $first = $user->addresses()->create($this->addressPayload());
        Sanctum::actingAs($user);

        $payload = $this->addressPayload();
        $payload['is_default'] = true;

        $this->postJson('/api/v1/customer/addresses', $payload)->assertCreated();

        $this->assertDatabaseHas('addresses', [
            'id' => $first->id,
            'is_default' => false,
        ]);
    }

    private function addressPayload(): array
    {
        return [
            'label' => 'home',
            'recipient_name' => 'Test Customer',
            'mobile' => '9876543210',
            'address_line_1' => '10 Test Road',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'country_code' => 'IN',
            'postal_code' => '380001',
            'is_default' => true,
        ];
    }
}
