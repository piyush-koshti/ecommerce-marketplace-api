<?php

namespace Tests\Feature\Api\V1;

use App\Jobs\DeliverOrderNotice;
use App\Models\User;
use App\Services\OrderNotices;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\RefreshDatabase;
use Tests\TestCase;

class OrderNoticesTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_revision_survives_retry_and_unsafe_headers_fall_back(): void
    {
        Queue::fake();
        config(['mail.default' => 'capture', 'mail.mailers.capture' => ['transport' => 'array']]);
        $user = User::factory()->create();
        DB::table('notification_preferences')->insert(['user_id' => $user->id, 'email' => true, 'updated_at' => now()]);
        $fields = ['topic' => 'order_confirmation', 'channel' => 'email', 'active' => true, 'actor_id' => $user->id, 'created_at' => now(), 'body' => ':number :status'];
        $revision = DB::table('notice_templates')->insertGetId($fields + ['template_name' => 'Receipt', 'subject' => 'Receipt :number', 'html_body' => '<p>:number :status</p>']);
        $service = app(OrderNotices::class);
        $service->queue($user->id, 'first', 'order', [':number' => '<A&>', ':status' => 'confirmed']);
        $rows = DB::table('notice_deliveries')->where('channel', 'email');
        $row = (clone $rows)->first();
        $snapshot = json_decode($row->email_snapshot, true);
        $this->assertSame($revision, $snapshot['revision']);
        $this->assertSame('Receipt', $snapshot['name']);
        $fail = true;
        Event::listen(MessageSending::class, function () use (&$fail): bool {
            return ! $fail;
        });
        try {
            (new DeliverOrderNotice($row->id))->handle($service);
            $this->fail('Rejected message must be retried.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Order notification dispatch failed.', $exception->getMessage());
        }
        $this->assertDatabaseHas('notice_deliveries', ['id' => $row->id, 'status' => 'retry']);
        DB::table('notice_templates')->insert($fields + ['subject' => 'Changed :number']);
        $fail = false;
        (new DeliverOrderNotice($row->id))->handle($service);
        (new DeliverOrderNotice($row->id))->handle($service);
        $messages = Mail::mailer()->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $email = $messages->first()->getOriginalMessage();
        $this->assertSame('Receipt <A&>', $email->getSubject());
        $this->assertSame('<p>&lt;A&amp;&gt; confirmed</p>', $email->getHtmlBody());
        $this->assertSame('<A&> confirmed', $email->getTextBody());
        $this->assertSame($user->email, $email->getTo()[0]->getAddress());
        $service->queue($user->id, 'second', 'order', [':number' => "A\r\nBcc: x", ':status' => 'confirmed']);
        (new DeliverOrderNotice($rows->where('event_key', 'second')->value('id')))->handle($service);
        $email = $messages->last()->getOriginalMessage();
        $this->assertSame('Order update', $email->getSubject());
        $this->assertNull($email->getHtmlBody());
        $this->assertSame([], $email->getBcc());
    }

    public function test_uncertain_email_is_quarantined_after_acceptance_and_never_replayed(): void
    {
        Queue::fake();
        config(['mail.default' => 'capture', 'mail.mailers.capture' => ['transport' => 'array']]);
        $user = User::factory()->create();
        DB::table('notification_preferences')->insert(['user_id' => $user->id, 'email' => true, 'in_app' => false, 'updated_at' => now()]);
        $notices = app(OrderNotices::class);
        $values = [':number' => 'QA', ':status' => 'confirmed'];
        $notices->queue($user->id, 'receipt', 'order', $values);
        $id = DB::table('notice_deliveries')->sole()->id;
        Log::spy();
        Event::listen(MessageSent::class, function (): void {
            throw new \RuntimeException('private-fixture');
        });
        $job = new DeliverOrderNotice($id);
        $job->handle($notices);
        $job->failed(null);
        $this->travel(16)->minutes();
        $notices->recover();
        $notices->queue($user->id, 'receipt', 'order', $values);
        $job->handle($notices);
        Queue::assertPushed(DeliverOrderNotice::class, 1);
        $this->assertCount(1, Mail::mailer()->getSymfonyTransport()->messages());
        $this->assertDatabaseHas('notice_deliveries', ['id' => $id, 'status' => 'review', 'attempts' => 1]);
        Log::shouldHaveReceived('warning')->once()->with('Transactional email requires review.', ['delivery_id' => $id, 'attempt' => 1]);
    }

    public function test_email_transport_exception_and_interrupted_submission_require_review(): void
    {
        Queue::fake();
        config(['mail.default' => 'capture', 'mail.mailers.capture' => ['transport' => 'array']]);
        $user = User::factory()->create();
        DB::table('notification_preferences')->insert(['user_id' => $user->id, 'email' => true, 'in_app' => false, 'updated_at' => now()]);
        $notices = app(OrderNotices::class);
        Mail::shouldReceive('raw')->once()->andThrow(new TransportException('private-fixture'));
        foreach (['transport', 'interrupted'] as $key) {
            $notices->queue($user->id, $key, 'seller', [':number' => 'QA', ':status' => 'new order']);
            $record = DB::table('notice_deliveries')->where('event_key', $key);
            $job = new DeliverOrderNotice($record->sole()->id);
            if ($key === 'interrupted') {
                $record->update(['status' => 'sending', 'attempts' => 1]);
                $job->failed(null);
            } else {
                $job->handle($notices);
            }
            $job->handle($notices);
            $this->assertDatabaseHas('notice_deliveries', ['id' => $job->deliveryId, 'event_key' => $key, 'status' => 'review', 'attempts' => 1]);
        }
    }

    public function test_preferences_are_private_and_mandatory_notices_are_idempotent(): void
    {
        Http::preventStrayRequests();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $path = '/api/v1/notifications';
        $this->putJson($path.'/preferences', [])->assertUnauthorized();
        Sanctum::actingAs($owner);
        $this->putJson($path.'/preferences', ['sms' => 'bad'])->assertUnprocessable();
        $prefs = array_fill_keys(array_keys(OrderNotices::DEFAULTS), false);
        $this->putJson($path.'/preferences', $prefs + ['user_id' => $other->id])->assertOk();
        DB::table('notification_preferences')->where('user_id', $owner->id)->update(['marketing_suppressed_at' => now()]);
        $this->putJson($path.'/preferences', ['marketing' => true] + $prefs)->assertUnprocessable()->assertJsonValidationErrors('marketing', 'error.fields');
        $this->putJson($path.'/preferences', $prefs)->assertOk();
        $notices = app(OrderNotices::class);
        $notices->queue($owner->id, 'promo', 'order', [], false, true);
        foreach ([1, 2] as $attempt) {
            $notices->queue($owner->id, 'confirmed-1', 'order', [':number' => 'QA1', ':status' => 'confirmed'], true);
        }
        $this->assertDatabaseCount('notice_deliveries', 1);
        $id = $this->getJson($path)->assertOk()->assertJsonPath('data.unread_count', 1)->assertJsonPath('data.preferences.in_app', false)->json('data.items.data.0.id');
        Sanctum::actingAs($other);
        $this->getJson($path)->assertJsonPath('data.preferences.in_app', true)->assertJsonPath('data.unread_count', 0);
        $this->patchJson($path.'/'.$id.'/read')->assertNotFound();
        Sanctum::actingAs($owner);
        $this->patchJson($path.'/'.$id.'/read')->assertOk();
        $this->getJson($path)->assertJsonPath('data.unread_count', 0);
        Http::assertNothingSent();
    }

    public function test_unsubscribe_preserves_other_channels_and_cannot_target_another_user(): void
    {
        $path = '/api/v1/notifications/unsubscribe';
        $this->patchJson($path)->assertUnauthorized();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        foreach ([$owner, $other] as $account) {
            DB::table('notification_preferences')->insert(['user_id' => $account->id, 'marketing' => true, 'email' => true, 'updated_at' => now()]);
        }
        Sanctum::actingAs($owner);
        foreach ([1, 2] as $attempt) {
            $this->patchJson($path, ['user_id' => $other->id])->assertOk()->assertJsonPath('data.marketing', false);
        }
        $this->assertDatabaseHas('notification_preferences', ['user_id' => $owner->id, 'email' => true, 'marketing' => false]);
        $this->assertDatabaseHas('notification_preferences', ['user_id' => $other->id, 'marketing' => true]);
        $events = DB::table('marketplace_audits')->where('actor_id', $owner->id)->where('action', 'like', 'marketing.consent.%');
        $this->assertSame('marketing.consent.withdrawn', $events->sole()->action);
        $flags = array_fill_keys(array_keys(OrderNotices::DEFAULTS), true);
        $this->putJson('/api/v1/notifications/preferences', $flags)->assertOk();
        $this->putJson('/api/v1/notifications/preferences', $flags)->assertOk();
        $this->assertSame(['marketing.consent.withdrawn', 'marketing.consent.granted'], $events->orderBy('id')->pluck('action')->all());
    }

    public function test_opt_in_does_not_enable_external_marketing_delivery(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        DB::table('notification_preferences')->insert(['user_id' => $user->id, 'marketing' => true, 'email' => true, 'updated_at' => now()]);
        $id = DB::table('notice_deliveries')->insertGetId(['user_id' => $user->id, 'event_key' => 'marketing-fixture', 'channel' => 'email', 'message' => 'Test', 'status' => 'queued', 'marketing' => true, 'mandatory' => false, 'created_at' => now(), 'updated_at' => now()]);
        (new DeliverOrderNotice($id))->handle(app(OrderNotices::class));
        $this->assertDatabaseHas('notice_deliveries', ['id' => $id, 'status' => 'suppressed']);
        Mail::assertNothingSent();
    }

    public function test_marketing_suppression_stops_already_queued_delivery_without_affecting_mandatory_notices(): void
    {
        Queue::fake();
        Http::preventStrayRequests();
        $owner = User::factory()->create();
        $service = app(OrderNotices::class);
        $prefs = DB::table('notification_preferences');
        $prefs->insert(['user_id' => $owner->id, 'marketing' => true, 'in_app' => true, 'updated_at' => now()]);
        $service->queue($owner->id, 'before', 'order', [], false, true);
        $id = DB::table('notice_deliveries')->sole()->id;
        $prefs->where('user_id', $owner->id)->update(['marketing_suppressed_at' => now()]);
        (new DeliverOrderNotice($id))->handle($service);
        $this->assertDatabaseHas('notice_deliveries', ['id' => $id, 'status' => 'suppressed']);
        $service->queue($owner->id, 'after', 'order', [], false, true);
        $this->assertDatabaseCount('notice_deliveries', 1);
        $service->queue($owner->id, 'mandatory', 'order', [], true);
        $this->assertDatabaseHas('notice_deliveries', ['event_key' => 'mandatory', 'mandatory' => true]);
        Http::assertNothingSent();
    }

    public function test_recovery_requeues_stale_inbox_delivery_but_never_replays_uncertain_provider_submission(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $service = app(OrderNotices::class);
        $service->queue($user->id, 'stale', 'order', []);
        $row = DB::table('notice_deliveries')->first();
        DB::table('notice_deliveries')->where('id', $row->id)->update(['status' => 'sending']);
        DB::table('notice_deliveries')->insert(['channel' => 'sms', 'status' => 'sending'] + collect($row)->except('id')->all());
        $this->travel(16)->minutes();
        $service->recover();
        $service->recover();
        Queue::assertPushed(DeliverOrderNotice::class, 2);
        $this->assertDatabaseHas('notice_deliveries', ['channel' => 'sms', 'status' => 'review']);
        $this->assertDatabaseHas('notice_deliveries', ['channel' => 'in_app', 'status' => 'queued']);
    }

    public function test_channels_retry_with_the_same_key_and_respect_consent_at_send_time(): void
    {
        Queue::fake();
        Http::preventStrayRequests();
        Http::fake(['https://notices.example.test/*' => Http::sequence()->pushStatus(503)->pushStatus(202)]);
        $user = User::factory()->create(['mobile' => '9999999999']);
        Sanctum::actingAs($user);
        $path = '/api/v1/notifications/preferences';
        $prefs = array_fill_keys(array_keys(OrderNotices::DEFAULTS), true);
        $this->putJson($path, $prefs)->assertOk();
        config(['marketplace.notices.sms' => ['url' => 'https://notices.example.test/sms', 'token' => 'fixture']]);
        $notices = app(OrderNotices::class);
        $notices->queue($user->id, 'qa', 'order', [':number' => 'QA', ':status' => 'shipped']);
        Queue::assertPushed(DeliverOrderNotice::class, 4);
        $ids = DB::table('notice_deliveries')->pluck('id', 'channel');
        $sms = new DeliverOrderNotice($ids['sms']);
        try {
            $sms->handle($notices);
            $this->fail('Expected a retry');
        } catch (\RuntimeException $exception) {
            $this->assertDatabaseHas('notice_deliveries', ['channel' => 'sms', 'status' => 'retry']);
        }
        $sms->handle($notices);
        $sms->handle($notices);
        Http::assertSentCount(2);
        $this->assertSame(Http::recorded()[0][0]->header('Idempotency-Key'), Http::recorded()[1][0]->header('Idempotency-Key'));
        $this->assertDatabaseHas('notice_deliveries', ['channel' => 'sms', 'status' => 'accepted', 'attempts' => 2]);
        $this->putJson($path, ['whatsapp' => false] + $prefs)->assertOk();
        (new DeliverOrderNotice($ids['whatsapp']))->handle($notices);
        (new DeliverOrderNotice($ids['email']))->handle($notices);
        $this->assertDatabaseHas('notice_deliveries', ['channel' => 'whatsapp', 'status' => 'suppressed']);
        $this->assertDatabaseHas('notice_deliveries', ['channel' => 'email', 'status' => 'unavailable']);
    }
}
