<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\GiftVouchers;
use App\Services\VoucherLedger;
use App\Support\IsolatedSimulation;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

class VoucherClaimTest extends TestCase
{
    private function account(string $role): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('name', $role)->firstOrFail());

        return $user;
    }

    private function race(User $recipient, int $id, GiftVouchers $service): void
    {
        $directory = dirname(getenv('QA_VOUCHER_DATA'));
        touch($directory.'/ready-'.getenv('QA_VOUCHER_RACER'));
        for ($attempt = 0; $attempt < 300 && ! file_exists($directory.'/start'); $attempt++) {
            usleep(100000);
        }
        $this->assertFileExists($directory.'/start');
        try {
            $code = $service->claimSynthetic($recipient, $id);
            $this->assertDatabaseHas('gift_vouchers', ['id' => $id, 'code_hash' => hash('sha256', $code)]);
            touch($directory.'/won-'.getenv('QA_VOUCHER_RACER'));
        } catch (HttpExceptionInterface $error) {
            $this->assertSame(409, $error->getStatusCode());
        }

        $order = $this->syntheticOrder($recipient);
        $racer = (int) getenv('QA_VOUCHER_RACER');
        touch($directory.'/split-'.$racer);
        $other = $directory.'/split-'.(3 - $racer);
        for ($attempt = 0; $attempt < 300 && ! file_exists($other); $attempt++) {
            usleep(100000);
        }
        $this->assertFileExists($other);
        try {
            $this->assertSame(400, $service->simulate($id, 600, (string) Str::uuid(), $recipient, $order));
            touch($directory.'/allocated-'.$racer);
        } catch (HttpExceptionInterface $error) {
            $this->assertSame(409, $error->getStatusCode());
            $this->assertDatabaseMissing('voucher_ledger_entries', ['order_id' => $order]);
        }
    }

    public function test_synthetic_voucher_requires_funding_and_allows_one_verified_claim(): void
    {
        $this->withoutVite();
        $service = app(GiftVouchers::class);
        if (getenv('QA_VOUCHER_DATA')) {
            IsolatedSimulation::ensure();
            if (getenv('QA_VOUCHER_RACER')) {
                $funding = DB::table('voucher_funding_references')->sole();
                $recipient = User::findOrFail($funding->recipient_id);
                $this->race($recipient, $funding->voucher_id, $service);

                return;
            }
        } else {
            $this->assertTrue(app()->runningUnitTests());
            $this->assertSame('sqlite', DB::connection()->getDriverName());
            $this->assertSame(':memory:', DB::connection()->getDatabaseName());
            $this->artisan('migrate', ['--no-interaction' => true])->assertSuccessful();
        }
        $this->seed(RolePermissionSeeder::class);
        $requester = $this->account('super_admin');
        $finance = $this->account('finance_admin');
        $recipient = User::factory()->create();
        $reference = (string) Str::uuid();
        $data = ['request_key' => (string) Str::uuid(), 'value_minor' => 1000, 'currency' => 'INR', 'recipient' => $recipient->email, 'issue_on' => today()->toDateString(), 'expires_on' => today()->addDay()->toDateString(), 'current_password' => 'password'];
        $this->actingAs($requester)->post('/admin/vouchers', $data)->assertSessionHas('status');
        $id = DB::table('gift_vouchers')->sole()->id;
        $funds = DB::table('voucher_funding_references');
        $funds->insert(['reference' => $reference, 'synthetic' => true, 'source' => 'marketplace', 'currency' => 'INR', 'amount_minor' => 999, 'approved_at' => now()]);
        $this->assertVoucherDenied(403, fn () => $service->approveSynthetic($recipient, $id, $reference));
        $this->assertVoucherDenied(409, fn () => $service->approveSynthetic($finance, $id, $reference));
        $this->assertNull($funds->sole()->voucher_id);
        $funds->where('reference', $reference)->update(['amount_minor' => 1001]);
        $this->assertVoucherDenied(409, fn () => $service->approveSynthetic($finance, $id, $reference));
        $funds->where('reference', $reference)->update(['amount_minor' => 1000]);
        $this->actingAs($finance, 'web')->get('/admin/vouchers')->assertOk()->assertSee('Approve synthetic voucher');
        $this->post('/admin/vouchers/'.$id.'/approve', ['reference' => $reference, 'current_password' => 'password'])->assertSessionHas('status');
        $this->assertDatabaseHas('voucher_funding_references', ['voucher_id' => $id, 'liability_owner' => 'marketplace']);
        $this->assertVoucherDenied(409, fn () => $service->approveSynthetic($finance, $id, $reference));
        $this->assertVoucherDenied(404, fn () => $service->claimSynthetic($requester, $id));
        $recipient->forceFill(['email_verified_at' => null])->save();
        $this->assertVoucherDenied(404, fn () => $service->claimSynthetic($recipient, $id));
        $recipient->forceFill(['email_verified_at' => now()])->save();
        $this->assertVoucherDenied(409, fn () => $service->simulate($id, 1, (string) Str::uuid()));
        $this->travel(2)->days();
        $this->assertVoucherDenied(409, fn () => $service->claimSynthetic($recipient, $id));
        $this->travelBack();
        if (getenv('QA_VOUCHER_DATA')) {
            return;
        }
        $url = '/api/v1/vouchers/'.$id.'/claim';
        $this->actingAs($requester, 'sanctum')->getJson('/api/v1/vouchers')->assertJsonCount(0, 'data');
        $this->postJson($url)->assertNotFound();
        $this->actingAs($recipient, 'sanctum')->getJson('/api/v1/vouchers')->assertJsonPath('data.0.id', $id)->assertDontSee($recipient->email);
        $code = $this->postJson($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->json('data.code');
        $this->actingAs($requester, 'web');
        $this->assertDatabaseHas('gift_vouchers', ['id' => $id, 'code_hash' => hash('sha256', $code)]);
        $this->assertVoucherDenied(409, fn () => $service->claimSynthetic($recipient, $id));
        $this->assertVoucherDenied(403, fn () => $service->cancelSynthetic($recipient, $id));
        $this->actingAs($finance, 'web')->post('/admin/vouchers/'.$id.'/cancel', ['current_password' => 'password'])->assertSessionHas('status');
        $this->assertVoucherDenied(409, fn () => $service->cancelSynthetic($finance, $id));
        $this->assertSame(1, DB::table('voucher_ledger_entries')->where('kind', 'cancelled')->count());
        $this->get('/admin/vouchers')->assertSee('Marketplace liability (paise) 0')->assertDontSee($code);
        $this->actingAs($requester, 'web');
        $this->post('/admin/vouchers/'.$id, ['revision' => 4, 'enabled' => 1, 'current_password' => 'password'])->assertConflict();
        $this->assertVoucherDenied(409, fn () => $service->simulate($id, 1, (string) Str::uuid()));
        $events = DB::table('marketplace_audits')->where('action', 'like', 'synthetic.voucher.%')->orderBy('id')->get();
        $this->assertSame(['synthetic.voucher.approved', 'synthetic.voucher.claimed', 'synthetic.voucher.cancelled'], $events->pluck('action')->all());
        $this->assertStringNotContainsString($code, $events->toJson());
        $this->assertDatabaseCount('gift_voucher_redemptions', 0);

        $this->post('/admin/vouchers', ['request_key' => (string) Str::uuid()] + $data)->assertSessionHas('status');
        $second = DB::table('gift_vouchers')->max('id');
        $this->assertVoucherDenied(409, fn () => $service->approveSynthetic($finance, $second, $reference));
        $nextReference = (string) Str::uuid();
        DB::table('voucher_funding_references')->insert(['reference' => $nextReference, 'synthetic' => true, 'source' => 'marketplace', 'currency' => 'INR', 'amount_minor' => 1000, 'approved_at' => now()]);
        $service->approveSynthetic($finance, $second, $nextReference);
        $old = $service->claimSynthetic($recipient, $second);
        $service->recoverSynthetic($finance, $second, 3);
        $this->assertVoucherDenied(409, fn () => $service->recoverSynthetic($finance, $second, 3));
        $this->assertDatabaseMissing('gift_vouchers', ['code_hash' => hash('sha256', $old)]);
        $this->assertNotSame($old, $service->claimSynthetic($recipient, $second));
        $this->assertStringNotContainsString($old, $recipient->notifications()->get()->toJson());
        $order = $this->syntheticOrder($recipient);
        $key = (string) Str::uuid();
        $split = ['request_key' => $key, 'amount_minor' => 1, 'order_id' => $order];
        $url = '/api/v1/vouchers/'.$second.'/simulate';
        $this->actingAs($requester, 'sanctum')->postJson($url, $split)->assertNotFound();
        $this->actingAs($recipient, 'sanctum')->postJson($url, ['amount_minor' => 1001] + $split)->assertConflict();
        $this->assertDatabaseMissing('voucher_ledger_entries', ['order_id' => $order]);
        $this->postJson($url, $split)->assertOk()->assertJsonPath('data.other_minor', 1999)->assertJsonPath('data.remaining_minor', 999);
        $this->postJson($url, $split)->assertOk()->assertJsonPath('data.remaining_minor', 999);
        $this->postJson($url, ['request_key' => (string) Str::uuid()] + $split)->assertConflict();
        $this->assertVoucherDenied(409, fn () => $service->recoverSynthetic($finance, $second, 5));
        $this->assertVoucherDenied(409, fn () => $service->cancelSynthetic($finance, $second));
        $this->assertDatabaseHas('gift_vouchers', ['id' => $second, 'enabled' => true]);
        $this->actingAs($finance, 'web')->get('/admin/vouchers')->assertSee('Marketplace liability (paise) 999')->assertDontSee($code);
        $ledger = app(VoucherLedger::class);
        $this->assertSame(0, $ledger->reconcile()['difference']);
        $entry = DB::table('voucher_ledger_entries')->where('order_id', $order)->value('id');
        $this->assertVoucherDenied(403, fn () => $ledger->restore($recipient, $entry, 'full'));
        $this->assertSame('restored', $ledger->restore($finance, $entry, 'full'));
        $this->assertSame('restored', $ledger->restore($finance, $entry, 'full'));
        $this->assertSame(1000, $ledger->reconcile()['closing']);
        $this->assertSame(600, $service->simulate($second, 400, (string) Str::uuid(), $recipient, $this->syntheticOrder($recipient)));
        $last = DB::table('voucher_ledger_entries')->max('id');
        $this->assertSame('review', $ledger->restore($finance, $last, 'partial'));
        $this->travel(2)->days();
        $summary = $ledger->reconcile();
        $this->assertSame(600, $summary['expired']);
        $this->assertSame(600, $summary['opening']);
        $this->assertSame(0, $summary['difference']);
        $this->assertSame(1, $summary['reviews']);
        DB::table('voucher_funding_references')->where('voucher_id', $second)->update(['amount_minor' => 1001]);
        $this->assertSame(-1, $ledger->reconcile()['difference']);
        $this->assertVoucherDenied(409, fn () => $service->simulate($second, 1, (string) Str::uuid(), $recipient, $order));
    }

    private function syntheticOrder(User $user): int
    {
        $cart = DB::table('carts')->insertGetId(['user_id' => $user->id, 'status' => 'converted']);
        $checkout = DB::table('checkout_sessions')->insertGetId(['public_id' => (string) Str::uuid(), 'user_id' => $user->id, 'cart_id' => $cart, 'subtotal' => 20, 'grand_total' => 20, 'pricing_snapshot' => '{}', 'expires_at' => now()]);
        $order = DB::table('orders')->insertGetId(['order_number' => 'QA-'.$cart, 'user_id' => $user->id, 'checkout_session_id' => $checkout, 'currency' => 'INR', 'payment_method' => 'cod', 'subtotal' => 20, 'grand_total' => 20, 'shipping_address_snapshot' => '{}', 'placed_at' => now()]);
        $seller = DB::table('seller_accounts')->insertGetId(['legal_business_name' => 'QA', 'slug' => 'qa-'.$cart, 'status' => 'approved']);
        DB::table('seller_orders')->insert(['order_id' => $order, 'seller_account_id' => $seller, 'seller_order_number' => 'QA-S'.$cart]);

        return $order;
    }

    private function assertVoucherDenied(int $status, callable $operation): void
    {
        try {
            $operation();
            $this->fail('Voucher operation unexpectedly succeeded.');
        } catch (HttpExceptionInterface $error) {
            $this->assertSame($status, $error->getStatusCode());
        }
    }
}
