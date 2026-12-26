<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\SellerStatement;
use App\Support\CsvCell;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LedgerReportTest extends TestCase
{
    public function test_seller_ledger_references_reservations_and_filtered_exports(): void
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
        $this->seed(RolePermissionSeeder::class);
        $finance = User::factory()->create();
        $finance->roles()->attach(Role::where('name', 'finance_admin')->firstOrFail());
        $other = User::factory()->create();
        $other->roles()->attach(Role::where('name', 'operations_admin')->firstOrFail());
        $url = '/admin/finance/ledger?seller_account_id=1';
        $this->withoutVite()->actingAs($other, 'web')->get($url)->assertForbidden();
        $this->get($url.'&format=xlsx')->assertForbidden();
        $this->actingAs($finance, 'web');
        DB::table('carts')->insert(['user_id' => $other->id, 'status' => 'converted']);
        DB::table('checkout_sessions')->insert(['public_id' => fake()->uuid(), 'user_id' => $other->id, 'cart_id' => 1, 'subtotal' => 10, 'grand_total' => 10, 'pricing_snapshot' => '{}', 'expires_at' => now()]);
        DB::table('orders')->insert(['order_number' => 'LEDGER-QA', 'user_id' => $other->id, 'checkout_session_id' => 1, 'payment_method' => 'cod', 'subtotal' => 10, 'grand_total' => 10, 'shipping_address_snapshot' => '{}', 'placed_at' => now(), 'created_at' => now()]);
        foreach ([1, 2] as $id) {
            DB::table('seller_accounts')->insert(['legal_business_name' => 'Fixture '.$id, 'slug' => 'qa-'.$id, 'status' => 'approved']);
            DB::table('seller_orders')->insert(['order_id' => 1, 'seller_account_id' => $id, 'seller_order_number' => 'QA-S'.$id, 'created_at' => now()]);
        }

        $this->get('/admin')->assertOk()->assertSee('Totals withheld.')->assertDontSee('Net sales 0.00');
        DB::table('seller_orders')->update(['status' => 'pending_payment']);
        $this->get('/admin')->assertOk()->assertDontSee('Totals withheld.');
        DB::table('seller_orders')->update(['status' => 'confirmed']);
        $this->actingAs($other, 'web')->post('/admin/finance/ledger')->assertForbidden();
        $this->actingAs($finance, 'web');
        foreach ([1, 2] as $id) {
            DB::table('seller_ledger')->insert(['seller_account_id' => $id, 'seller_order_id' => $id, 'event_key' => 'order-'.$id, 'amount_minor' => 1000, 'commission_minor' => 125, 'hold_days' => 1, 'lines' => '[]', 'created_at' => now()]);
            DB::table('seller_settlements')->insert(['seller_account_id' => $id, 'created_by' => $other->id, 'status' => 'approved', 'net_minor' => 875, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('settlement_entries')->insert(['seller_settlement_id' => $id, 'ledger_id' => $id, 'claimed_ledger_id' => $id]);
            $profile = DB::table('seller_profiles')->insertGetId(['seller_account_id' => $id, 'submitted_by' => $other->id, 'status' => 'approved', 'details' => Crypt::encryptString('{}'), 'created_at' => now()]);
            $keys[$id] = fake()->uuid();
            DB::table('seller_payouts')->insert(['seller_account_id' => $id, 'seller_profile_id' => $profile, 'requested_by' => $other->id, 'request_key' => $keys[$id], 'amount_minor' => 100, 'status' => 'requested', 'created_at' => now()]);
        }
        $this->get('/admin/balances/1')->assertOk()->assertSee('Balance withheld')->assertSee('****'.substr($keys[1], -6))->assertDontSee($keys[2]);
        $this->get($url.'&statement_id=2')->assertOk()->assertSee('No matching records.');
        $this->get($url.'&entry_type=unknown')->assertSessionHasErrors('entry_type');
        $this->get($url.'&statement_id=1')->assertOk()->assertSee('Statement #1')->assertSee('Net 875 paise')->assertDontSee('order-2');
        $query = $url.'&entry_type=sale&references=1&statement_id=1';
        $csv = $this->get($query.'&format=csv')->assertOk()->streamedContent();
        $this->assertCount(2, explode("\n", trim($csv)));
        $this->assertStringContainsString('order-1,1000,125', $csv);
        $this->assertStringContainsString(',875,,sale,1,approved', $csv);
        $this->assertStringNotContainsString('order-2', $csv);
        $this->assertStringNotContainsString($keys[1], $csv);
        $this->assertStringStartsWith('PK', $this->get($query.'&format=xlsx')->assertOk()->streamedContent());
        $this->assertDatabaseHas('marketplace_audits', ['actor_id' => $finance->id, 'action' => 'admin.finance.ledger.export']);
        $this->assertDatabaseCount('seller_ledger', 2);
        $statement = app(SellerStatement::class)->query(1, today()->toDateString(), today()->addDay()->toDateString())->first();
        $export = '/admin/balances/1/statement?from='.today()->toDateString().'&until='.today()->toDateString();
        $this->assertStringContainsString('775', $this->get($export.'&format=csv')->assertOk()->streamedContent());
        $this->assertStringStartsWith('PK', $this->get($export.'&format=xlsx')->assertOk()->streamedContent());
        $this->actingAs($other, 'web')->get($export.'&format=csv')->assertForbidden();
        $this->actingAs($finance, 'web');
        $this->assertEquals(775, $statement->closing_unreserved_minor);
        $this->assertEquals(0, $statement->opening_minor);
        $this->assertEquals(875, $statement->approved_settlements_minor);
        $this->assertEquals(875, app(SellerStatement::class)->query(1, today()->addDay()->toDateString(), today()->addDays(2)->toDateString())->first()->opening_minor);
        $this->assertStringNotContainsString($keys[1], $this->get('/admin/finance/payouts?format=csv')->assertOk()->streamedContent());
        $this->get('/admin')->assertOk()->assertSee('Net sales 20.00')->assertSee('Net commission 2.50')->assertSee('Seller earnings 17.50');
        $this->get('/admin?seller_account_id=1')->assertOk()->assertDontSee('Net sales 20.00');
        DB::table('orders')->update(['payment_status' => 'partially_refunded', 'payment_method' => 'razorpay']);
        DB::table('payment_intents')->insert(['order_id' => 1, 'amount' => 10, 'amount_minor' => 1000, 'status' => 'partially_refunded', 'provider' => 'razorpay', 'provider_payment_id' => 'pay_fixture', 'captured_at' => now()]);
        DB::table('payment_transactions')->insert(['payment_intent_id' => 1, 'provider_transaction_id' => 'pay_fixture', 'transaction_type' => 'payment', 'amount' => 10, 'status' => 'captured']);
        foreach ([1, 2] as $id) {
            DB::table('payment_transactions')->insert(['payment_intent_id' => 1, 'provider_transaction_id' => 'refund_'.$id, 'transaction_type' => 'refund', 'amount' => 5, 'status' => 'processed']);
            $this->get('/admin/finance/discrepancies')->assertOk()->assertSee('Unmatched refund');
            DB::table('order_adjustments')->insert(['seller_order_id' => $id, 'payment_intent_id' => 1, 'requested_by' => $other->id, 'kind' => $id === 1 ? 'cancel' : 'return', 'status' => 'refunded', 'previous_status' => 'delivered', 'amount_minor' => 500, 'shipping_minor' => 0, 'lines' => '[]', 'refund_reference' => 'refund_'.$id]);
            if ($id === 2) {
                $this->get('/admin/finance/discrepancies')->assertSee('Payment state mismatch');
                DB::table('orders')->update(['payment_status' => 'refunded']);
                DB::table('payment_intents')->update(['status' => 'refunded']);
            }
            $this->get('/admin/finance/payments')->assertOk()->assertSee('Matched');
        }
        DB::table('payment_transactions')->where('provider_transaction_id', 'refund_2')->update(['status' => 'failed']);
        $transactions = '/admin/finance/transactions?currency=inr';
        $this->get($transactions)->assertOk()->assertSee('payment / captured')->assertSee('refund / processed')->assertSee('refund / failed');
        $this->get('/admin/finance/transactions?currency=USD')->assertOk()->assertSee('No matching records.');
        $this->get($transactions.'&seller_account_id=1')->assertOk()->assertDontSee('payment / captured');
        $totals = $this->get($transactions.'&transaction_type=refund&status=processed&format=csv&totals=1')->assertOk()->streamedContent();
        $this->assertStringContainsString('Total INR / refund / processed', $totals);
        $this->assertStringEndsWith(',500', trim($totals));
        $this->get('/admin/finance/discrepancies')->assertSee('Missing refund transaction');
        $this->get('/admin/finance/payments?currency=USD')->assertOk()->assertSee('No matching records.');
        $this->get('/admin/finance/discrepancies?currency=inr&reconciliation=Missing%20refund%20transaction')->assertOk()->assertSee('1 included, 0 excluded');
        $this->get('/admin/finance/payments?seller_account_id=1')->assertOk()->assertDontSee('pay_fixture');
        $this->get('/admin/finance/payouts?from=2026-01-02&until=2026-01-01')->assertSessionHasErrors('until');
        $this->get('/admin/finance/settlements?page=0')->assertSessionHasErrors('page');
        DB::table('seller_settlements')->where('id', 1)->update(['reason' => 'Private finance note']);
        $this->get('/admin/finance/transactions?seller_account_id=1')->assertOk()->assertDontSee('pay_fixture');
        $refunds = $this->get('/admin/finance/adjustments?seller_account_id=1&format=csv')->assertOk()->streamedContent();
        $this->assertStringNotContainsString('refund_1', $refunds);
        $this->assertStringNotContainsString('refund_2', $refunds);
        $this->assertStringContainsString('****nd_1', $refunds);
        $date = today()->toDateString();
        for ($i = 0; $i < 25; $i++) {
            DB::table('seller_ledger')->insert(['seller_account_id' => 1, 'seller_order_id' => 1, 'event_key' => $i === 0 ? "\u{200B}=1+2" : 'manual-test-'.$i, 'amount_minor' => -1, 'commission_minor' => 0, 'lines' => '[]', 'created_at' => today()->endOfDay()]);
        }
        $this->get('/admin')->assertOk()->assertSee('Totals withheld.')->assertSee('Incomplete ledger')->assertDontSee('Seller earnings 17.25');
        DB::table('seller_ledger')->insert(['seller_account_id' => 1, 'seller_order_id' => 1, 'event_key' => 'manual-tomorrow', 'amount_minor' => 10, 'commission_minor' => 0, 'lines' => '[]', 'created_at' => today()->addDay()]);
        foreach (['earned-commissions' => 850, 'settlements' => 875, 'payouts' => 100, 'discrepancies' => 1000] as $section => $expected) {
            $path = '/admin/finance/'.$section.'?totals=1'.($section === 'discrepancies' ? '' : '&seller_account_id=1').($section === 'earned-commissions' ? "&from=$date&until=$date&page=2" : '');
            $field = in_array($section, ['payouts', 'discrepancies'], true) ? 'amount_minor' : 'net_minor';
            $screen = $this->get($path)->assertOk();
            $this->assertSame($expected, $screen->viewData('totals')->rows()[0][$field]);
            $csv = $this->get($path.'&format=csv')->assertOk()->streamedContent();
            $this->assertStringNotContainsString($keys[1], $csv);
            $this->assertStringNotContainsString('manual-tomorrow', $csv);
            $this->assertStringNotContainsString('Private finance note', $csv);
            if ($section === 'earned-commissions') {
                $this->assertStringContainsString("'\u{200B}=1+2", $csv);
                $this->assertStringContainsString('26 included', $csv);
                $this->assertSame(6, $screen->viewData('records')->count());
            }
            $rows = array_map(static fn (string $line): array => str_getcsv($line, escape: ''), explode("\n", trim($csv)));
            $this->assertEquals($expected, end($rows)[array_search($field, $rows[0], true)]);
            $file = tempnam(sys_get_temp_dir(), 'finance-');
            try {
                file_put_contents($file, $this->get($path.'&format=xlsx')->assertOk()->streamedContent());
                $zip = new \ZipArchive;
                $this->assertTrue($zip->open($file));
                $sheet = new \DOMDocument;
                $this->assertTrue($sheet->loadXML($zip->getFromName('xl/worksheets/sheet1.xml')));
                $zip->close();
                $this->assertSame(0, $sheet->getElementsByTagName('f')->length);
                $cells = array_map(static fn (\DOMNode $node): string => $node->textContent, iterator_to_array($sheet->getElementsByTagName('t')));
                if ($section === 'earned-commissions') {
                    $this->assertContains("\u{200B}=1+2", $cells);
                }
                $this->assertSame(array_merge(...$rows), array_map(CsvCell::format(...), $cells));
            } finally {
                unlink($file);
            }
            $this->actingAs($other, 'web')->get($path.'&format=xlsx')->assertForbidden();
            $this->actingAs($finance, 'web');
        }
        $this->assertSame('UTC', config('app.timezone'));
        $this->get('/admin?from=2026-02-29')->assertSessionHasErrors('from');
        $this->get('/admin?from=2026-03-02&until=2026-03-01')->assertSessionHasErrors('until');
        $this->get('/admin/finance/ledger?seller_account_id=0')->assertSessionHasErrors('seller_account_id');
        $this->get('/admin/finance/webhooks?seller_account_id=1&format=xlsx')->assertSessionHasErrors('seller_account_id');
        $this->get('/admin/finance/gst-review?seller_account_id=1')->assertOk()->assertSee('No matching records.');
        $this->get('/admin?seller_account_id=1')->assertOk()->assertViewHas('finance', fn (array $data): bool => $data['totals']->isEmpty());
        DB::beginTransaction();
        foreach (['2024-02-28 23:59:59', '2024-02-29 00:00:00', '2024-02-29 23:59:59', '2024-03-01 00:00:00', '2024-02-29 12:00:00'] as $i => $at) {
            $owner = $i === 4 ? 2 : 1;
            $cart = DB::table('carts')->insertGetId(['user_id' => $other->id, 'status' => 'converted']);
            $checkout = DB::table('checkout_sessions')->insertGetId(['public_id' => fake()->uuid(), 'user_id' => $other->id, 'cart_id' => $cart, 'subtotal' => 1, 'grand_total' => 1, 'pricing_snapshot' => '{}', 'expires_at' => now()]);
            $order = DB::table('orders')->insertGetId(['order_number' => 'UTC-'.$i, 'user_id' => $other->id, 'checkout_session_id' => $checkout, 'payment_method' => 'cod', 'subtotal' => 1, 'grand_total' => 1, 'shipping_address_snapshot' => '{}', 'placed_at' => $at, 'created_at' => $at]);
            $group = DB::table('seller_orders')->insertGetId(['order_id' => $order, 'seller_account_id' => $owner, 'seller_order_number' => 'DATE-'.$i, 'created_at' => $at]);
            DB::table('seller_ledger')->insert(['seller_account_id' => $owner, 'seller_order_id' => $group, 'event_key' => 'date-'.$i, 'amount_minor' => 100, 'commission_minor' => 10, 'lines' => '[]', 'created_at' => $at]);
        }
        $range = '?from=2024-02-29&until=2024-02-29&seller_account_id=1';
        $summary = $this->get('/admin'.$range)->assertOk()->assertSee('Fixture 1')->assertDontSee('Fixture 2')->viewData('finance');
        $this->assertEquals(2, $summary['totals']->sole()->gmv);
        $this->assertSame(2, $summary['comparison'][0]['orders']);
        $this->assertSame(1, $summary['comparison'][1]['orders']);
        $this->assertEquals(20, $summary['comparison'][0]['revenue']->sole()->fees);
        $this->assertEquals(180, $summary['ledger']->sole()->earnings);
        $path = '/admin/finance/earned-commissions'.$range;
        $this->get($path)->assertOk()->assertSee('date-1')->assertSee('date-2')->assertDontSee('date-4')->assertSee('2 included, 0 excluded');
        $csv = $this->get($path.'&format=csv&totals=1')->assertOk()->streamedContent();
        $this->assertCount(4, explode("\n", trim($csv)));
        $this->assertStringContainsString('date-1', $csv);
        $this->assertStringContainsString('date-2', $csv);
        $this->assertStringContainsString('180', $csv);
        $this->get('/admin/finance/earned-commissions?until=2024-02-28&seller_account_id=1')->assertSee('date-0')->assertDontSee('date-1');
        $this->get('/admin/finance/earned-commissions?from=2024-03-01&seller_account_id=1')->assertSee('date-3')->assertDontSee('date-2');
        DB::rollBack();
        $this->actingAs($other, 'web')->post('/admin/finance/payments/1/review')->assertForbidden();
    }
}
