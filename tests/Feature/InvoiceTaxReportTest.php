<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InvoiceTaxReportTest extends TestCase
{
    public function test_seller_invoice_components_partial_credits_and_exports(): void
    {
        $this->assertTrue(app()->environment('testing'));
        if (getenv('QA_TAX_DATA')) {
            $this->assertSame('mysql', DB::connection()->getDriverName());
            $server = DB::selectOne('SELECT DATABASE() AS db, @@port AS port, @@datadir AS folder');
            $this->assertSame('qa_source', $server->db);
            $this->assertSame(13319, (int) $server->port);
            $this->assertSame(realpath(getenv('QA_TAX_DATA')), realpath($server->folder));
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
        $url = '/admin/finance/invoice-gst?seller_account_id=1';
        $this->withoutVite()->actingAs($other, 'web')->get($url)->assertForbidden();
        $this->get($url.'&format=xlsx')->assertForbidden();
        $this->actingAs($finance, 'web');
        DB::table('carts')->insert(['user_id' => $other->id, 'status' => 'converted']);
        DB::table('checkout_sessions')->insert(['public_id' => fake()->uuid(), 'user_id' => $other->id, 'cart_id' => 1, 'subtotal' => 10, 'grand_total' => 10, 'pricing_snapshot' => '{}', 'expires_at' => now()]);
        DB::table('orders')->insert(['order_number' => 'TAX-QA', 'user_id' => $other->id, 'checkout_session_id' => 1, 'payment_method' => 'cod', 'subtotal' => 10, 'grand_total' => 10, 'shipping_address_snapshot' => '{}', 'placed_at' => now(), 'created_at' => now()]);
        foreach ([1, 2] as $id) {
            DB::table('seller_accounts')->insert(['legal_business_name' => 'Fixture '.$id, 'slug' => 'qa-'.$id, 'status' => 'approved']);
            DB::table('seller_orders')->insert(['order_id' => 1, 'seller_account_id' => $id, 'seller_order_number' => 'QA-S'.$id, 'created_at' => now()]);
        }
        $this->get($url)->assertOk()->assertSee('Review missing invoice')->assertDontSee('Net GST');
        $parts = ['cgst' => 50, 'sgst' => 50, 'utgst' => 0, 'igst' => 0];
        $group = ['number' => 'QA-S1', 'amount' => 1000, 'shipping' => 100, 'freight' => ['cgst' => 5, 'sgst' => 5, 'utgst' => 0, 'igst' => 0],
            'rows' => [7 => ['units' => 3, 'amount' => 900, 'parts' => $parts]]];
        $invoice = ['key' => 'invoice-1', 'type' => 'GST invoice', 'order' => 'TAX-QA', 'number' => 'IN-QA', 'issued' => '2026-12-21', 'total' => 1000, 'groups' => [$group]];
        $issue = function (array $doc, int $version = 1): void {
            DB::table('invoice_versions')->insert(['order_id' => 1, 'seller_order_id' => 1, 'number' => $doc['number'], 'document_key' => $doc['key'], 'version' => $version,
                'snapshot' => Crypt::encryptString(json_encode($doc, JSON_THROW_ON_ERROR)), 'created_at' => now()]);
        };
        $issue($invoice);
        $this->get($url)->assertOk()->assertSee('Net GST 110 paise');
        foreach ([1 => 16, 2 => 17] as $id => $tax) {
            DB::table('order_adjustments')->insert(['seller_order_id' => 1, 'requested_by' => $other->id, 'kind' => 'return', 'status' => 'refunded', 'previous_status' => 'delivered',
                'amount_minor' => 300, 'shipping_minor' => 0, 'lines' => json_encode([7 => ['quantity' => 1, 'amount_minor' => 300]], JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
            $this->get($url)->assertOk()->assertSee('Review invoice or credits')->assertDontSee('Net GST');
            $group['amount'] = 300;
            $group['shipping'] = 0;
            $group['freight'] = [];
            $group['rows'][7] = ['units' => 1, 'amount' => 300, 'parts' => ['cgst' => $tax, 'sgst' => $tax, 'utgst' => 0, 'igst' => 0]];
            $credit = ['key' => 'credit-'.$id, 'number' => 'CN-'.$id, 'type' => 'Credit note', 'original' => 'IN-QA', 'original_date' => '2026-12-21', 'groups' => [$group], 'total' => 300] + $invoice;
            $issue($credit);
            $this->get($url)->assertOk()->assertSee('Reconciled')->assertSee('Net GST '.($id === 1 ? 78 : 44).' paise');
        }
        $before = DB::table('invoice_versions')->orderBy('id')->pluck('snapshot')->all();
        $this->get($url.'&until=2000-01-01')->assertOk()->assertSee('No matching records.');
        $csv = $this->get($url.'&format=csv')->assertOk()->streamedContent();
        $this->assertStringNotContainsString('QA-S2', $csv);
        $this->assertStringNotContainsString('snapshot', $csv);
        [$header,$line] = explode("\n", trim($csv));
        $row = array_combine(str_getcsv($header, escape: ''), str_getcsv($line, escape: ''));
        foreach (['invoice_amount_minor' => 1000, 'credit_amount_minor' => 600, 'net_amount_minor' => 400, 'net_cgst_minor' => 22, 'net_sgst_minor' => 22, 'credit_tax_minor' => 66, 'net_tax_minor' => 44] as $key => $expected) {
            $this->assertSame((string) $expected, $row[$key]);
        }
        $file = tempnam(sys_get_temp_dir(), 'gst-');
        try {
            file_put_contents($file, $this->get($url.'&format=xlsx')->assertOk()->streamedContent());
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($file));
            $sheet = new \DOMDocument;
            $this->assertTrue($sheet->loadXML($zip->getFromName('xl/worksheets/sheet1.xml')));
            $zip->close();
            $cells = [];
            foreach ($sheet->getElementsByTagName('t') as $cell) {
                $cells[] = $cell->textContent;
            }
            $this->assertSame([...array_keys($row), ...array_values($row)], $cells);
        } finally {
            unlink($file);
        }
        $totals = $this->get($url)->assertOk()->viewData('totals')->rows()[0];
        $this->assertSame(44, $totals['net_tax_minor']);
        $this->assertSame(22, $totals['net_sgst_minor']);
        $this->assertStringContainsString('Total INR / All (1 included, 0 excluded)', $this->get($url.'&format=csv&totals=1')->assertOk()->streamedContent());
        $this->assertSame($before, DB::table('invoice_versions')->orderBy('id')->pluck('snapshot')->all());
        $this->assertDatabaseHas('marketplace_audits', ['actor_id' => $finance->id, 'action' => 'admin.finance.invoice-gst.export']);
        DB::table('orders')->where('id', 1)->update(['currency' => 'USD']);
        $this->get($url)->assertOk()->assertSee('Review invoice currency')->assertSee('USD / All (0 included, 1 excluded)')->assertDontSee('Net GST');
        DB::table('orders')->where('id', 1)->update(['currency' => 'INR']);
        $credit['number'] = 'CN-INVALID';
        $credit['groups'][0]['rows'][7]['parts']['sgst']++;
        $issue($credit, 2);
        $this->get($url)->assertSee('0 included, 1 excluded');
        $this->get($url)->assertOk()->assertSee('Review invoice or credits')->assertDontSee('Net GST');
    }
}
