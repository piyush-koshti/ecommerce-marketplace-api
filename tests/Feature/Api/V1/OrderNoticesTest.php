<?php

namespace Tests\Feature\Api\V1;

use App\Jobs\DeliverOrderNotice;
use App\Models\User;
use App\Services\OrderNotices;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshDatabase;
use Tests\TestCase;

class OrderNoticesTest extends TestCase
{
    use RefreshDatabase;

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
