<?php

namespace Tests\Feature;

use App\Jobs\DeliverOrderNotice;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\CheckoutRule;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\SellerAccount;
use App\Models\User;
use App\Services\CampaignPreview;
use App\Services\CampaignProvider;
use App\Services\GiftVouchers;
use App\Services\OperationalChecks;
use App\Services\OrderNotices;
use App\Support\CatalogueMedia;
use App\Support\ProductMeasurements;
use App\Support\ReturnReasons;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Http\UploadedFile;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\RefreshDatabase;
use Tests\TestCase;

class AdminPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_checkout_rules_enforce_scope_and_reject_stale_updates(): void
    {
        $coupon = '/admin/checkout/coupon';
        $tax = '/admin/checkout/tax';
        $shipping = '/admin/checkout/shipping';
        $this->actingAs($this->account('support_agent'))->get($coupon)->assertForbidden();
        $this->actingAs($this->account('finance_admin'))->get($tax.'/create')->assertOk()->assertSee('HSN');
        $this->post($shipping)->assertForbidden();
        $this->actingAs($this->account('operations_admin'))->post($tax)->assertForbidden();
        $this->get($coupon)->assertOk()->assertSee('Add Coupon');
        $this->get($coupon.'/create')->assertOk()->assertSee('Add marketplace coupon');
        $auth = ['current_password' => 'password', 'revision' => 'new'];
        $data = ['code' => 'testcode', 'kind' => 'percentage', 'value' => '12', 'active' => '1', 'starts_at' => '2026-12-01T00:00:00+05:30', 'ends_at' => '2027-01-01T00:00:00+05:30', 'registered_only' => '0', 'reduces_taxable_value' => '1'] + $auth;
        $this->post($coupon, ['value' => '101'] + $data)->assertSessionHasErrors('value');
        $this->post($coupon, $data)->assertSessionHas('status');
        $this->post($coupon, $data)->assertConflict();
        $id = DB::table('checkout_rules')->where('code', 'TESTCODE')->sole()->id;
        $this->get($coupon.'/'.$id.'/edit')->assertOk()->assertSee('Edit TESTCODE');
        $this->get($coupon.'?scope=marketplace&status=active&kind=percentage&code=testcode')->assertOk()->assertSee('12%');
        $this->get($coupon.'?status=inactive')->assertOk()->assertDontSee('TESTCODE');
        foreach (range(1, 11) as $index) {
            $sellerRule = CheckoutRule::create(['scope' => 42, 'type' => 'coupon', 'code' => 'SHOP'.$index, 'settings' => ['active' => true] + array_diff_key($data, $auth)]);
        }
        $this->get($coupon.'?scope=seller&status=active&page=2')->assertOk()->assertSee('SHOP1')->assertDontSee('TESTCODE');
        $this->get($coupon.'/'.$sellerRule->id.'/edit')->assertNotFound();
        $edit = $this->get($coupon.'?edit='.$id)->assertOk()->assertSee('Edit TESTCODE');
        $update = ['revision' => $edit->viewData('revision'), 'active' => '0'] + $data;
        $this->post($coupon, $update)->assertSessionHas('status');
        $this->post($coupon, $update)->assertConflict();
        $this->get($coupon.'?status=inactive')->assertOk()->assertSee('TESTCODE')->assertDontSee('SHOP');
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.checkout.coupon', 'transition' => 'updated']);
        $this->post($shipping, ['code' => '400001', 'serviceable' => '0', 'charge' => '0'] + $auth)->assertSessionHas('status');
        $this->get($shipping)->assertOk()->assertSee('400001');
    }

    public function test_support_ticket_conversation_is_private_and_reopens_without_leaking_notes(): void
    {
        $customer = $this->account('customer');
        $other = $this->account('customer');
        $agent = $this->account('support_agent');
        $api = '/api/v1/support';
        $ticket = ['category' => 'dispute', 'subject' => '<script>unsafe</script>', 'body' => 'Missing item'];
        $this->getJson($api)->assertUnauthorized();
        $this->actingAs($customer, 'web')->postJson($api, ['order_id' => 999999] + $ticket)->assertNotFound();
        $id = $this->postJson($api, $ticket)->assertCreated()->json('data.id');
        $url = $api.'/'.$id;
        $admin = '/admin/support/'.$id;
        $this->app['auth']->forgetGuards();
        $headers = ['Authorization' => 'Bearer '.$other->createToken('support-test')->plainTextToken];
        $this->getJson($url, $headers)->assertNotFound();
        $this->postJson($url, ['body' => 'No', 'last_message' => 1], $headers)->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->account('finance_admin'), 'web')->post($admin)->assertForbidden();
        $this->actingAs($agent, 'web')->get('/admin/support?ticket='.$id)->assertOk()->assertSee($ticket['subject'])->assertDontSee($ticket['subject'], false);
        $note = ['kind' => 'note', 'body' => 'Private investigation', 'version' => 0];
        $this->post($admin, $note)->assertSessionHas('status');
        $this->post($admin, $note)->assertConflict();
        $this->post($admin, ['version' => 1, 'kind' => 'assign', 'agent_id' => $other->id] + $note)->assertUnprocessable();
        $this->post($admin, ['version' => 1, 'kind' => 'assign', 'agent_id' => $agent->id] + $note)->assertSessionHas('status');
        $this->post($admin, ['version' => 2, 'kind' => 'priority', 'priority' => 'urgent'] + $note)->assertSessionHas('status');
        $this->post($admin, ['version' => 3, 'kind' => 'reply', 'body' => 'Looking into it'])->assertSessionHas('status');
        $this->post($admin, ['version' => 4, 'kind' => 'resolved', 'body' => 'Delivered'])->assertSessionHas('status');
        $this->actingAs($customer, 'web')->getJson($api)->assertOk()->assertJsonPath('data.tickets.data.0.status', 'resolved')->assertDontSee('agent_id');
        $last = $this->getJson($url)->assertOk()->assertJsonCount(3, 'data.data')->assertDontSee('Private investigation')->assertDontSee('urgent')->assertDontSee('author_id')->json('data.data.0.id');
        $reply = ['body' => 'Still missing', 'last_message' => $last];
        $this->postJson($url, $reply)->assertOk();
        $this->postJson($url, $reply)->assertConflict();
        $this->assertDatabaseHas('support_tickets', ['id' => $id, 'status' => 'open', 'agent_id' => $agent->id]);
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.support.review', 'transition' => 'resolved']);
    }

    public function test_seller_group_changes_are_privileged_filtered_and_revision_checked(): void
    {
        $seller = SellerAccount::create(['legal_business_name' => 'One Store', 'slug' => 'one-store', 'status' => 'approved']);
        SellerAccount::create(['legal_business_name' => 'Other Store', 'slug' => 'other-store', 'status' => 'approved']);
        $url = '/admin/seller-groups';
        $this->actingAs($this->account('support_agent'))->get('/admin/sellers/groups/create')->assertForbidden();
        $data = ['name' => 'Books', 'current_password' => 'password'];
        $this->actingAs($this->account('finance_admin'))->post($url, $data)->assertForbidden();
        $this->actingAs($this->account('super_admin'))->post($url, $data)->assertSessionHas('status');
        $this->post($url, $data)->assertSessionHasErrors('name');
        $this->get('/admin/sellers/groups/create')->assertOk()->assertSee('Group name');
        $id = DB::table('seller_groups')->sole()->id;
        $path = $url.'/'.$seller->id;
        $assign = ['group_id' => $id, 'revision' => 0] + $data;
        $this->post($path, $assign)->assertSessionHas('status');
        $this->post($path, $assign)->assertConflict();
        $this->get('/admin/sellers?group='.$id)->assertOk()->assertSee('Seller group Books')->assertSee('One Store')->assertDontSee('Other Store');
        $this->post($path, ['group_id' => '', 'revision' => 1] + $data)->assertSessionHas('status');
        $this->get('/admin/sellers?group='.$id)->assertDontSee('One Store');
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.seller.group', 'transition' => $id.' to none']);
    }

    public function test_scheduled_approval_waits_for_due_time_and_quarantines_uncertain_capture(): void
    {
        Queue::fake();
        Mail::fake();
        Http::preventStrayRequests();
        $admin = $this->account('super_admin');
        $buyer = $this->account('customer');
        $this->actingAs($admin);
        $password = ['current_password' => 'password'];
        $this->post('/admin/notices', $password + ['template_name' => 'Readers', 'subject' => 'Hi :name', 'topic' => 'marketing', 'active' => 0, 'channel' => 'email', 'revision' => 0, 'body' => 'Hello :name. Preferences :link'])->assertSessionHas('status');
        $version = DB::table('notice_templates')->sole()->id;
        $this->get('/admin/campaigns/create')->assertOk()->assertSee('Campaign name');
        $this->post('/admin/campaigns', $password + ['template_id' => $version, 'name' => 'Scheduled'])->assertSessionHas('status');
        DB::table('notification_preferences')->insert(['user_id' => $buyer->id, 'email' => true, 'marketing' => true, 'updated_at' => now()]);
        $path = '/admin/campaigns/'.DB::table('marketing_campaigns')->sole()->id;
        $fields = $password + ['customer_id' => $buyer->id, 'mode' => 'queue'];
        $this->post($path, $fields + ['available_at' => '2020-01-01T12:00'])->assertSessionHasErrors('available_at');
        $this->post($path, $fields + ['available_at' => now()->addHour()->format('Y-m-d\TH:i')])->assertSessionHas('status');
        $this->post($path, $fields)->assertConflict();
        $this->get('/admin/campaigns')->assertSee('Earliest scheduled test');
        $row = DB::table('notice_deliveries')->sole();
        $this->assertSame($version, json_decode($row->email_snapshot, true)['revision']);
        $job = new DeliverOrderNotice($row->id);
        $service = app(OrderNotices::class);
        $job->handle($service);
        $this->travel(30)->minutes();
        $service->recover();
        Queue::assertNothingPushed();
        $this->travel(31)->minutes();
        $service->recover();
        $service->recover();
        Queue::assertPushed(DeliverOrderNotice::class, 1);
        $preview = $this->partialMock(CampaignPreview::class);
        $preview->shouldReceive('capture')->once()->withArgs(fn ($campaign) => $campaign->delivery_key === 'marketplace-campaign-'.$row->id)->andThrow(new TransportException('Ambiguous outcome'));
        $job->handle($service);
        $job->handle($service);
        $this->assertDatabaseHas('notice_deliveries', ['id' => $row->id, 'status' => 'review', 'attempts' => 1]);
        $this->get('/admin/campaigns')->assertSee('Uncertain outcome')->assertDontSee('Ambiguous outcome');
        $second = $this->account('customer');
        DB::table('notification_preferences')->insert(['user_id' => $second->id, 'email' => true, 'marketing' => true, 'updated_at' => now()]);
        $this->post($path, ['customer_id' => $second->id] + $fields)->assertSessionHas('status');
        $admin->roles()->detach();
        $secondId = DB::table('notice_deliveries')->where('user_id', $second->id)->value('id');
        (new DeliverOrderNotice($secondId))->handle($service);
        $this->assertDatabaseHas('notice_deliveries', ['id' => $secondId, 'status' => 'suppressed']);
        Mail::assertNothingSent();
        Http::assertNothingSent();
    }

    public function test_signed_provider_events_are_scoped_and_permanent_outcomes_only_suppress_marketing(): void
    {
        $secret = bin2hex(random_bytes(32));
        config(['marketplace.campaign_provider.event_secret' => $secret]);
        $provider = app(CampaignProvider::class);
        $this->assertTrue($provider->ready());
        config(['marketplace.campaign_provider.recipient' => 'outside@example.test']);
        $this->assertFalse($provider->ready());
        config(['marketplace.campaign_provider.recipient' => 'preview@example.test', 'marketplace.campaign_provider.driver' => 'unapproved']);
        $this->assertFalse($provider->ready());
        config(['marketplace.campaign_provider.driver' => 'simulation']);
        $admin = $this->account('super_admin');
        $auth = ['current_password' => 'password'];
        $this->actingAs($admin, 'web')->post('/admin/notices', $auth + ['template_name' => 'Updates', 'subject' => 'Hi :name', 'topic' => 'marketing', 'active' => 0, 'channel' => 'email', 'revision' => 0, 'body' => 'Hello :name. Preferences :link'])->assertSessionHas('status');
        $this->post('/admin/campaigns', $auth + ['template_id' => DB::table('notice_templates')->sole()->id, 'name' => 'Simulation'])->assertSessionHas('status');
        Queue::fake();
        foreach (['permanent_bounce', 'complaint'] as $failure) {
            $user = $this->account('customer');
            DB::table('notification_preferences')->insert(['user_id' => $user->id, 'marketing' => true, 'email' => true, 'updated_at' => now()]);
            $this->post('/admin/campaigns/1', $auth + ['customer_id' => $user->id, 'mode' => 'queue'])->assertSessionHas('status');
            $id = DB::table('notice_deliveries')->where('user_id', $user->id)->value('id');
            (new DeliverOrderNotice($id))->handle(app(OrderNotices::class));
            $url = '/api/v1/campaign-simulation/events';
            foreach (['transient', $failure] as $outcome) {
                $body = ['event_key' => (string) Str::uuid(), 'delivery_key' => 'marketplace-campaign-'.$id, 'outcome' => $outcome];
                $this->postJson($url, $body)->assertForbidden();
                $headers = ['X-Simulation-Signature' => hash_hmac('sha256', json_encode($body, JSON_THROW_ON_ERROR), $secret)];
                $this->postJson($url, $body, $headers)->assertCreated();
                $this->postJson($url, $body, $headers)->assertConflict();
                $this->assertDatabaseHas('notification_preferences', ['user_id' => $user->id, 'marketing' => $outcome === 'transient', 'email' => true]);
            }
        }
        $this->assertDatabaseCount('campaign_provider_events', 4);
        $this->get('/admin/campaigns')->assertSee('permanent bounce (1)')->assertSee('complaint (1)')->assertDontSee($secret);
    }

    public function test_campaign_worker_rechecks_consent_retries_and_never_contacts_recipients(): void
    {
        Queue::fake();
        Mail::fake();
        Http::preventStrayRequests();
        $admin = $this->account('super_admin');
        $this->actingAs($admin, 'web');
        $password = ['current_password' => 'password'];
        $this->post('/admin/notices', $password + ['template_name' => 'Readers', 'subject' => 'Hi :name', 'topic' => 'marketing', 'active' => 0, 'channel' => 'email', 'revision' => 0, 'body' => 'Hello :name. Preferences :link'])->assertSessionHas('status');
        $this->post('/admin/campaigns', $password + ['template_id' => DB::table('notice_templates')->sole()->id, 'name' => 'Test'])->assertSessionHas('status');
        $path = '/admin/campaigns/'.DB::table('marketing_campaigns')->sole()->id;
        foreach (['retry', 'uncertain', 'unsubscribe', 'suppression', 'archive'] as $case) {
            $buyer = $this->account('customer');
            $prefs = DB::table('notification_preferences')->where('user_id', $buyer->id);
            $data = $password + ['customer_id' => $buyer->id, 'mode' => 'queue'];
            if ($case === 'retry') {
                $this->post($path, $data)->assertSessionHasErrors('customer_id');
            }
            DB::table('notification_preferences')->insert(['user_id' => $buyer->id, 'email' => true, 'marketing' => true, 'updated_at' => now()]);
            $this->post($path, $data)->assertSessionHas('status', 'Simulation queued. External delivery disabled.');
            $record = DB::table('notice_deliveries')->where('user_id', $buyer->id);
            $id = $record->sole()->id;
            Queue::assertPushed(DeliverOrderNotice::class, fn ($job) => $job->deliveryId === $id);
            $job = new DeliverOrderNotice($id);
            $notices = app(OrderNotices::class);
            if ($case === 'retry') {
                $this->post($path, $data)->assertConflict();
                $mock = $this->partialMock(CampaignPreview::class);
                $mock->shouldReceive('capture')->once()->andThrow(new \RuntimeException('Temporary failure'));
                try {
                    $job->handle($notices);
                    $this->fail('Expected retry');
                } catch (\RuntimeException $error) {
                    $this->assertSame('retry', $record->sole()->status);
                }
                $this->app->forgetInstance(CampaignPreview::class);
            } elseif ($case === 'uncertain') {
                $mock = $this->partialMock(CampaignPreview::class);
                $mock->shouldReceive('capture')->once()->andThrow(new TransportException('Unconfirmed fixture'));
                $job->handle($notices);
                $job->handle($notices);
                $this->assertDatabaseHas('notice_deliveries', ['id' => $id, 'status' => 'review', 'attempts' => 1]);
                $this->app->forgetInstance(CampaignPreview::class);

                continue;
            } elseif ($case === 'unsubscribe') {
                $this->actingAs($buyer)->patchJson('/api/v1/notifications/unsubscribe')->assertOk();
                $this->getJson('/api/v1/notifications')->assertJsonCount(0, 'data.deliveries');
                $this->actingAs($admin, 'web');
            } elseif ($case === 'suppression') {
                $prefs->update(['marketing_suppressed_at' => now()]);
            } else {
                $this->post($path, $password + ['mode' => 'archive'])->assertSessionHas('status');
            }
            $job->handle($notices);
            $job->handle($notices);
            $this->assertSame($case === 'retry' ? 'simulated' : 'suppressed', $record->sole()->status);
            $this->assertSame($case === 'retry' ? 2 : 1, $record->sole()->attempts);
            if ($case === 'retry') {
                $receipt = DB::table('campaign_simulation_receipts')->sole();
                $this->assertSame('marketplace-campaign-'.$id, $receipt->delivery_key);
                $record->update(['status' => 'review']);
                $url = '/admin/campaigns/deliveries/'.$id.'/reconcile';
                $this->get('/admin/campaigns')->assertSee('Check capture receipt');
                $this->post($url, $password)->assertSessionHas('status');
                $this->post($url, $password)->assertNotFound();
                $this->assertDatabaseCount('campaign_simulation_receipts', 1);
                $this->assertDatabaseHas('notice_deliveries', ['id' => $id, 'status' => 'simulated', 'attempts' => 2]);
            }
        }
        $this->get('/admin/campaigns')->assertSee('Captured in memory (1)')->assertSee('Simulation suppressed (3)');
        $this->get('/admin/campaigns?from='.today()->toDateString())->assertSee('Worker attempts for simulated records: 2');
        $this->get('/admin/campaigns?until='.today()->subDay()->toDateString())->assertSee('No simulations for these dates.')->assertDontSee('Captured in memory (1)');
        $this->get('/admin/campaigns?from=2026-12-25&until=2026-12-24')->assertSessionHasErrors('until');
        Mail::assertNothingSent();
        Mail::assertNothingQueued();
    }

    public function test_uncertain_campaign_without_receipt_stays_quarantined(): void
    {
        Queue::fake();
        $admin = $this->account('super_admin');
        $buyer = $this->account('customer');
        $id = DB::table('notice_deliveries')->insertGetId([
            'user_id' => $buyer->id, 'event_key' => '1', 'channel' => CampaignPreview::CHANNEL,
            'status' => 'review', 'message' => 'Simulation', 'email_snapshot' => '{"revision":1}',
            'marketing' => true, 'mandatory' => false, 'attempts' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $url = '/admin/campaigns/deliveries/'.$id.'/reconcile';
        $this->actingAs($buyer, 'web')->post($url, ['current_password' => 'password'])->assertForbidden();
        $this->actingAs($admin, 'web')->post($url, ['current_password' => 'password'])->assertSessionHasErrors('delivery');
        (new DeliverOrderNotice($id))->handle(app(OrderNotices::class));
        $this->assertDatabaseHas('notice_deliveries', ['id' => $id, 'status' => 'review', 'attempts' => 1]);
        Queue::assertNothingPushed();
    }

    public function test_group_campaign_rechecks_membership_before_capture(): void
    {
        Queue::fake();
        $buyer = $this->account('customer');
        $this->actingAs($this->account('super_admin'));
        $password = ['current_password' => 'password'];
        $group = DB::table('customer_groups')->insertGetId(['name' => 'Readers', 'active' => true]);
        $other = DB::table('customer_groups')->insertGetId(['name' => 'Trade', 'active' => true]);
        DB::table('notification_preferences')->insert(['user_id' => $buyer->id, 'email' => true, 'marketing' => true, 'updated_at' => now()]);
        $this->post('/admin/notices', $password + ['template_name' => 'Books', 'subject' => 'Hi :name', 'topic' => 'marketing', 'active' => 0, 'channel' => 'email', 'revision' => 0, 'body' => 'Hello :name. Preferences :link'])->assertSessionHas('status');
        $this->post('/admin/campaigns', $password + ['template_id' => DB::table('notice_templates')->sole()->id, 'name' => 'Reader offers', 'group_id' => $group])->assertSessionHas('status');
        $this->get('/admin/campaigns?group='.$other)->assertOk()->assertDontSee('Reader offers');
        $path = '/admin/campaigns/'.DB::table('marketing_campaigns')->sole()->id;
        $payload = $password + ['customer_id' => $buyer->id, 'mode' => 'queue'];
        $this->post($path, $payload)->assertSessionHasErrors('customer_id');
        DB::table('customer_memberships')->insert(['user_id' => $buyer->id, 'group_id' => $group]);
        $this->post($path, $payload)->assertSessionHas('status');
        DB::table('customer_memberships')->where('user_id', $buyer->id)->update(['group_id' => $other]);
        (new DeliverOrderNotice(DB::table('notice_deliveries')->sole()->id))->handle(app(OrderNotices::class));
        $this->get('/admin/campaigns?group='.$group)->assertSee('Reader offers')->assertSee('Simulation suppressed (1)');
    }

    public function test_campaign_pins_safe_email_content_and_tests_only_in_memory(): void
    {
        Queue::fake();
        $url = '/admin/campaigns';
        $password = ['current_password' => 'password'];
        $this->actingAs($this->account('operations_admin'))->get($url)->assertForbidden();
        $this->post($url, $password)->assertForbidden();
        $this->actingAs($this->account('super_admin'));
        $template = $password + ['template_name' => 'Readers', 'subject' => 'Hello :name', 'html_body' => '<strong>:name</strong><br>:link', 'topic' => 'marketing', 'active' => 0, 'channel' => 'email', 'current_password' => 'password', 'revision' => 0, 'body' => 'Hello :name. Preferences :link'];
        foreach (['<p onclick="x">:name :link</p>', '<script>:name :link</script>', ':link {{ :name }}'] as $invalid) {
            $this->post('/admin/notices', ['html_body' => $invalid] + $template)->assertSessionHasErrors('html_body');
        }
        $this->post('/admin/notices', ['subject' => "X\r\nBcc: attacker"] + $template)->assertSessionHasErrors('subject');
        $this->post('/admin/notices', $template)->assertSessionHas('status');
        $group = DB::table('customer_groups')->insertGetId(['name' => 'Readers', 'active' => true]);
        $data = $password + ['template_id' => DB::table('notice_templates')->sole()->id, 'name' => 'Reader campaign', 'group_id' => $group];
        $this->post($url, $data)->assertSessionHas('status');
        $this->post($url, $data)->assertSessionHasErrors('name');
        $this->post('/admin/notices', ['revision' => $data['template_id'], 'subject' => 'Replacement :name'] + $template)->assertSessionHas('status');
        $this->assertDatabaseCount('notice_templates', 2);
        $this->assertSame($data['template_id'], DB::table('marketing_campaigns')->sole()->template_id);
        $this->get($url)->assertOk()->assertSee('Reader campaign')->assertSee('Hello Sample customer');
        $this->get($url)->assertSee(route('admin.marketing', ['group' => $group]));
        DB::table('customer_groups')->where('id', $group)->update(['active' => false]);
        $this->get($url)->assertSee('Target group inactive')->assertDontSee('Review potential subscribers');
        $this->get(route('admin.marketing', ['group' => $group]))->assertNotFound();
        $path = $url.'/'.DB::table('marketing_campaigns')->sole()->id;
        $admin = auth()->user();
        $this->actingAs($this->account('operations_admin'))->post($path, ['mode' => 'preview'] + $password)->assertForbidden();
        $this->actingAs($admin)->post($path, ['mode' => 'preview', 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->post($path, ['mode' => 'send'] + $password)->assertSessionHasErrors('mode');
        $this->post($path, ['mode' => 'preview'] + $password)->assertSessionHas('status', 'Test captured in memory. No external message sent.');
        $this->post($path, ['mode' => 'archive'] + $password)->assertSessionHas('status');
        $this->post($path, ['mode' => 'preview'] + $password)->assertConflict();
        $this->assertDatabaseCount('notice_deliveries', 0);
        Queue::assertNothingPushed();
    }

    #[TestWith(['order_confirmation', 'order', 'confirmed'])]
    #[TestWith(['order', 'order', 'packed'])]
    #[TestWith(['shipment', 'order', 'shipped'])]
    #[TestWith(['shipment', 'order', 'partially shipped'])]
    #[TestWith(['delivery', 'order', 'delivered'])]
    #[TestWith(['cancellation', 'order', 'cancelled'])]
    #[TestWith(['return_request', 'adjustment', 'requested'])]
    #[TestWith(['return_approval', 'adjustment', 'accepted'])]
    #[TestWith(['refund', 'adjustment', 'refunded'])]
    #[TestWith(['seller_approval', 'account', 'approved'])]
    #[TestWith(['payout', 'payout', 'approved'])]
    public function test_notice_event_override_uses_only_its_channel_and_falls_back_when_disabled(string $topic, string $family, string $status): void
    {
        Queue::fake();
        $customer = $this->account('customer');
        DB::table('notification_preferences')->insert(['user_id' => $customer->id, 'email' => true, 'in_app' => true, 'updated_at' => now()]);
        $this->actingAs($this->account('super_admin'));
        $default = config('marketplace.notices.templates.'.$family);
        $values = [':number' => 'QA-3', ':status' => $status, ':kind' => 'return'];
        $data = ['topic' => $topic, 'channel' => 'in_app', 'active' => 1, 'current_password' => 'password', 'revision' => 0, 'body' => 'Specific '.$default];
        $this->post('/admin/notices', $data)->assertSessionHas('status');
        $this->get('/admin/notices?topic='.$topic)->assertOk()->assertSee('Specific ');
        $notices = app(OrderNotices::class);
        $notices->queue($customer->id, 'first', $family, $values);
        $message = strtr($default, $values);
        $this->assertDatabaseHas('notice_deliveries', ['channel' => 'in_app', 'event_key' => 'first', 'message' => 'Specific '.$message]);
        $this->assertDatabaseHas('notice_deliveries', ['channel' => 'email', 'event_key' => 'first', 'message' => $message]);
        $this->post('/admin/notices', ['active' => 0, 'revision' => DB::table('notice_templates')->sole()->id] + $data)->assertSessionHas('status');
        $notices->queue($customer->id, 'second', $family, $values);
        $this->assertDatabaseHas('notice_deliveries', ['channel' => 'in_app', 'event_key' => 'second', 'message' => $message]);
    }

    public function test_saved_transactional_email_preview_is_privileged_and_never_delivered(): void
    {
        Mail::fake();
        Queue::fake();
        Http::preventStrayRequests();
        $admin = $this->account('super_admin');
        $password = ['current_password' => 'password'];
        $data = $password + ['topic' => 'order', 'body' => 'Order :number is :status', 'revision' => 0, 'active' => 0];
        $this->actingAs($admin)->post('/admin/notices', $data + ['channel' => 'email', 'template_name' => 'Orders',
            'subject' => 'Update for :number', 'html_body' => '<p>Order <strong>:number</strong> is :status</p>'])->assertSessionHas('status');
        $id = DB::table('notice_templates')->sole()->id;
        $path = "/admin/notices/$id/preview";
        $this->actingAs($this->account('support_agent'))->post($path, $password)->assertForbidden();
        $this->actingAs($admin)->post($path)->assertSessionHasErrors('current_password');
        $this->get('/admin/notices?topic=order&channel=email')->assertOk()->assertSee('Test saved email in memory')->assertSee('Update for Example order');
        $this->post($path, $password)->assertSessionHas('status', "Email revision #$id captured in memory. No external message sent.");
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.notices.preview', 'actor_id' => $admin->id]);
        $this->post('/admin/notices', $data + ['channel' => 'in_app'])->assertSessionHas('status');
        $this->post('/admin/notices/'.DB::table('notice_templates')->max('id').'/preview', $password)->assertNotFound();
        $this->assertDatabaseCount('notice_deliveries', 0);
        Mail::assertNothingSent();
        Queue::assertNothingPushed();
    }

    public function test_account_templates_protect_one_time_links(): void
    {
        $this->actingAs($this->account('super_admin'));
        foreach (['verification' => ':link', 'reset' => ':link', 'registration' => ':name'] as $topic => $body) {
            $this->get('/admin/notices?topic='.$topic)->assertOk()->assertSee('Yes, for future messages');
            $fields = compact('topic', 'body') + ['active' => 1, 'channel' => 'email', 'current_password' => 'password', 'revision' => 0];
            if ($body === ':link') {
                $this->post('/admin/notices', ['subject' => ':link'] + $fields)->assertSessionHasErrors('subject');
                $this->post('/admin/notices', ['body' => 'prefix:link'] + $fields)->assertSessionHasErrors('body');
            }
            $this->post('/admin/notices', $fields)->assertSessionHas('status');
        }
        $this->assertDatabaseCount('notice_deliveries', 0);
    }

    public function test_email_drafts_are_versioned_without_delivery_or_activation(): void
    {
        Queue::fake();
        $url = '/admin/notices';
        $this->actingAs($this->account('super_admin'));
        foreach (['gift_voucher', 'abandoned_cart', 'marketing'] as $topic) {
            $this->get($url.'?topic='.$topic)->assertOk()->assertSee('Draft email preview only')->assertDontSee('Yes, for future messages');
        }
        foreach (['payment_confirmation' => ':number', 'seller_registration' => ':seller'] as $topic => $body) {
            $this->get($url.'?topic='.$topic)->assertOk()->assertSee('Yes, for future messages');
            $fields = compact('topic', 'body') + ['active' => 1, 'current_password' => 'password', 'revision' => 0];
            $this->post($url, ['channel' => 'sms'] + $fields)->assertSessionHasErrors('channel');
            $this->post($url, ['channel' => 'email'] + $fields)->assertSessionHas('status');
        }
        $data = ['topic' => 'marketing', 'active' => 0, 'channel' => 'email', 'current_password' => 'password', 'revision' => 0, 'body' => 'Hello :name. Preferences :link'];
        $this->post($url, ['active' => 1] + $data)->assertSessionHasErrors('active');
        $this->post($url, ['body' => '<b>:name</b> :link'] + $data)->assertSessionHasErrors('body');
        $this->post($url, ['body' => ':name :link :token'] + $data)->assertSessionHasErrors('body');
        $this->post($url, $data)->assertSessionHas('status');
        $this->post($url, $data)->assertConflict();
        $this->get($url.'?topic=marketing')->assertSee('Hello Sample customer. Preferences https://example.test/preview');
        $this->assertDatabaseHas('notice_templates', ['topic' => 'marketing', 'active' => false]);
        $this->assertDatabaseCount('notice_deliveries', 0);
        Queue::assertNothingPushed();
    }

    public function test_template_overrides_preserve_preferences_and_retry_only_failed_in_app_deliveries(): void
    {
        Queue::fake();
        $url = '/admin/notices';
        $this->actingAs($this->account('support_agent'))->get($url)->assertForbidden();
        $this->actingAs($this->account('super_admin'))->get($url)->assertOk()->assertSee('Example preview');
        $data = ['current_password' => 'password', 'topic' => 'order', 'channel' => 'in_app', 'active' => 1, 'body' => 'Update :number · :status', 'revision' => 0];
        $this->post($url, ['body' => ':number :status :secret'] + $data)->assertSessionHasErrors('body');
        $this->post($url, $data)->assertSessionHas('status');
        $this->post($url, $data)->assertConflict();
        $customer = $this->account('customer');
        $notices = app(OrderNotices::class);
        $values = [':number' => 'Q-1', ':status' => 'confirmed'];
        foreach ([1, 2] as $attempt) {
            $notices->queue($customer->id, 'confirmed-7', 'order', $values);
        }
        $delivery = DB::table('notice_deliveries')->sole();
        $this->assertSame('Update Q-1 · confirmed', $delivery->message);
        $this->get($url.'?topic=order&event_only=1')->assertOk()->assertSee('Queued (1)')->assertDontSee('Update Q-1')->assertDontSee('confirmed-7');
        $this->get($url.'?topic=seller&event_only=1')->assertOk()->assertSee('No matching deliveries');
        $this->get($url.'?event_only=1&status=failed')->assertSee('Queued (1)')->assertSee('No matching deliveries');
        $retry = $url.'/'.$delivery->id.'/retry';
        $this->post($retry, $data)->assertConflict();
        DB::table('notice_deliveries')->where('id', $delivery->id)->update(['status' => 'failed']);
        $this->post($retry, $data)->assertSessionHas('status');
        $this->post($retry, $data)->assertConflict();
        $this->post($url, ['active' => 0, 'revision' => DB::table('notice_templates')->sole()->id] + $data)->assertSessionHas('status');
        $notices->queue($customer->id, 'next-order', 'order', $values);
        $this->assertDatabaseHas('notice_deliveries', ['event_key' => 'next-order', 'message' => strtr(config('marketplace.notices.templates.order'), $values)]);
        $this->assertDatabaseCount('notice_deliveries', 2);
    }

    public function test_published_content_is_scheduled_escaped_and_limited_to_safe_destinations(): void
    {
        Storage::fake('public');
        $url = '/admin/content';
        $this->actingAs($this->account('support_agent'))->get($url)->assertForbidden();
        $this->actingAs($this->account('super_admin'))->get($url)->assertOk();
        $data = ['kind' => 'page', 'slug' => 'about-us', 'title' => 'Sample about', 'body' => '<script>fixture()</script>', 'position' => 1, 'active' => 0, 'version' => 0];
        $this->post($url, $data)->assertSessionHas('status');
        $this->get('/pages/about-us')->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertStreamed();
        $this->get($url.'?edit=1')->assertOk()->assertSee('Sample about');
        $this->get($url.'/create?kind=banner')->assertOk()->assertSee('Desktop image');
        $this->get($url.'/1/edit')->assertOk()->assertSee('Sample about');
        $this->get($url.'?search=absent')->assertDontSee('Sample about');
        $this->post($url.'/1', ['active' => 1, 'version' => 1] + $data)->assertSessionHas('status');
        $this->get('/pages/about-us')->assertOk()->assertSee($data['body'])->assertDontSee($data['body'], false);
        $this->post($url, ['kind' => 'faq', 'slug' => 'demo-question', 'active' => 1, 'title' => 'Sample question'] + $data)->assertSessionHas('status');
        $this->get('/faq')->assertOk()->assertSee('Sample question');
        $map = $this->get('/sitemap.xml')->streamedContent();
        $this->assertStringContainsString('/pages/about-us', $map);
        $this->assertStringContainsString('/faq', $map);
        $this->assertStringNotContainsString('/account/support', $map);
        $banner = ['kind' => 'banner', 'slug' => 'example', 'title' => 'Fixture promotion', 'active' => 1, 'starts_at' => now()->addDay()->format('Y-m-d\TH:i'), 'ends_at' => now()->addDays(2)->format('Y-m-d\TH:i')] + $data;
        $this->post($url, ['destination' => '//outside.test', 'desktop' => UploadedFile::fake()->create('bad.svg')] + $banner)->assertSessionHasErrors(['destination', 'desktop', 'mobile']);
        $this->post($url, ['destination' => '/products', 'desktop' => UploadedFile::fake()->image('wide.jpg')->size(5121), 'mobile' => UploadedFile::fake()->image('small.png')->size(5121)] + $banner)->assertSessionHasErrors(['desktop', 'mobile']);
        $this->post($url, ['destination' => '/products', 'desktop' => UploadedFile::fake()->image('wide.jpg')->size(5120), 'mobile' => UploadedFile::fake()->image('small.png')->size(5120)] + $banner)->assertSessionHas('status');
        $this->get('/')->assertOk()->assertDontSee('Fixture promotion');
        $this->travel(25)->hours();
        $this->get('/')->assertOk()->assertSee('Fixture promotion')->assertSee('srcset=', false);
        $this->travel(25)->hours();
        $this->get('/')->assertOk()->assertDontSee('Fixture promotion');
        $this->travelBack();
    }

    public function test_finance_local_dates_respect_dst_and_preserve_raw_exports_and_currency_codes(): void
    {
        $this->actingAs($this->account('super_admin'));
        $data = ['brand_name' => 'Local', 'version' => 0, 'pause_checkout' => 0, 'pause_cod' => 0, 'pause_online' => 1, 'current_password' => 'password'];
        $this->post('/admin/settings', ['finance_timezone' => 'Invalid/Place', 'currency_labels' => 'BAD!'] + $data)->assertSessionHasErrors('finance_timezone');
        $this->post('/admin/settings', ['currency_labels' => "INR One\nINR Two"] + $data)->assertSessionHasErrors('currency_labels');
        $this->post('/admin/settings', ['finance_timezone' => 'America/New_York', 'currency_labels' => "INR Indian rupee\nUSD US dollar"] + $data)->assertSessionHas('status');
        $this->get('/admin/finance/payments')->assertOk()->assertSee('Indian rupee')->assertSee('US dollar');
        foreach (['2026-03-08 04:59:59', '2026-03-08 05:00:00', '2026-03-09 03:59:59', '2026-03-09 04:00:00'] as $i => $date) {
            DB::table('payment_webhook_events')->insert(['event_id' => 'zone-'.$i, 'provider' => 'sample', 'event_type' => 'sample', 'created_at' => $date]);
        }
        $url = '/admin/finance/webhooks?from=2026-03-08&until=2026-03-08';
        $this->get($url)->assertOk()->assertSee('2026-03-08 00:00:00 -05:00')->assertSee('2026-03-08 23:59:59 -04:00')->assertDontSee('zone-0')->assertDontSee('zone-3');
        $csv = $this->get($url.'&format=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('2026-03-09 03:59:59', $csv);
        $this->assertStringNotContainsString('zone-3', $csv);
        $this->post('/admin/settings', ['version' => 1, 'currency_labels' => ''] + $data)->assertSessionHas('status');
        $this->get('/admin/finance/payments')->assertOk()->assertDontSee('Indian rupee')->assertSee('America/New_York');
    }

    public function test_settings_revisions_preserve_omitted_fields_and_respond_to_explicit_clears(): void
    {
        Storage::fake('public');
        $actor = $this->account('super_admin');
        $this->actingAs($actor);
        $data = ['brand_name' => 'First', 'pause_checkout' => 0, 'pause_cod' => 0, 'pause_online' => 1, 'current_password' => 'password'];
        $this->post('/admin/settings', ['version' => 0, 'logo' => UploadedFile::fake()->create('bad.svg', 4, 'image/svg+xml')] + $data)->assertSessionHasErrors('logo');
        foreach ([4, 11] as $limit) {
            $this->post('/admin/settings', ['version' => 0, 'image_limit_mib' => $limit] + $data)->assertSessionHasErrors('image_limit_mib');
        }
        $this->post('/admin/settings', ['version' => 0, 'image_limit_mib' => 10, 'logo' => UploadedFile::fake()->image('logo.png'), 'contact_email' => 'store@example.test', 'backup_time' => '03:30'] + $data)->assertSessionHas('status');
        $this->get('/admin/settings')->assertOk()->assertSee('name="image_limit_mib" value="10"', false);
        $policy = app(CatalogueMedia::class);
        $this->assertSame(10, $policy->mib);
        $this->get('/admin/content/create?kind=banner')->assertOk()->assertSee('10 MiB each');
        foreach (['categories', 'brands'] as $section) {
            $url = '/admin/catalogue/'.$section;
            $item = ['name' => 'Media test', 'slug' => 'media-test'];
            $this->post($url, $item + ['image' => UploadedFile::fake()->image('large.jpg')->size(10241)])->assertSessionHasErrors('image');
            $this->post($url, $item + ['image' => UploadedFile::fake()->image('valid.jpg')->size(10240)])->assertSessionHas('status');
        }
        if (ini_parse_quantity(ini_get('upload_max_filesize')) === 2097152) {
            $this->assertTrue($policy->limited);
        }
        foreach ([10240, 10241] as $size) {
            $this->assertSame($size === 10240, validator(['image' => UploadedFile::fake()->image('a.png')->size($size)], ['image' => $policy->rules()])->passes());
        }
        $first = DB::table('marketplace_preferences')->sole();
        $logo = json_decode($first->settings, true)['logo'];
        Storage::disk('public')->assertExists($logo);
        $this->post('/admin/settings', ['version' => $first->id, 'brand_name' => 'Second', 'contact_email' => null] + $data)->assertSessionHas('status');
        $last = json_decode(DB::table('marketplace_preferences')->latest('id')->value('settings'), true);
        $this->assertSame(10, $last['image_limit_mib']);
        $this->assertNull($last['contact_email']);
        $this->assertSame($logo, $last['logo']);
        $this->assertSame('03:30', $last['backup_time']);
        $this->get('/admin/settings')->assertOk()->assertSee('Version '.$first->id.' by staff #'.$actor->id)->assertSee('Brand Name')->assertDontSee('store@example.test');
        $this->assertSame($first->settings, DB::table('marketplace_preferences')->where('id', $first->id)->value('settings'));
    }

    public function test_operations_rejects_wildcard_proxies_and_missing_retention_without_disclosing_contacts(): void
    {
        config(['marketplace.operations.trusted_proxies' => '*', 'marketplace.operations.backup_retention_days' => 0,
            'marketplace.operations.alert_owner' => 'private@example.test']);
        $checks = app(OperationalChecks::class);
        $this->assertFalse($checks->configuration()['Ingress declared as direct or explicit proxy IP addresses']);
        $this->assertFalse($checks->configuration()['Backup retention days specified']);
        config(['marketplace.operations.trusted_proxies' => '192.0.2.1', 'marketplace.operations.backup_retention_days' => 7]);
        $this->assertTrue($checks->configuration()['Ingress declared as direct or explicit proxy IP addresses']);
        $this->assertTrue($checks->configuration()['Backup retention days specified']);
        $this->actingAs($this->account('super_admin'))->get('/admin/health')->assertOk()->assertDontSee('private@example.test');
    }

    public function test_preflight_flags_unsafe_configuration_and_worker_completion_excludes_sync_jobs(): void
    {
        config(['queue.default' => 'database', 'queue.connections.database.retry_after' => 60, 'app.debug' => true, 'marketplace.backup.archive_password' => 'hidden-fixture']);
        $this->artisan('marketplace:ops-status --preflight')->expectsOutput('CHECK Distinct staging and production HTTPS origins')->expectsOutput('OK Inventory matches reservations and movements')->expectsOutput('OK Seller settlements reconcile')->expectsOutput('CHECK Asynchronous worker completion recorded in shared cache')->expectsOutput('OK No failed queue jobs')->expectsOutput('OK Application key configured')->expectsOutput('CHECK Scheduler heartbeat within two minutes')->expectsOutput('OK No deliveries awaiting reconciliation')->expectsOutput('CHECK Debug disabled')
            ->expectsOutput('CHECK Persistent queue with retry interval over 60 seconds')
            ->expectsOutput('CHECK Application archive protection configured')->expectsOutput('OK Migration files applied')->assertFailed();
        $this->freezeTime();
        $actor = $this->account('super_admin');
        $job = $this->createStub(Job::class);
        event(new JobProcessed('sync', $job));
        $this->actingAs($actor)->get('/admin/health')->assertSee('No recent worker completion recorded')->assertDontSee('hidden-fixture');
        event(new JobProcessed('database', $job));
        $this->get('/admin/health')->assertSee('0 seconds since last worker completion');
    }

    public function test_health_exposes_only_queue_counts_and_current_scheduler_evidence(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('backups/application-20261218-125959-123456.zip', '');
        $admin = $this->account('super_admin');
        $this->actingAs($admin)->get('/admin/health')->assertSee('No recent heartbeat recorded')->assertSee('Empty backup');
        $this->freezeTime();
        $tick = collect(Schedule::events())->sole(fn ($event) => $event->description === 'marketplace:scheduler-heartbeat');
        $tick->run(app());
        foreach ([[null, -40], [null, 600], [now()->timestamp, -70]] as [$reserved, $offset]) {
            DB::table('jobs')->insert(['queue' => 'private-queue', 'payload' => 'private-payload', 'attempts' => 0,
                'reserved_at' => $reserved, 'available_at' => now()->timestamp + $offset, 'created_at' => now()->timestamp]);
        }
        $this->get('/admin/health')->assertOk()->assertSee('Ready 1 / Reserved 1 / Delayed 1')->assertSee('waited 40 seconds')
            ->assertSee('0 seconds since last tick')->assertDontSee('private-queue')->assertDontSee('private-payload');
        $this->travel(4)->minutes();
        $this->get('/admin/health')->assertSee('Check the scheduler and shared cache');
        $this->assertDatabaseHas('marketplace_audits', ['actor_id' => $admin->id, 'action' => 'admin.health']);
    }

    public function test_settings_and_health_are_privileged_and_do_not_disclose_credentials(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('backups/marketplace-20261218-125959-123456.sql', 'test-backup-private');
        config(['marketplace.backup.archive_password' => 'test-only-secret']);
        $this->actingAs($this->account('operations_admin'))->get('/admin/health')->assertForbidden();
        $this->post('/admin/settings')->assertForbidden();
        $this->actingAs($this->account('super_admin'))->get('/admin/settings')->assertOk()->assertDontSee('test-only-secret');
        $data = ['brand_name' => 'QA Marketplace', 'contact_email' => 'contact@example.test', 'maintenance_message' => '<script>fixture()</script>', 'pause_checkout' => 0, 'pause_online' => 1, 'pause_cod' => 0, 'current_password' => 'password', 'version' => 0, 'backup_time' => '04:15', 'meta_title' => 'QA homepage'];
        $this->post('/admin/settings', ['backup_time' => '99:00', 'display_labels' => ['invented' => []]] + $data)->assertSessionHasErrors(['backup_time', 'display_labels']);
        $this->post('/admin/settings', ['length_unit' => 'feet', 'weight_unit' => 'stone'] + $data)->assertSessionHasErrors(['length_unit', 'weight_unit']);
        $data += ['length_unit' => 'in', 'weight_unit' => 'oz'];
        $this->post('/admin/settings', ['return_reasons' => ['unknown' => 'optional']] + $data)->assertSessionHasErrors('return_reasons');
        $data['return_reasons'] = array_fill_keys(array_keys(ReturnReasons::LABELS), 'required');

        $data['directory'] = ['country' => 'India', 'region_state' => 'Kerala', 'zone' => 'Central', 'service_language' => 'Malayalam'];
        $data['display_labels'] = ['return_accepted' => ['label' => 'Awaiting parcel', 'position' => 3, 'active' => 1], 'refund_completed' => ['label' => 'Refund recorded', 'position' => 2, 'active' => 1], 'confirmed' => ['label' => 'Accepted <test>', 'position' => 0, 'active' => 1, 'description' => 'Recorded'], 'cancelled' => ['label' => 'Do not show', 'position' => 1, 'active' => 0]];
        $this->post('/admin/settings', $data)->assertSessionHas('status');
        $this->get('/admin/locations/create')->assertOk()->assertSee('Kerala')->assertSee('Central')->assertSee('Malayalam');
        $this->get('/account/cancellations')->assertOk()->assertSee('Awaiting parcel')->assertSee('Refund recorded')->assertSee('Complete')->assertSee('Pending')->assertSee('Replacement sent')->assertSee('Credit issued');
        $this->get('/account/orders')->assertOk()->assertSee('Accepted &lt;test&gt;', false)->assertDontSee('Do not show')->assertSee('value="confirmed"', false);

        $this->get('/admin/settings')->assertOk()->assertSee('value="in" selected', false)->assertSee('value="oz" selected', false);
        $this->post('/admin/settings', $data)->assertConflict();
        $this->post('/admin/settings', $data)->assertTooManyRequests();
        $this->assertStringNotContainsString('password', DB::table('marketplace_preferences')->sole()->settings);
        $this->get('/')->assertOk()->assertSee('QA Marketplace')->assertSee('QA homepage')->assertSee('contact@example.test')->assertDontSee($data['maintenance_message'], false);
        $this->get('/admin/health')->assertOk()->assertSee('19 bytes')->assertDontSee('test-backup-private')->assertDontSee('test-only-secret');
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.settings.save']);
    }

    public function test_catalogue_measurements_only_convert_recorded_values_for_display(): void
    {
        $variant = new ProductVariant(['length_mm' => 254, 'weight_grams' => 1000]);
        $this->assertSame('Length 25.4 cm / Weight 1 kg', ProductMeasurements::describe($variant, []));
        $this->assertSame('Length 10 in / Weight 35.273962 oz', ProductMeasurements::describe($variant, ['length_unit' => 'in', 'weight_unit' => 'oz']));
        $this->assertSame('Length 254 mm / Weight 2.204623 lb', ProductMeasurements::describe($variant, ['length_unit' => 'mm', 'weight_unit' => 'lb']));
        $this->assertSame('Length 25.4 cm / Weight 1000 g', ProductMeasurements::describe($variant, ['weight_unit' => 'g']));
        $this->assertSame(254, $variant->length_mm);
        $this->assertSame(1000, $variant->weight_grams);
    }

    public function test_voucher_preview_is_synthetic_pinned_private_and_idempotent(): void
    {
        Queue::fake();
        Mail::fake();
        Http::preventStrayRequests();
        $actor = $this->account('super_admin');
        $password = ['current_password' => 'password'];
        $this->actingAs($actor)->post('/admin/notices', $password + ['topic' => 'gift_voucher', 'active' => 0, 'channel' => 'email', 'revision' => 0, 'template_name' => 'Gift', 'subject' => 'Gift', 'body' => 'Hello :name'])->assertSessionHas('status');
        $version = DB::table('notice_templates')->sole()->id;
        $input = $password + ['template_id' => $version, 'revision' => 2];
        foreach ([false, true] as $revoke) {
            $this->post('/admin/vouchers', $password + ['request_key' => (string) Str::uuid(), 'value_minor' => 1000, 'currency' => 'INR', 'recipient' => 'private@example.test', 'issue_on' => today()->toDateString()])->assertSessionHas('status');
            $id = DB::table('gift_vouchers')->max('id');
            $url = '/admin/vouchers/'.$id;
            $this->post($url, $password + ['revision' => 1, 'enabled' => 1])->assertSessionHas('status');
            $this->post($url.'/preview', $input)->assertConflict();
            DB::table('gift_vouchers')->where('id', $id)->update(['synthetic' => true]);
            $this->actingAs($this->account('finance_admin'))->post($url.'/preview', $input)->assertForbidden();
            $this->actingAs($actor)->get('/admin/vouchers')->assertSee('Test voucher email')->assertDontSee('private@example.test');
            $this->post($url.'/preview', $input)->assertSessionHas('status');
            $this->post($url.'/preview', $input)->assertSessionHas('status');
            $delivery = DB::table('notice_deliveries')->where('event_key', (string) $id)->sole();
            $this->assertStringNotContainsString('private', $delivery->email_snapshot);
            $previewAudits = DB::table('marketplace_audits')->where('action', 'admin.voucher.preview')->orderBy('id');
            $history = $previewAudits->get()->all();
            $this->actingAs($this->account('super_admin'))->post($url.'/preview', $input)->assertConflict();
            $this->assertEquals($delivery, DB::table('notice_deliveries')->where('event_key', (string) $id)->sole());
            $this->assertEquals($history, $previewAudits->get()->all());
            $this->actingAs($actor);
            if ($revoke) {
                $this->post($url, $password + ['revision' => 2, 'enabled' => 0])->assertSessionHas('status');
            } else {
                $mock = $this->partialMock(CampaignPreview::class);
                $mock->shouldReceive('captureVersion')->once()->with($version)->andThrow(new \RuntimeException);
                try {
                    (new DeliverOrderNotice($delivery->id))->handle(app(OrderNotices::class));
                    $this->fail('Expected retry');
                } catch (\RuntimeException $error) {
                    $this->assertDatabaseHas('notice_deliveries', ['id' => $delivery->id, 'status' => 'retry']);
                }
                $this->app->forgetInstance(CampaignPreview::class);
            }
            (new DeliverOrderNotice($delivery->id))->handle(app(OrderNotices::class));
            (new DeliverOrderNotice($delivery->id))->handle(app(OrderNotices::class));
            $this->assertDatabaseHas('notice_deliveries', ['id' => $delivery->id, 'status' => $revoke ? 'suppressed' : 'simulated', 'attempts' => $revoke ? 1 : 2]);
        }
        Queue::assertPushed(DeliverOrderNotice::class, 2);
        $this->assertSame(2, DB::table('marketplace_audits')->where('action', 'admin.voucher.preview')->count());
        $this->assertDatabaseCount('gift_voucher_redemptions', 0);
        Mail::assertNothingSent();
    }

    public function test_voucher_drafts_are_private_and_simulation_rejects_duplicate_or_excess_spend(): void
    {
        $url = '/admin/vouchers';
        $data = ['request_key' => (string) Str::uuid(), 'value_minor' => 1000, 'currency' => 'INR', 'recipient' => 'voucher@example.test', 'issue_on' => today()->toDateString(), 'expires_on' => today()->addDay()->toDateString(), 'current_password' => 'password'];
        $this->actingAs($this->account('support_agent'))->get($url)->assertForbidden();
        $this->actingAs($this->account('finance_admin'))->get($url)->assertOk()->assertDontSee('Create voucher draft');
        $this->get('/admin/vouchers/create')->assertForbidden();
        $this->post($url, $data)->assertForbidden();
        $this->actingAs($this->account('super_admin'))->post($url, ['value_minor' => 0, 'currency' => 'USD', 'expires_on' => '2000-01-01'] + $data)->assertSessionHasErrors(['value_minor', 'currency', 'expires_on']);
        $this->post($url, $data)->assertSessionHas('status');
        $this->post($url, $data)->assertSessionHas('status');
        $this->post($url, ['value_minor' => 2000] + $data)->assertConflict();
        $row = DB::table('gift_vouchers')->sole();
        $this->assertNotSame($data['recipient'], $row->recipient);
        $this->assertFalse((bool) $row->enabled);
        $this->get($url.'?voucher='.$row->id)->assertOk()->assertSee('No redemptions recorded')->assertDontSee($data['recipient'])->assertDontSee($row->code_hash);
        $enable = ['current_password' => 'password', 'enabled' => 1, 'revision' => 1];
        $this->post($url.'/'.$row->id, $enable)->assertSessionHas('status');
        $this->post($url.'/'.$row->id, $enable)->assertConflict();
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.voucher.enable']);
        $service = app(GiftVouchers::class);
        $key = (string) Str::uuid();
        try {
            $service->simulate($row->id, 100, $key);
            $this->fail('Normal drafts cannot be redeemed.');
        } catch (HttpExceptionInterface $error) {
            $this->assertSame(404, $error->getStatusCode());
        }
        DB::table('gift_vouchers')->where('id', $row->id)->update(['synthetic' => true]);
        $this->assertSame(600, $service->simulate($row->id, 400, $key));
        $this->assertSame(600, $service->simulate($row->id, 400, $key));
        foreach ([[$key, 399], [(string) Str::uuid(), 601]] as [$requestKey,$amount]) {
            try {
                $service->simulate($row->id, $amount, $requestKey);
                $this->fail('Conflicting or excessive redemption accepted.');
            } catch (HttpExceptionInterface $error) {
                $this->assertSame(409, $error->getStatusCode());
            }
        }
        $this->assertDatabaseCount('gift_voucher_redemptions', 1);
        $report = $url.'?voucher='.$row->id;
        $this->get($report)->assertOk()->assertSee('Synthetic drafts 1 / Face value 1000');
        $csv = $this->get($report.'&format=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('INR,1000,400', $csv);
        $this->assertStringNotContainsString($data['recipient'], $csv);
        $this->assertStringNotContainsString($row->code_hash, $csv);
        $this->assertStringStartsWith('PK', $this->get($report.'&format=xlsx')->assertOk()->streamedContent());
        $this->get($report.'&until=2000-01-01')->assertOk()->assertDontSee('Remaining 600')->assertSee('No matching drafts.');
        $this->get($url.'?voucher='.$row->id)->assertOk()->assertSee('Unused draft amount 600')->assertSee('Remaining 600');
    }

    public function test_public_locations_require_approved_owners_and_guard_changes(): void
    {
        $url = '/admin/locations';
        $seller = SellerAccount::create(['legal_business_name' => 'Book Store', 'slug' => 'book-store', 'status' => 'approved']);
        $data = ['code' => 'main-hall', 'seller_account_id' => $seller->id, 'name' => 'Main hall', 'contact' => 'desk@example.test', 'hours' => 'Weekdays', 'address' => '<script>Example</script>', 'active' => 1, 'revision' => 0, 'current_password' => 'password'];
        $this->actingAs($this->account('support_agent'))->get($url)->assertForbidden();
        $this->post($url, $data)->assertForbidden();
        $this->actingAs($this->account('super_admin'))->post($url, $data)->assertSessionHas('status');
        $this->post($url, ['country' => 'Unknown', 'code' => 'new-location'] + $data)->assertSessionHasErrors('country');
        $this->post($url, $data)->assertSessionHasErrors('code');
        $id = DB::table('store_locations')->value('id');
        $this->get($url.'?seller='.$seller->id)->assertOk()->assertSee('Main hall');
        $this->get('/locations')->assertOk()->assertSee('desk@example.test')->assertSee('Weekdays')->assertSee('&lt;script&gt;Example', false);
        $seller->update(['status' => 'suspended']);
        $this->get('/locations')->assertOk()->assertDontSee('Main hall');
        $edit = ['revision' => 1, 'active' => 0] + $data;
        $this->post($url.'/'.$id, $edit)->assertSessionHasErrors(['code', 'seller_account_id']);
        unset($edit['code'],$edit['seller_account_id']);
        $this->post($url.'/'.$id, $edit)->assertSessionHas('status');
        $this->post($url.'/'.$id, $edit)->assertConflict();
        $this->post($url.'/'.$id, ['revision' => 2, 'active' => 1] + $edit)->assertNotFound();
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.locations.save']);
    }

    public function test_finance_comparison_uses_adjacent_calendar_periods(): void
    {
        $this->actingAs($this->account('finance_admin'))->get('/admin?until=2026-12-14')->assertOk()
            ->assertSee('2026-12-08 through 2026-12-14')->assertSee('2026-12-01 through 2026-12-07');
        $this->get('/admin?from=2026-12-01&until=2026-12-01')->assertOk()->assertSee('2026-11-30 through 2026-11-30');
        $this->actingAs($this->account('support_agent'))->get('/admin')->assertOk()->assertDontSee('Period comparison');
    }

    private function account(string $role): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('name', $role)->firstOrFail());

        return $user;
    }

    public function test_non_staff_and_unverified_staff_cannot_enter(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Forgot password');
        foreach (['customer', 'seller_owner', 'seller_staff', 'super_admin'] as $role) {
            $user = $this->account($role);
            if ($role === 'super_admin') {
                $user->forceFill(['email_verified_at' => null])->save();
            }
            $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_access_is_rechecked_and_audit_is_permission_scoped(): void
    {
        $user = $this->account('support_agent');
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertDontSee('/admin/activity');
        $this->get('/admin/activity')->assertForbidden();
        $user->roles()->sync([Role::where('name', 'auditor_analyst')->firstOrFail()->id]);
        $this->get('/admin/activity?module=admin')->assertOk()->assertSee('admin.authenticate');
        $this->get('/admin/activity?actor_id=99999')->assertSee('No matching activity');
        $user->roles()->detach();
        $this->get('/admin')->assertForbidden();
    }

    public function test_suspension_denies_existing_session_and_bearer_token(): void
    {
        $user = $this->account('finance_admin');
        $token = $user->createToken('test')->plainTextToken;
        $this->actingAs($user);
        $user->forceFill(['suspended_at' => now()])->save();
        $this->get('/admin')->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/user')->assertForbidden();
        $this->postJson('/api/v1/auth/login', ['login' => $user->email, 'password' => 'password'])->assertUnprocessable();
    }

    public function test_password_rotation_requires_current_password_revokes_tokens_and_ends_session(): void
    {
        $user = $this->account('operations_admin');
        $user->createToken('test');
        $this->actingAs($user)->get('/admin/profile')->assertOk()->assertSee($user->email);
        $data = ['password' => 'Replacement123!', 'password_confirmation' => 'Replacement123!'];
        $this->post('/admin/password', $data + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->post('/admin/password', $data + ['current_password' => 'password'])->assertRedirect('/admin/login');
        $this->assertGuest();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->post('/admin/login', ['email' => $user->email, 'password' => $data['password']])->assertRedirect('/admin');
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_customer_field_definitions_are_privileged_versioned_and_audited(): void
    {
        $path = '/admin/customer-fields';
        $data = ['label' => 'Reader <script>', 'kind' => 'radio', 'context' => 'profile', 'revision' => 0, 'active' => 1, 'required' => 1, 'position' => 4];
        $this->actingAs($this->account('operations_admin'))->get($path)->assertForbidden();
        $this->post($path, $data)->assertForbidden();
        $this->actingAs($this->account('super_admin'))->post($path, $data)->assertSessionHasErrors('choices');
        $this->post($path, $data + ['choices' => 'One
One'])->assertSessionHasErrors('choices');
        $this->post($path, $data + ['choices' => 'One
Two'])->assertSessionHas('status');
        $this->post($path, $data + ['choices' => 'One'])->assertSessionHasErrors('label');
        $this->get($path)->assertOk()->assertSee('Reader &lt;script&gt;', false)->assertSee('One, Two');
        $field = DB::table('customer_fields')->sole();
        $this->get($path.'/create')->assertOk()->assertSee('Create field');
        $this->get($path.'/'.$field->id.'/edit')->assertOk()->assertSee('One, Two')->assertSee('Update field');
        $edit = ['active' => 0, 'required' => 0, 'position' => 2, 'revision' => 1];
        $this->post($path.'/'.$field->id, $edit + ['kind' => 'text'])->assertSessionHasErrors('kind');
        $this->post($path.'/'.$field->id, $edit)->assertSessionHas('status');
        $this->post($path.'/'.$field->id, $edit)->assertConflict();
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.customer_fields.save']);
    }

    public function test_marketing_report_requires_both_preferences_and_excludes_suspended_accounts(): void
    {
        $url = '/admin/marketing';
        $customer = $this->account('customer');
        $this->actingAs($customer)->get($url)->assertForbidden();
        $this->actingAs($this->account('operations_admin'))->get($url)->assertForbidden();
        $this->actingAs($this->account('super_admin'))->get($url)->assertOk()->assertSee('No matching subscribers');
        DB::table('notification_preferences')->insert(['user_id' => $customer->id, 'marketing' => true, 'email' => false, 'updated_at' => now()]);
        $this->get($url)->assertSee('No matching subscribers');
        DB::table('notification_preferences')->where('user_id', $customer->id)->update(['email' => true]);
        $this->get($url)->assertSee('Customer #'.$customer->id)->assertDontSee($customer->email);
        $path = $url.'/'.$customer->id.'/suppression';
        $this->post($path, ['mode' => 'suppress'])->assertSessionHasErrors('current_password');
        $this->post($path, ['mode' => 'suppress', 'current_password' => 'password'])->assertSessionHas('status');
        $this->post($path, ['mode' => 'suppress', 'current_password' => 'password'])->assertConflict();
        $this->get($url)->assertSee('No matching subscribers')->assertSee('Release marketing for #'.$customer->id);
        $this->post($path, ['mode' => 'release', 'current_password' => 'password'])->assertSessionHas('status');
        $this->get($url)->assertSee('No matching subscribers')->assertSee('No suppressed accounts');
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.marketing', 'response_status' => 200]);
        $this->get($url.'?from=2026-01-02&until=2026-01-01')->assertSessionHasErrors('until');
        DB::table('notification_preferences')->where('user_id', $customer->id)->update(['marketing' => false]);
        $this->get($url)->assertSee('No matching subscribers');
        DB::table('notification_preferences')->where('user_id', $customer->id)->update(['marketing' => true]);
        $customer->forceFill(['suspended_at' => now()])->save();
        $this->get($url)->assertSee('No matching subscribers');
        $this->assertDatabaseCount('notice_deliveries', 0);
    }

    public function test_customer_groups_protect_assignments_and_preserve_inactive_history(): void
    {
        $customer = $this->account('customer');
        $staff = $this->account('operations_admin');
        $admin = $this->account('super_admin');
        $path = '/admin/customer-groups';
        $membership = '/admin/customers/'.$customer->id.'/membership';
        $create = ['name' => 'Readers', 'description' => '<script>bad()</script>', 'mode' => 'default', 'previous_default' => 0, 'revision' => 0];
        $this->actingAs($customer)->patch($membership, ['previous' => 0])->assertForbidden();
        $this->actingAs($staff)->post($path, $create)->assertForbidden();
        $this->actingAs($admin)->post($path, $create)->assertSessionHas('status');
        $id = DB::table('customer_groups')->value('id');
        $this->get($path)->assertOk()->assertSee('Readers')->assertDontSee('name="description"', false);
        $this->getJson($path.'?sort=invalid')->assertUnprocessable()->assertJsonValidationErrors('sort');
        $this->get($path.'/create')->assertOk()->assertSee('Create group');
        $this->get($path.'/'.$id.'/edit')->assertOk()->assertSee('Save Readers');
        $this->actingAs($staff)->get($path.'/'.$id.'/edit')->assertForbidden();
        $this->actingAs($admin);
        $this->get('/admin/customers?group='.$id)->assertOk()->assertSee($customer->name)->assertSee('Readers (automatic)')->assertDontSee('<script>bad()', false);
        $report = '/admin/customers?group='.$id.'&status=active&format=';
        $csv = $this->get($report.'csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('Readers,1,0', $csv);
        $this->assertStringNotContainsString($customer->name, $csv);
        $this->assertStringStartsWith('PK', $this->get($report.'xlsx')->assertOk()->streamedContent());
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.groups.export', 'actor_id' => $admin->id]);
        $this->actingAs($customer)->get($report.'csv')->assertForbidden();
        $this->actingAs($admin, 'web');
        $this->post($path, $create)->assertSessionHasErrors('name');
        $this->post($path, ['name' => 'Other', 'previous_default' => $id] + $create)->assertSessionHas('status');
        $default = DB::table('customer_groups')->where('default_slot', true)->sole();
        $this->assertSame('Other', $default->name);
        $this->get($path.'?sort=reverse')->assertOk()->assertSeeInOrder(['Readers', 'Other']);
        $this->get($path.'?sort=name')->assertOk()->assertSeeInOrder(['Other', 'Readers']);
        $this->get($path.'?sort=newest')->assertViewHas('groups', fn ($groups): bool => $groups->first()->id === $default->id);
        $this->get($path.'?sort=oldest')->assertViewHas('groups', fn ($groups): bool => $groups->first()->id === $id);
        $assign = ['previous' => 0, 'group_id' => $id];
        $this->actingAs($staff)->patch('/admin/customers/'.$admin->id.'/membership', $assign)->assertNotFound();
        $this->patch($membership, $assign)->assertSessionHas('status');
        $this->patch($membership, $assign)->assertConflict();
        $this->get('/admin/customers?group='.$default->id)->assertOk()->assertDontSee($customer->name);
        $edit = ['mode' => 'inactive', 'previous_default' => $default->id, 'revision' => 2] + $create;
        $this->actingAs($admin)->post($path.'/'.$id, $edit)->assertSessionHas('status');
        $this->post($path.'/'.$id, $edit)->assertConflict();
        $this->get('/admin/customers?group='.$id)->assertOk()->assertSee('Readers (assigned)');
        $this->patch($membership, ['previous' => $id])->assertSessionHas('status');
        $this->patch($membership, $assign)->assertNotFound();
        $this->assertDatabaseHas('marketplace_audits', ['actor_id' => $staff->id, 'action' => 'admin.groups.assign']);
    }

    public function test_customer_pages_limit_contact_data_and_reject_non_customer_targets(): void
    {
        $customer = $this->account('customer');
        $path = '/admin/customers/'.$customer->id;
        $staff = $this->account('operations_admin');
        $this->actingAs($this->account('warehouse_fulfilment'))->get($path)->assertForbidden();
        $this->actingAs($this->account('support_agent'))->get($path.'/edit')->assertForbidden();
        $this->get($path)->assertOk()->assertDontSee($customer->email)->assertDontSee('Edit customer')->assertSee('Support tickets');
        $this->actingAs($staff)->get($path)->assertOk()->assertSee('Edit customer')->assertDontSee('Support tickets');
        $this->get($path.'/edit')->assertOk()->assertDontSee($customer->email)->assertSee('Save changes');
        $this->patch($path, ['status' => 'suspended', 'current_password' => 'incorrect'])->assertSessionHasErrors('current_password');
        $this->assertNull($customer->refresh()->suspended_at);
        $this->get('/admin/customers/'.$staff->id.'/edit')->assertNotFound();
        $this->actingAs($this->account('super_admin'))->get($path)->assertOk()->assertSee($customer->email);
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.customers.show.access', 'entities' => json_encode(['customer' => $customer->id])]);
        $customer->roles()->attach(Role::where('name', 'operations_admin')->firstOrFail());
        $this->get($path)->assertNotFound();
        $this->get($path.'/edit')->assertNotFound();
    }

    public function test_customer_status_is_restricted_and_audited(): void
    {
        $customer = $this->account('customer');
        $customer->createToken('test');
        $staff = $this->account('operations_admin');
        $staff->roles()->attach(Role::where('name', 'customer')->firstOrFail());
        $url = '/admin/customers/'.$customer->id;
        $data = ['status' => 'suspended', 'current_password' => 'password'];
        $this->actingAs($this->account('support_agent'))->patch($url, $data)->assertForbidden();
        $this->actingAs($staff)->get('/admin/customers')->assertOk()->assertSee($customer->name)->assertDontSee($customer->email);
        $other = $this->account('customer');
        $filter = '/admin/customers?customer_id='.$customer->id;
        $this->get($filter)->assertOk()->assertSee($customer->name)->assertDontSee($other->name);
        $this->get($filter.'&status=suspended')->assertOk()->assertDontSee($customer->name);
        $this->get('/admin/customers?customer_id='.$staff->id)->assertOk()->assertViewHas('customers', fn ($rows): bool => $rows->isEmpty());
        $this->get('/admin/customers?customer_id=0')->assertSessionHasErrors('customer_id');
        $this->patch('/admin/customers/'.$staff->id, $data)->assertNotFound();
        $this->patch($url, $data)->assertSessionHas('status');
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('marketplace_audits', ['actor_id' => $staff->id, 'transition' => 'suspended']);
        $this->patch($url, $data)->assertConflict();
        $this->patch($url, ['status' => 'active'] + $data)->assertSessionHas('status');
        $this->assertNull($customer->refresh()->suspended_at);
    }

    public function test_reset_before_first_dashboard_request_ends_the_session(): void
    {
        $user = $this->account('warehouse_fulfilment');
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->postJson('/api/v1/auth/reset-password', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'Replacement123!',
            'password_confirmation' => 'Replacement123!',
        ])->assertOk();
        $this->app['auth']->forgetGuards();
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    #[TestWith(['super_admin', 200, 200, 200, 200, 200])]
    #[TestWith(['operations_admin', 200, 403, 200, 403, 403])]
    #[TestWith(['finance_admin', 403, 403, 403, 200, 403])]
    #[TestWith(['support_agent', 200, 403, 403, 403, 403])]
    #[TestWith(['warehouse_fulfilment', 403, 403, 403, 403, 403])]
    #[TestWith(['auditor_analyst', 403, 200, 403, 403, 403])]
    public function test_staff_access_matrix(string $role, int $customers, int $activity, int $moderation, int $finance, int $auditApi): void
    {
        $user = $this->account($role);
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/admin/customers')->assertStatus($customers);
        $this->get('/admin/activity')->assertStatus($activity);
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->withToken($user->createToken('role-test')->plainTextToken);
        $this->getJson('/api/v1/admin/products')->assertStatus($moderation);
        $this->getJson('/api/v1/admin/sellers')->assertStatus($moderation);
        $this->getJson('/api/v1/admin/payouts')->assertStatus($finance);
        $this->getJson('/api/v1/admin/audits')->assertStatus($auditApi);
    }

    public function test_mixed_role_user_cannot_use_seller_permissions_in_admin(): void
    {
        $user = $this->account('auditor_analyst');
        $user->roles()->attach(Role::where('name', 'seller_owner')->firstOrFail());
        $this->actingAs($user)->get('/admin')->assertOk()->assertDontSee('Recent orders');
        $this->get('/admin/orders')->assertForbidden();
        $this->get('/admin/products')->assertForbidden();
        $this->get('/admin/products/1/review')->assertForbidden();
        $this->post('/admin/products/1/review', ['decision' => 'approved'])->assertForbidden();
        $this->post('/admin/sellers/1/review', ['decision' => 'approved'])->assertForbidden();
    }

    public function test_staff_review_uses_existing_transitions_and_records_actor(): void
    {
        $staff = $this->account('operations_admin');
        $seller = SellerAccount::create(['legal_business_name' => 'Review Store', 'slug' => 'review-store', 'status' => 'approved']);
        $category = Category::create(['name' => 'Books', 'slug' => 'books']);
        $product = Product::create(['name' => 'Atlas', 'slug' => 'atlas', 'created_by' => User::factory()->create()->id, 'category_id' => $category->id, 'created_by_seller_account_id' => $seller->id, 'status' => 'pending_review']);
        $this->actingAs($staff)->get('/admin/products?status=pending_review')->assertOk()->assertSee('Atlas');
        $product->variants()->create(['name' => 'Bound', 'barcode' => '00123', 'weight_grams' => 250, 'attribute_values' => ['Cover' => 'Cloth']]);
        $filter = '/admin/products?sort=oldest&barcode=00123&category='.$category->id;
        $this->get($filter)->assertOk()->assertSee('Atlas')->assertSee('metadata-import')->assertDontSee('Cover / Cloth');
        $this->get('/admin/products/'.$product->id.'/review')->assertOk()->assertSee('Approval and History')->assertSee('Variants and Seller Offers')->assertSee('Cover / Cloth')->assertSee('Weight 0.25 kg');
        $this->get($filter.'&sku=absent')->assertOk()->assertDontSee('Atlas');
        $this->get($filter.'&brand=123')->assertOk()->assertDontSee('Atlas');
        $this->getJson('/admin/products?sort=invalid&seller=0')->assertUnprocessable()->assertJsonValidationErrors(['sort', 'seller']);
        $url = '/admin/products/'.$product->id.'/review';
        $this->post($url, ['decision' => 'rejected'])->assertSessionHasErrors('reason');
        $this->post($url, ['decision' => 'approved'])->assertSessionHas('status');
        $this->assertSame('approved', $product->refresh()->status);
        $this->get($url)->assertOk()->assertSee('Save homepage placement')->assertSee('Save product metadata');
        $this->post($url, ['decision' => 'approved'])->assertConflict();
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.product.review', 'actor_id' => $staff->id, 'transition' => 'approved']);
        $this->get('/admin/sellers?search=Review')->assertOk()->assertSee('Review Store');
        $this->post('/admin/sellers/'.$seller->id.'/review', ['decision' => 'suspended', 'reason' => 'Review required'])->assertSessionHas('status');
        $this->assertSame('suspended', $seller->refresh()->status);
        $this->get('/admin/orders?seller='.$seller->id)->assertOk()->assertSee('No matching orders');
    }

    public function test_only_super_admin_can_manage_other_staff_and_stale_changes_fail(): void
    {
        $super = $this->account('super_admin');
        $operator = $this->account('operations_admin');
        $data = ['role' => 'super_admin', 'status' => 'active', 'version' => 0, 'current_password' => 'password'];
        $this->actingAs($operator)->post('/admin/staff/'.$operator->id, $data)->assertForbidden();
        $this->actingAs($super)->get('/admin/staff')->assertOk()->assertSee('Roles and permissions');
        $this->get('/admin/staff/create')->assertOk()->assertSee('Work email');
        $this->get('/admin/staff/'.$super->id.'/edit')->assertForbidden();
        $this->get('/admin/staff/'.$operator->id.'/edit')->assertOk()->assertSee('Confirm access change');
        $this->post('/admin/staff/'.$super->id, ['status' => 'suspended'] + $data)->assertForbidden();
        $this->post('/admin/staff', ['name' => 'New staff', 'email' => 'new@example.test', 'role' => 'support_agent'] + $data)->assertSessionHas('status');
        $new = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertFalse($new->canEnterAdministration());
        $this->assertTrue($new->hasRole('support_agent'));
        $operator->createToken('prior');
        $url = '/admin/staff/'.$operator->id;
        $this->post($url, $data)->assertSessionHas('status');
        $this->assertTrue($operator->hasRole('super_admin'));
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->post($url, $data)->assertConflict();
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.staff.updated', 'actor_id' => $super->id]);
        $this->actingAs($operator->refresh())->get('/admin/staff')->assertForbidden();
    }

    public function test_seller_toolbar_preserves_filtered_order_and_pagination(): void
    {
        $this->actingAs($this->account('operations_admin'));
        foreach (range(1, 12) as $index) {
            SellerAccount::create(['legal_business_name' => 'Sample seller '.$index, 'slug' => 'sample-'.$index, 'status' => 'approved']);
        }

        $url = '/admin/sellers?search=Sample&per_page=10';
        $this->get($url)->assertOk()->assertSee('data-filter-toggle', false)->assertSeeInOrder(['Sample seller 12', 'Sample seller 11']);
        $this->get($url.'&sequence=oldest')->assertOk()->assertDontSee('Sample seller 12')->assertSee('sequence=oldest');
        $this->get($url.'&sequence=oldest&page=2')->assertOk()->assertSeeInOrder(['Sample seller 11', 'Sample seller 12']);
    }

    public function test_catalogue_filters_preserve_order_and_scope_across_pages(): void
    {
        $this->actingAs($this->account('operations_admin'));
        foreach (range(1, 22) as $number) {
            $name = sprintf('books-%02d', $number);
            Category::create(['name' => $name, 'slug' => $name, 'is_active' => $number !== 22]);
        }
        $url = '/admin/catalogue/categories?state=yes&sort=reverse&search=books';
        $this->get($url)->assertOk()->assertSeeInOrder(['books-21', 'books-20'])->assertDontSee('books-22')->assertDontSee('books-01')->assertSee('page=2');
        $this->get($url.'&page=2')->assertOk()->assertSee('books-11')->assertDontSee('books-01');
        $this->get($url.'&page=3')->assertOk()->assertSee('books-01')->assertDontSee('books-21');
        $this->get('/admin/catalogue/categories?state=no')->assertOk()->assertSee('books-22')->assertDontSee('books-21');
        $this->get('/admin/catalogue/brands?sort=newest')->assertOk();
        $this->get('/admin/catalogue/attributes?state=no')->assertOk()->assertSee('Filterable');
        $this->getJson('/admin/catalogue/categories?sort=invalid&state=invalid')->assertUnprocessable()->assertJsonValidationErrors(['sort', 'state']);
    }

    public function test_catalogue_forms_and_filtered_pages(): void
    {
        $url = '/admin/catalogue/categories';
        $this->actingAs($this->account('support_agent'))->get($url.'/create')->assertForbidden();
        $this->get($url.'/1/edit')->assertForbidden();
        $this->actingAs($this->account('operations_admin'));
        $this->get($url)->assertOk()->assertSee('No categories saved yet.');
        foreach (range(1, 12) as $number) {
            $category = Category::create(['name' => 'Sample '.$number, 'slug' => 'sample-'.$number]);
        }
        $this->get($url.'?search=Sample&per_page=10')->assertOk()->assertSee('Add New Category')->assertDontSee('name="slug"', false)->assertSee('page=2')->assertSee('search=Sample');
        $this->get($url.'?per_page=11')->assertViewHas('records', fn ($records): bool => $records->perPage() === 10);
        $this->get($url.'?per_page=25')->assertViewHas('records', fn ($records): bool => $records->count() === 12);
        $this->get($url.'/create')->assertOk()->assertSee('Root category');
        $this->get($url.'/'.$category->id.'/edit')->assertOk()->assertSee('value="sample-12"', false);
        $this->get($url.'?search=absent')->assertSee('No matching categories');
    }

    public function test_taxonomy_permissions_unique_slugs_and_parent_cycles(): void
    {
        $url = '/admin/catalogue/categories';
        $data = ['name' => 'Books', 'slug' => 'books'];
        $this->actingAs($this->account('support_agent'))->post($url, $data)->assertForbidden();
        $this->actingAs($this->account('operations_admin'))->post($url, $data)->assertSessionHas('status');
        $parent = Category::whereSlug('books')->firstOrFail();
        $child = Category::create(['name' => 'Travel', 'slug' => 'travel', 'parent_id' => $parent->id]);
        $featured = Category::create(['name' => 'Stationery', 'slug' => 'stationery', 'is_active' => true, 'sort_order' => 999]);
        $this->post('/admin/categories/'.$child->id.'/feature', ['featured_position' => 1])->assertConflict();
        $path = '/admin/categories/'.$featured->id.'/feature';
        $this->post($path, ['featured_position' => 1, 'featured_until' => now()->addDay()->format('Y-m-d\TH:i')])->assertSessionHas('status');
        $this->get('/')->assertOk()->assertViewHas('categories', fn ($categories): bool => $categories->first()->is($featured));
        $this->travel(2)->days();
        $this->get('/')->assertOk()->assertViewHas('categories', fn ($categories): bool => ! $categories->first()->is($featured));
        $this->travelBack();
        $this->post($url, $data)->assertSessionHasErrors('slug');
        $this->post($url.'/'.$parent->id, $data + ['parent_id' => $child->id])->assertSessionHasErrors('parent_id');
        $this->assertNull($parent->refresh()->parent_id);
        $this->get($url)->assertOk()->assertSee('Parent Books');
        foreach (['brands', 'attributes'] as $section) {
            $path = '/admin/catalogue/'.$section;
            $this->post($path, $data + ['data_type' => 'text'])->assertSessionHas('status');
            $this->get($path)->assertOk()->assertSee('Books');
        }
        $mapping = '/admin/categories/'.$parent->id.'/mapping';
        $values = ['attribute_id' => Attribute::whereSlug('books')->firstOrFail()->id, 'is_required' => 1, 'is_filterable' => 0, 'sort_order' => 1];
        $this->post($mapping, $values)->assertSessionHas('status');
        $this->post($mapping, ['sort_order' => 3] + $values)->assertSessionHas('status');
        $this->assertDatabaseCount('category_attributes', 1);
        $this->get($url.'/'.$parent->id.'/edit')->assertOk()->assertSee('Position 3');
    }

    public function test_private_notes_escape_content_and_exclude_warehouse_staff(): void
    {
        $customer = $this->account('customer');
        $url = '/admin/notes/customer/'.$customer->id;
        $note = ['body' => '<b>Follow up</b>'];
        $this->actingAs($this->account('warehouse_fulfilment'))->post($url, $note)->assertForbidden();
        $this->actingAs($this->account('support_agent'))->post($url, $note)->assertSessionHas('status');
        $this->get('/admin/customers')->assertOk()->assertDontSee($note['body'])->assertDontSee($note['body'], false);
        $this->get('/admin/customers/'.$customer->id)->assertOk()->assertSee($note['body'])->assertDontSee($note['body'], false);
        $this->assertDatabaseCount('admin_notes', 1);
        $this->get('/admin/customers/'.$customer->id.'/history')->assertOk()->assertSee('No order activity.')->assertDontSee($customer->email);
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.customer.history.access', 'entities' => json_encode(['customer' => $customer->id])]);
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.notes']);
        $this->post('/admin/notes/order/9999', $note)->assertNotFound();
    }

    public function test_suspending_and_reactivating_staff_requires_a_new_login(): void
    {
        $admin = $this->account('super_admin');
        $agent = $this->account('support_agent');
        $url = '/admin/staff/'.$agent->id;
        $data = ['role' => 'support_agent', 'current_password' => 'password'];
        $this->actingAs($admin)->post($url, $data + ['status' => 'suspended', 'version' => 0])->assertSessionHas('status');
        $this->assertFalse($agent->refresh()->canEnterAdministration());
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.staff.updated', 'transition' => 'suspended', 'actor_id' => $admin->id]);
        $this->post($url, $data + ['status' => 'active', 'version' => 1])->assertSessionHas('status');
        $this->assertTrue($agent->refresh()->canEnterAdministration());
        $this->actingAs($agent)->get('/admin')->assertForbidden();
        $this->post('/admin/login', ['email' => $agent->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertDontSee('Staff access');
        $this->get('/admin/staff')->assertForbidden();
    }

    public function test_admin_drafts_images_and_review_are_scoped(): void
    {
        Storage::fake('public');
        $url = '/admin/products';
        $fields = ['name' => 'Paper', 'slug' => 'paper', 'category_id' => Category::create(['name' => 'Desk', 'slug' => 'desk'])->id];
        $this->actingAs($this->account('support_agent'))->post($url, $fields + ['photos' => [UploadedFile::fake()->image('bad.png')]])->assertForbidden();
        $this->actingAs($this->account('super_admin'))->get($url.'/create')->assertOk();
        $this->post($url, $fields + ['photos' => [UploadedFile::fake()->createWithContent('bad.jpg', '<?php')]])->assertSessionHasErrors('photos.0');
        $this->post($url, $fields + ['photos' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.jpg')], 'alt' => ['A', 'B'], 'primary' => 'new1'])->assertSessionHasNoErrors()->assertRedirect($url);
        $item = Product::whereSlug('paper')->firstOrFail();
        $this->assertSame('draft', $item->status);
        $this->assertNull($item->created_by_seller_account_id);
        $this->assertSame(['B', 'A'], $item->media->pluck('alt_text')->all());
        $this->get('/storage/'.$item->media[0]->path)->assertNotFound();
        $this->get($url.'/'.$item->id.'/edit')->assertOk()->assertSee('Paper');
        $this->get($url.'?sort=name&per_page=10')->assertOk()->assertSee('Paper');
        $other = Product::create(['name' => 'Other', 'slug' => 'other', 'category_id' => $item->category_id, 'created_by' => auth()->id()]);
        $this->post($url.'/'.$other->id, array_replace($fields, ['slug' => 'other', 'remove' => [$item->media[0]->id]]))->assertForbidden();
        $this->post($url.'/'.$item->id, array_replace($fields, ['name' => 'Edited', 'remove' => [$item->media[0]->id], 'submit_review' => 1]))->assertRedirect($url);
        $this->assertSame('pending_review', $item->refresh()->status);
        $this->assertSame(['A'], $item->media->pluck('alt_text')->all());
    }

    public function test_email_editor_scopes_drafts_and_rejects_unsafe_content(): void
    {
        $url = '/admin/email-templates';
        $this->actingAs($this->account('support_agent'))->get($url)->assertForbidden();
        $this->get('/admin/orders/9000000')->assertNotFound();
        $this->actingAs($this->account('super_admin'))->get($url.'/create')->assertOk()->assertSee('Insert into plain text');
        $data = ['topic' => 'order_confirmation', 'channel' => 'email', 'revision' => 0, 'template_name' => 'Receipt', 'subject' => 'Confirmed :number', 'body' => 'Order :number is :status', 'active' => 1, 'current_password' => 'password'];
        $this->post('/admin/notices', $data + ['html_body' => '<script>alert(1)</script>'])->assertSessionHasErrors('html_body');
        $this->post('/admin/notices', ['body' => ':number :status :private'] + $data)->assertSessionHasErrors('body');
        $this->post('/admin/notices', $data + ['save_draft' => 1])->assertSessionHas('status');
        $this->assertDatabaseMissing('notice_templates', ['topic' => 'order_confirmation']);
        $this->get($url.'?search=Receipt')->assertOk()->assertSee('Draft');
        $this->get($url.'/order_confirmation/edit')->assertOk()->assertSee('Receipt');
        $this->post('/admin/notices', $data)->assertSessionHas('status');
        $this->assertDatabaseHas('notice_templates', ['topic' => 'order_confirmation', 'active' => true]);
    }

    public function test_gallery_detaches_legacy_media_without_serving_or_deleting_the_placeholder(): void
    {
        Storage::fake('public');
        $staff = $this->account('operations_admin');
        $fields = ['category_id' => Category::create(['name' => 'Tea', 'slug' => 'tea'])->id, 'name' => 'Cup', 'slug' => 'cup'];
        $item = Product::create($fields + ['created_by' => $staff->id, 'status' => 'draft']);
        $url = '/admin/products/'.$item->id;
        $svg = $item->media()->create(['disk' => 'public', 'path' => 'demo-qa/demo-qa-cup.svg', 'mime_type' => 'image/svg+xml', 'size_bytes' => 6]);
        Storage::disk('public')->put($svg->path, '<svg/>');
        $input = $fields + ['remove' => [$svg->id], 'primary' => 'old'.$svg->id];
        $this->actingAs($this->account('support_agent'))->post($url, $input)->assertForbidden();
        $this->actingAs($staff)->get($url.'/images/'.$svg->id)->assertNotFound();
        $this->post($url, $input + ['photos' => [UploadedFile::fake()->createWithContent('bad.svg', '<svg/>')]])->assertSessionHasErrors('photos.0');
        $this->get($url.'/edit')->assertSee('Preview unavailable');
        $this->post($url, $input)->assertRedirect('/admin/products')->assertSessionHas('status');
        $this->get($url.'/edit')->assertSee('Saved images (0)');
        Storage::disk('public')->assertExists($svg->path);
    }

    public function test_gallery_preserves_shared_files_and_promotes_the_first_survivor(): void
    {
        Storage::fake('public');
        $this->actingAs($this->account('operations_admin'));
        $fields = ['category_id' => Category::create(['name' => 'Tea', 'slug' => 'tea'])->id, 'name' => 'Cup', 'slug' => 'cup'];
        $this->post('/admin/products', $fields + ['photos' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png'), UploadedFile::fake()->image('c.png')]])->assertRedirect();
        $item = Product::whereSlug('cup')->firstOrFail();
        [$first, $second, $third] = $item->media;
        $url = '/admin/products/'.$item->id;
        $other = $item->replicate(['slug']);
        $other->slug = 'other';
        $other->save();
        $other->media()->create($first->only('disk', 'path', 'mime_type', 'size_bytes'));
        $this->post($url, $fields + ['remove' => [$first->id, $second->id], 'primary' => 'old'.$first->id, 'caption' => [$third->id => 'Blue cup']])->assertRedirect('/admin/products');
        Storage::disk('public')->assertExists($first->path);
        Storage::disk('public')->assertMissing($second->path);
        $this->assertSame(0, $third->refresh()->sort_order);
        $this->get($url.'/edit')->assertSee('Blue cup');
        $this->get($url.'/images/'.$third->id)->assertOk()->assertHeader('Content-Type', 'image/webp');
        Storage::disk('public')->delete($third->path);
        $this->get($url.'/images/'.$third->id)->assertNotFound();
        $this->get($url.'/edit')->assertSee('Preview unavailable');
    }

    public function test_gallery_rolls_back_removal_and_new_files_when_review_fails(): void
    {
        Storage::fake('public');
        $this->actingAs($this->account('operations_admin'));
        $fields = ['category_id' => Category::create(['name' => 'Tea', 'slug' => 'tea'])->id, 'name' => 'Cup', 'slug' => 'cup'];
        $this->post('/admin/products', $fields + ['photos' => [UploadedFile::fake()->image('a.png')]])->assertRedirect();
        $item = Product::whereSlug('cup')->firstOrFail();
        $item->update(['status' => 'approved']);
        $original = $item->media->sole();
        $this->get('/storage/'.$original->path)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->post('/admin/products/'.$item->id, ['name' => 'Changed', 'remove' => [$original->id], 'photos' => [UploadedFile::fake()->image('b.png')], 'submit_review' => 1] + $fields)->assertConflict();
        $this->assertSame('Cup', $item->refresh()->name);
        $this->assertSame([$original->id], $item->media->modelKeys());
        $this->assertSame([$original->path], Storage::disk('public')->allFiles());
    }

    public function test_gallery_rejects_incomplete_batches_and_orders_saved_and_pending_files(): void
    {
        Storage::fake('public');
        $this->actingAs($this->account('operations_admin'));
        $fields = ['category_id' => Category::create(['name' => 'Tea', 'slug' => 'tea'])->id, 'name' => 'Cup', 'slug' => 'cup'];
        $this->post('/admin/products', $fields + ['photos' => [UploadedFile::fake()->image('original.png')]])->assertRedirect('/admin/products');
        $item = Product::whereSlug('cup')->firstOrFail();
        $original = $item->media->first();
        $url = '/admin/products/'.$item->id;
        $this->post($url, ['name' => 'Changed'] + $fields + ['photos' => [UploadedFile::fake()->image('huge.png')->size(5121)]])->assertSessionHasErrors('photos.0');
        $this->post($url, $fields + ['upload_count' => 4, 'photos' => [UploadedFile::fake()->image('a.jpg')]])->assertSessionHasErrors('photos');
        $this->post($url, $fields + ['photos' => array_fill(0, 10, UploadedFile::fake()->image('extra.png'))])->assertSessionHasErrors('photos');
        $this->assertSame('Cup', $item->refresh()->name);
        $this->assertSame([$original->id], $item->media->modelKeys());
        $this->post($url, $fields + ['photos' => [UploadedFile::fake()->image('b.png'), UploadedFile::fake()->image('c.png')], 'pending_order' => [2, 1], 'primary' => 'new1', 'alt' => ['B', 'C']])->assertRedirect('/admin/products');
        $this->assertSame(['C', null, 'B'], $item->refresh()->media->pluck('alt_text')->all());
        $this->post($url, $fields + ['remove' => [$original->id], 'photos' => [UploadedFile::fake()->image('d.png')], 'primary' => 'new0', 'alt' => ['D']])->assertRedirect('/admin/products');
        $this->assertSame(['D', 'C', 'B'], $item->refresh()->media->pluck('alt_text')->all());
    }

    public function test_order_label_overrides_cannot_change_workflows(): void
    {
        $url = '/admin/order-statuses';
        $fields = ['code' => 'confirmed', 'label' => 'Accepted', 'colour' => '#cc3300', 'position' => 1, 'active' => 1];
        $this->actingAs($this->account('support_agent'))->post($url, $fields)->assertForbidden();
        $this->actingAs($this->account('super_admin'))->get($url.'/create')->assertOk();
        $this->post($url, ['code' => 'new_state'] + $fields)->assertSessionHasErrors('code');
        $this->post($url, $fields)->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Accepted');
        $this->get($url.'/confirmed/edit')->assertOk();
        $this->get('/admin/orders?status=confirmed')->assertOk()->assertSee('Accepted');
        $this->post($url.'/confirmed', $fields)->assertSessionHasErrors('code');
        unset($fields['code']);
        $this->post($url.'/confirmed', ['active' => 0] + $fields)->assertRedirect($url);
        $this->get('/admin/orders')->assertOk()->assertSee('Confirmed')->assertDontSee('Accepted');
    }

    public function test_catalogue_images_metadata_and_grouped_choices_are_validated(): void
    {
        Storage::fake('public');
        $this->actingAs($this->account('operations_admin'));
        $category = ['name' => 'Stationery', 'slug' => 'stationery', 'meta_title' => 'Pens & pencils'];
        $this->post('/admin/catalogue/categories', $category + ['image' => UploadedFile::fake()->create('bad.svg', 1, 'image/svg+xml')])->assertSessionHasErrors('image');
        $this->post('/admin/catalogue/categories', $category + ['image' => UploadedFile::fake()->image('wide.png', 4097, 1)])->assertSessionHasErrors('image');
        $this->assertDatabaseMissing('categories', ['slug' => 'stationery']);
        $this->post('/admin/catalogue/categories', $category + ['image' => UploadedFile::fake()->image('pens.png')])->assertSessionHas('status');
        $row = Category::whereSlug('stationery')->firstOrFail();
        Storage::disk('public')->assertExists($row->image_path);
        $this->assertSame(Storage::disk('public')->get($row->image_path), $this->get('/storage/'.$row->image_path)->assertOk()->assertHeader('Content-Type', 'image/png')->streamedContent());
        $this->get(route('storefront.category', $row))->assertOk()->assertSee('Pens & pencils');
        $original = $row->image_path;
        $edit = '/admin/catalogue/categories/'.$row->id;
        $this->post($edit, $category + ['image' => UploadedFile::fake()->image('replacement.jpg')])->assertSessionHas('status');
        $replacement = $row->refresh()->image_path;
        $this->assertNotSame($original, $replacement);
        $this->get('/storage/'.$original)->assertNotFound();
        $this->get('/storage/'.$replacement)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->post($edit, $category + ['remove_image' => 1])->assertSessionHas('status');
        $this->assertNull($row->refresh()->image_path);
        $this->get('/storage/'.$replacement)->assertNotFound();
        $attribute = ['name' => 'Ink', 'slug' => 'ink', 'group_name' => 'Writing', 'data_type' => 'select'];
        $this->post('/admin/catalogue/attributes', $attribute + ['choices' => "Blue\nblue"])->assertSessionHasErrors('choices');
        $this->post('/admin/catalogue/attributes', $attribute + ['choices' => "Blue\nBlack"])->assertSessionHas('status');
        $ink = Attribute::whereSlug('ink')->firstOrFail();
        $this->get('/admin/catalogue/attributes?group=Writing&type=select')->assertOk()->assertSee('[Writing]')->assertSee('Ink');
        $this->get('/admin/catalogue/attributes?group=Drawing')->assertOk()->assertDontSee('[Writing]');
        $this->get('/admin/catalogue/attributes?group=Writing&type=number')->assertOk()->assertDontSee('[Writing]');
        $this->assertSame(['Blue', 'Black'], $ink->allowed_values);
        $row->attributes()->attach($ink);
        $owner = $this->account('seller_owner');
        $seller = SellerAccount::create(['legal_business_name' => 'Shop', 'slug' => 'shop', 'status' => 'approved']);
        $seller->users()->attach($owner->id, ['membership_role' => 'owner', 'status' => 'active']);
        $this->app['auth']->forgetGuards();
        $this->withToken($owner->createToken('seller')->plainTextToken);
        $path = '/api/v1/seller/accounts/'.$seller->id.'/products';
        $product = ['name' => 'Pen', 'slug' => 'pen', 'category_id' => $row->id];
        $this->postJson($path, $product + ['variants' => [['name' => 'Red', 'attribute_values' => ['ink' => 'Red']]]])->assertUnprocessable();
        $this->postJson($path, $product + ['variants' => [['name' => 'Blue', 'attribute_values' => ['ink' => 'Blue']]]])->assertCreated();
    }

    public function test_bulk_review_rolls_back_stale_selections_and_records_each_success(): void
    {
        $this->actingAs($this->account('operations_admin'));
        $values = ['name' => 'Book', 'category_id' => Category::create(['name' => 'Book', 'slug' => 'book'])->id, 'created_by' => User::factory()->create()->id];
        $first = Product::create($values + ['slug' => 'first', 'status' => 'pending_review']);
        $second = Product::create($values + ['slug' => 'second', 'status' => 'pending_review']);
        $stale = Product::create($values + ['slug' => 'third', 'status' => 'approved']);
        $url = '/admin/products/bulk-review';
        $this->post($url, ['products' => [$first->id, $stale->id], 'decision' => 'approved'])->assertConflict();
        $this->assertSame('pending_review', $first->refresh()->status);
        $this->assertDatabaseMissing('marketplace_audits', ['action' => 'admin.product.bulk']);
        $this->post($url, ['products' => [$second->id, $first->id], 'decision' => 'approved'])->assertSessionHas('status');
        $this->assertSame('approved', $second->refresh()->status);
        $this->assertDatabaseCount('marketplace_audits', 2);
        $this->get('/admin/products/'.$first->id.'/review')->assertOk()->assertSee('Save homepage placement');
    }

    public function test_commission_changes_require_finance_access_and_current_revision(): void
    {
        $seller = SellerAccount::create(['legal_business_name' => 'Rule shop', 'slug' => 'rule-shop', 'status' => 'approved']);
        $url = '/admin/balances/'.$seller->id.'/commission';
        $rule = ['current_password' => 'password', 'rate_bps' => 725, 'hold_days' => 4, 'latest_rule' => 0];
        $this->actingAs($this->account('operations_admin'))->post($url, $rule)->assertForbidden();
        $this->actingAs($this->account('finance_admin'))->post($url, ['rate_bps' => 10001] + $rule)->assertSessionHasErrors('rate_bps');
        $this->post($url, $rule)->assertSessionHas('status');
        $this->post($url, $rule)->assertConflict();
        $this->assertDatabaseCount('commission_rules', 1);
        $this->get('/admin/balances/'.$seller->id)->assertOk()->assertSee('725 basis points');
    }

    public function test_finance_reports_exports_and_rule_events_are_restricted(): void
    {
        $this->actingAs($this->account('support_agent'))->get('/admin/finance/ledger?format=csv')->assertForbidden();
        $this->actingAs($this->account('finance_admin'));
        $terms = ['marketplace' => 1, 'priority' => 10, 'rate_bps' => 300, 'hold_days' => 1, 'current_password' => 'password', 'effective_from' => '2026-12-01T00:00', 'effective_until' => '2027-01-01T00:00'];
        $url = '/admin/finance/commissions';
        $this->post($url, ['effective_until' => '2026-01-01T00:00'] + $terms)->assertSessionHasErrors('effective_until');
        $this->post($url, $terms)->assertSessionHas('status');
        $event = ['active' => 0, 'reason' => 'Review', 'current_password' => 'password'];
        $this->post($url.'/1', $event)->assertSessionHas('status');
        $this->post($url.'/1', $event)->assertConflict();
        $this->get($url)->assertOk()->assertSee('Enable rule');
        foreach (['commissions', 'ledger', 'settlements', 'payouts', 'payments', 'discrepancies', 'transactions', 'collections', 'webhooks', 'adjustments'] as $section) {
            $this->get('/admin/finance/'.$section)->assertOk();
            $this->get('/admin/finance/'.$section.'?format=csv')->assertOk()->assertDownload();
        }
        $this->assertDatabaseHas('marketplace_audits', ['action' => 'admin.finance.ledger.export']);
    }

    public function test_login_is_throttled(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/admin/login', [])->assertSessionHasErrors('email');
        }
        $this->post('/admin/login', [])->assertTooManyRequests();
    }
}
