<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    public function test_filtered_order_lines_and_exports_across_dimensions(): void
    {
        $this->assertTrue(app()->environment('testing'));
        if (getenv('QA_LEDGER_DATA')) {
            $this->assertSame('mysql', DB::connection()->getDriverName());
            $server = DB::selectOne('SELECT DATABASE() AS db, @@port AS port, @@datadir AS folder');
            $this->assertSame('qa_source', $server->db);
            $this->assertSame(13319, (int) $server->port);
            $this->assertSame(realpath(getenv('QA_LEDGER_DATA')), realpath($server->folder));
        } else {
            $this->assertSame('sqlite', DB::connection()->getDriverName());
            $this->assertSame(':memory:', DB::connection()->getDatabaseName());
            $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        }
        DB::beginTransaction();
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'super_admin')->firstOrFail());
        $other = User::factory()->create();
        $other->roles()->attach(Role::where('name', 'auditor_analyst')->firstOrFail());
        $url = '/admin/reports?category_id=1&seller_account_id=1&status=confirmed&from=2024-02-29&until=2024-02-29&sort=units&direction=asc';
        $this->withoutVite()->get($url)->assertRedirect(route('admin.login'));
        foreach (['', '&format=csv', '&format=xlsx'] as $suffix) {
            $this->actingAs($other, 'web')->get($url.$suffix)->assertForbidden();
        }
        $this->actingAs($admin, 'web');
        DB::table('customer_groups')->insert(['id' => 1, 'name' => 'Retail', 'active' => true]);
        DB::table('customer_memberships')->insert(['user_id' => $other->id, 'group_id' => 1]);
        DB::table('carts')->insert(['id' => 1, 'user_id' => $other->id, 'status' => 'converted']);
        DB::table('checkout_sessions')->insert(['id' => 1, 'public_id' => fake()->uuid(), 'user_id' => $other->id, 'cart_id' => 1, 'subtotal' => 10, 'grand_total' => 10, 'pricing_snapshot' => '{}', 'expires_at' => now()]);
        DB::table('orders')->insert(['id' => 1, 'order_number' => 'REPORT-QA', 'user_id' => $other->id, 'checkout_session_id' => 1, 'payment_method' => 'cod', 'subtotal' => 10, 'grand_total' => 10, 'shipping_address_snapshot' => '{}', 'placed_at' => now(), 'created_at' => '2024-02-29 23:59:59']);
        foreach ([1, 2] as $id) {
            DB::table('seller_accounts')->insert(['id' => $id, 'legal_business_name' => 'Fixture '.$id, 'slug' => 'qa-'.$id, 'status' => 'approved']);
            DB::table('seller_orders')->insert(['id' => $id, 'order_id' => 1, 'seller_account_id' => $id, 'seller_order_number' => 'QA-S'.$id, 'created_at' => '2024-02-29 23:59:59']);
        }

        DB::table('checkout_rules')->insert(['id' => 1, 'type' => 'coupon', 'scope' => 1, 'code' => 'BOOK', 'settings' => '{}']);
        DB::table('coupon_redemptions')->insert(['checkout_rule_id' => 1, 'order_id' => 1, 'customer_key' => 'qa', 'created_at' => now()]);
        DB::table('categories')->insert(['id' => 1, 'name' => 'Parent', 'slug' => 'parent']);
        DB::table('categories')->insert(['id' => 2, 'name' => 'Child', 'slug' => 'child', 'parent_id' => 1]);
        DB::table('categories')->insert(['id' => 3, 'name' => 'Leaf', 'slug' => 'leaf', 'parent_id' => 2]);
        DB::table('categories')->insert(['id' => 4, 'name' => 'Outside', 'slug' => 'outside']);
        foreach (range(1, 22) as $number) {
            $product = Product::create(['created_by_seller_account_id' => 1, 'category_id' => $number === 22 ? 4 : 3, 'created_by' => $admin->id, 'name' => '=Product'.$number, 'slug' => 'product-'.$number, 'status' => 'approved']);
            $variant = $product->variants()->create(['name' => 'Standard']);
            $line = ['seller_order_id' => 1, 'product_variant_id' => $variant->id, 'product_name' => 'Book', 'seller_name' => 'Fixture', 'seller_sku' => 'sku-'.$number, 'quantity' => $number, 'unit_price' => 2, 'line_total' => 2 * $number];
            DB::table('order_items')->insert($line);
        }
        $line['seller_order_id'] = 2;
        $line['product_variant_id'] = DB::table('product_variants')->min('id');
        DB::table('order_items')->insert($line);
        $expected = ['coupons' => 'BOOK', 'sales' => '2024-02-29', 'orders' => 'QA-S1', 'products' => '=Product1', 'categories' => 'Leaf', 'sellers' => 'Fixture 1', 'customers' => (string) $other->id, 'groups' => 'Retail'];
        foreach ($expected as $report => $label) {
            $path = $url.'&report='.$report;
            $this->get($path)->assertOk()->assertSee('INR 462.00 gross / 1 distinct orders / 231 units')->assertSee($label)->assertDontSee('QA-S2');
            $csv = $this->get($path.'&format=csv')->assertOk()->streamedContent();
            $this->assertStringContainsString($label, $csv);
            $this->assertStringContainsString('INR,1,231,462', $csv);
            if ($report === 'products') {
                $this->assertStringContainsString("'=Product21", $csv);
                $this->assertStringNotContainsString('Product22', $csv);
                $this->get($path)->assertSee('page=2')->assertSee('category_id=1')->assertDontSee('=Product21');
                $this->get($path.'&page=2')->assertSee('=Product20')->assertDontSee('=Product21');
                $this->get($path.'&page=3')->assertSee('=Product21')->assertDontSee('=Product20');
            }
            $file = tmpfile();
            fwrite($file, $this->get($path.'&format=xlsx')->assertOk()->streamedContent());
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open(stream_get_meta_data($file)['uri']));
            $sheet = new \DOMDocument;
            $this->assertTrue($sheet->loadXML($zip->getFromName('xl/worksheets/sheet1.xml')));
            $zip->close();
            fclose($file);
            $this->assertSame(0, $sheet->getElementsByTagName('f')->length);
            $this->assertStringContainsString($label, $sheet->textContent);
            $this->assertStringContainsString('INR1231462', $sheet->textContent);
            $this->assertSame($report === 'products' ? 23 : 3, $sheet->getElementsByTagName('row')->length);
        }
        $this->get('/admin/reports?report=coupons&seller_account_id=2')->assertSee('No matching order lines.');
        DB::table('customer_groups')->insert(['name' => 'Default group', 'default_slot' => true, 'active' => true]);
        DB::table('customer_memberships')->where('user_id', $other->id)->update(['group_id' => null]);
        $this->get($url.'&report=groups')->assertSee('Default group');
        DB::table('seller_orders')->where('id', 1)->update(['status' => 'delivered']);
        $this->get($url)->assertOk()->assertSee('No matching order lines.');
        $this->get(str_replace('confirmed', 'delivered', $url))->assertSee('231 units');
        $this->get(str_replace('2024-02-29', '2024-03-01', $url))->assertSee('No matching order lines.');
        foreach (['status=invalid', 'sort=price', 'direction=random', 'category_id=999', 'page=0', 'from=2025-01-01&until=2024-01-01', 'format=pdf'] as $bad) {
            $this->getJson('/admin/reports?'.$bad)->assertUnprocessable();
        }
        DB::table('notice_deliveries')->insert(['user_id' => $other->id, 'event_key' => 'sample', 'channel' => 'email', 'status' => 'sent', 'message' => 'private', 'mandatory' => false, 'marketing' => true, 'created_at' => '2024-02-29 23:59:59']);
        $marketing = '/admin/marketing?outcomes=csv&until=2024-02-29';
        $csv = $this->get($marketing)->assertOk()->streamedContent();
        $this->assertStringContainsString('sent,1', $csv);
        $this->assertStringNotContainsString('private', $csv);
        $this->assertStringNotContainsString('sent,1', $this->get('/admin/marketing?outcomes=csv&until=2024-02-28')->streamedContent());
        $conversion = '/admin?conversion=csv&from=2024-02-29&until=2024-02-29';
        $this->assertStringContainsString('2024-02-29,2024-02-29,1', $this->get($conversion)->assertOk()->streamedContent());
        $this->getJson($conversion.'&seller_account_id=1')->assertUnprocessable();
        DB::table('seller_offers')->insert(['id' => 1, 'seller_account_id' => 1, 'product_variant_id' => $line['product_variant_id'], 'seller_sku' => 'Books', 'price' => 10, 'status' => 'active']);
        DB::table('inventory_items')->insert(['id' => 1, 'seller_offer_id' => 1, 'quantity_on_hand' => 2, 'low_stock_threshold' => 3]);
        DB::table('stock_movements')->insert(['inventory_item_id' => 1, 'actor_id' => $admin->id, 'movement_type' => 'restock', 'reason' => 'qa', 'quantity_change' => 2, 'quantity_before' => 0, 'quantity_after' => 2]);
        $inventory = '/admin/inventory?category_id=1&seller_offer_id=1&state=low';
        $this->get($inventory)->assertOk()->assertSee('restock');
        $this->get(str_replace('category_id=1', 'category_id=4', $inventory))->assertOk()->assertDontSee('restock');
        $this->assertStringContainsString('restock,0,2', $this->get($inventory.'&movements=1&format=csv')->assertOk()->streamedContent());
        $this->assertStringNotContainsString('restock', $this->get($inventory.'&movements=1&seller_account_id=2&format=csv')->assertOk()->streamedContent());
        $this->assertStringContainsString('Books', $this->get($inventory.'&format=csv')->assertOk()->streamedContent());
        DB::table('order_adjustments')->insert(['seller_order_id' => 1, 'requested_by' => $other->id, 'kind' => 'return', 'status' => 'refunded', 'previous_status' => 'delivered', 'amount_minor' => 500, 'shipping_minor' => 0, 'lines' => '[]', 'refund_reference' => 'qa-refund', 'created_at' => '2024-02-29 23:59:59']);
        $returns = '/admin/finance/adjustments?kind=return&status=refunded&seller_account_id=1&until=2024-02-29';
        $this->get($returns)->assertOk()->assertSee('qa-refund');
        $this->assertStringContainsString('****fund,return,refunded,500', $this->get($returns.'&format=csv')->assertOk()->streamedContent());
        $this->get(str_replace('seller_account_id=1', 'seller_account_id=2', $returns))->assertDontSee('qa-refund');
        $this->actingAs($other, 'web');
        foreach ([$marketing, $conversion, $inventory, $returns] as $path) {
            $this->get($path)->assertForbidden();
        }
        DB::rollBack();
    }
}
