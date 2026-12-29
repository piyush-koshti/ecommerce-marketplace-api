<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ShippingManagementTest extends TestCase
{
    public function test_shared_order_tracking_requires_matching_seller_and_current_parcel(): void
    {
        $this->assertTrue(app()->environment('testing'));
        if (getenv('QA_SHIPPING_DATA')) {
            $this->assertSame('mysql', DB::connection()->getDriverName());
            $server = DB::selectOne('SELECT DATABASE() AS db, @@port AS port, @@datadir AS folder');
            $this->assertSame('qa_source', $server->db);
            $this->assertSame(13319, (int) $server->port);
            $this->assertSame(realpath(getenv('QA_SHIPPING_DATA')), realpath($server->folder));
        } else {
            $this->assertSame('sqlite', DB::connection()->getDriverName());
            $this->assertSame(':memory:', DB::connection()->getDatabaseName());
            $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        }
        DB::beginTransaction();
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'operations_admin')->firstOrFail());
        $other = User::factory()->create();
        $other->roles()->attach(Role::where('name', 'auditor_analyst')->firstOrFail());
        $this->withoutVite();
        DB::table('carts')->insert(['id' => 1, 'user_id' => $other->id, 'status' => 'converted']);
        DB::table('checkout_sessions')->insert(['id' => 1, 'public_id' => fake()->uuid(), 'user_id' => $other->id, 'cart_id' => 1, 'subtotal' => 10, 'grand_total' => 10, 'pricing_snapshot' => '{}', 'expires_at' => now()]);
        DB::table('orders')->insert(['id' => 1, 'order_number' => 'SPLIT-QA', 'user_id' => $other->id, 'checkout_session_id' => 1, 'payment_method' => 'cod', 'subtotal' => 10, 'grand_total' => 10, 'shipping_address_snapshot' => '{"city":"Surat","postal_code":"395001"}', 'placed_at' => now(), 'created_at' => '2024-02-29 23:59:59']);
        foreach ([1, 2] as $id) {
            DB::table('seller_accounts')->insert(['id' => $id, 'legal_business_name' => 'Fixture '.$id, 'slug' => 'qa-'.$id, 'status' => 'approved']);
            DB::table('seller_orders')->insert(['id' => $id, 'order_id' => 1, 'seller_account_id' => $id, 'status' => 'shipped', 'seller_order_number' => 'QA-S'.$id, 'created_at' => '2024-02-29 23:59:59']);
        }

        DB::table('payment_intents')->insert(['id' => 1, 'order_id' => 1, 'amount' => 10, 'amount_minor' => 1000, 'status' => 'failed', 'provider' => 'fixture']);
        foreach ([1, 2, 3] as $parcel) {
            DB::table('shipments')->insert(['id' => $parcel, 'seller_order_id' => $parcel === 3 ? 2 : 1, 'carrier_name' => 'Local', 'tracking_number' => 'QA-'.$parcel, 'status' => 'in_transit', 'shipped_at' => now()]);
        }
        $path = '/admin/orders/1/shipments/1/tracking';
        $data = ['carrier_name' => 'Local', 'tracking_number' => 'NEW-1', 'previous_carrier' => 'Local', 'previous_number' => 'QA-1'];
        $this->get('/admin/orders')->assertRedirect(route('admin.login'));
        $this->actingAs($other, 'web')->post($path, $data)->assertForbidden();
        $this->get('/admin/orders/1')->assertForbidden();
        $this->actingAs($admin, 'web');
        $this->get('/admin/orders?status=pending_payment&sort=total')->assertOk()->assertSee('SPLIT-QA');
        $this->get('/admin/orders?status=confirmed')->assertOk()->assertDontSee('SPLIT-QA');
        $this->get('/admin/orders?tracking=QA-1&seller=2')->assertOk()->assertDontSee('SPLIT-QA');
        $this->get('/admin/orders?tracking=QA-1&split=QA-S2')->assertOk()->assertDontSee('SPLIT-QA');
        $this->get('/admin/orders?tracking=QA-1&split=QA-S1&seller=1&payment=pending&from=2024-02-29&until=2024-02-29')->assertOk()->assertSee('SPLIT-QA')->assertSee('View order');
        $this->get('/admin/orders/1')->assertOk()->assertSee('QA-S1')->assertSee('QA-S2')->assertSee('Surat')->assertSee('395001')->assertSee('QA-3')->assertSee('Payment attempt #1')->assertSee('failed');
        $this->post('/admin/orders/2/shipments/1/tracking', $data)->assertNotFound();
        $this->post($path, ['tracking_number' => 'qa-2'] + $data)->assertConflict();
        $this->post($path, ['tracking_number' => ''] + $data)->assertSessionHasErrors('tracking_number');
        $this->post($path, $data)->assertRedirect()->assertSessionHas('status');
        $this->post($path, $data)->assertConflict();
        $this->assertDatabaseHas('marketplace_audits', ['actor_id' => $admin->id, 'action' => 'admin.orders.tracking']);
        $this->assertDatabaseHas('order_status_history', ['seller_order_id' => 1, 'source' => 'admin', 'to_status' => 'tracking_updated']);
        $this->assertDatabaseHas('shipments', ['id' => 1, 'status' => 'in_transit', 'tracking_number' => 'NEW-1']);
        $this->assertDatabaseHas('shipments', ['id' => 3, 'tracking_number' => 'QA-3']);
        $this->get('/admin/orders?tracking=NEW-1')->assertOk()->assertSee('SPLIT-QA');
        $this->get('/admin/orders/1')->assertOk()->assertSee('tracking_updated');
        DB::table('shipments')->where('id', 1)->update(['status' => 'delivered', 'delivered_at' => now()]);
        $this->post($path, ['previous_number' => 'NEW-1', 'tracking_number' => 'NEW-2'] + $data)->assertConflict();
        $this->assertDatabaseCount('order_status_history', 1);
        DB::rollBack();
    }
}
