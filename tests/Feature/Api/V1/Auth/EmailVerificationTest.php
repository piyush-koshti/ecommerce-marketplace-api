<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Models\User;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\RefreshDatabase;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_links_are_transient_and_welcome_is_queued_once_after_verification(): void
    {
        $admin = User::factory()->create();
        $data = ['name' => 'Sample', 'email' => 'fixture@example.test', 'mobile' => '9876543210', 'password' => 'StrongPassword@123', 'password_confirmation' => 'StrongPassword@123'];
        $this->postJson('/api/v1/auth/register', $data)->assertCreated();
        $user = User::where('email', $data['email'])->firstOrFail();
        DB::table('notification_preferences')->insert(['user_id' => $user->id, 'email' => true, 'updated_at' => now()]);
        foreach (['reset' => ':link', 'verification' => ':link', 'registration' => ':name'] as $topic => $variable) {
            DB::table('notice_templates')->insert(['topic' => $topic, 'channel' => 'email', 'body' => 'Account '.$variable, 'html_body' => '<p>Account '.$variable.'</p>', 'subject' => 'Account '.$topic, 'active' => true, 'actor_id' => $admin->id, 'created_at' => now()]);
        }
        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk();
        $messages = Mail::mailer()->getSymfonyTransport()->messages();
        $reset = $messages->first()->getOriginalMessage();
        $this->assertSame('Account reset', $reset->getSubject());
        $this->assertSame($user->email, $reset->getTo()[0]->getAddress());
        $link = explode("\n", $reset->getTextBody())[0];
        parse_str(parse_url(substr($link, 8), PHP_URL_QUERY), $fields);
        $this->assertTrue(Password::tokenExists($user, $fields['token']));
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/auth/email/verification-notification')->assertOk();
        $verify = $messages->last()->getOriginalMessage();
        $this->assertSame('Account verification', $verify->getSubject());
        $url = substr(explode("\n", $verify->getTextBody())[0], 8);
        $this->assertStringContainsString(e($url), $verify->getHtmlBody());
        $this->assertDatabaseCount('notice_deliveries', 0);
        $this->getJson($url)->assertOk();
        $this->getJson($url)->assertOk();
        $this->assertDatabaseCount('notice_deliveries', 1);
        $this->assertDatabaseHas('notice_deliveries', ['user_id' => $user->id, 'message' => 'Account Sample', 'channel' => 'email']);
    }

    public function test_authenticated_user_can_request_verification_email(): void
    {
        $messages = Mail::mailer()->getSymfonyTransport()->messages();

        $user = User::factory()->unverified()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/auth/email/verification-notification')
            ->assertOk()
            ->assertJsonPath('data.message', 'Verification email sent successfully.');
        $this->assertCount(1, $messages);
        $this->assertSame($user->email, $messages->first()->getOriginalMessage()->getTo()[0]->getAddress());
    }

    #[TestWith([true, false])]
    #[TestWith([false, false])]
    #[TestWith([true, true])]
    #[TestWith([false, true])]
    public function test_security_email_failures_are_private_and_never_trigger_a_second_send(bool $override, bool $throws): void
    {
        $user = User::factory()->unverified()->create();
        if ($override) {
            foreach (['reset', 'verification'] as $topic) {
                DB::table('notice_templates')->insert(['topic' => $topic, 'channel' => 'email', 'active' => true, 'body' => 'Account :link', 'created_at' => now(), 'actor_id' => $user->id]);
            }
        }
        $attempts = 0;
        Event::listen(MessageSending::class, function () use (&$attempts, $throws): bool {
            $attempts++;
            if ($throws) {
                throw new TransportException('private-fixture');
            }

            return false;
        });
        Log::spy();
        Event::fake([PasswordResetLinkSent::class]);
        foreach (['forgot-password', 'otp/send'] as $endpoint) {
            $url = '/api/v1/auth/'.$endpoint;
            $unknown = $this->postJson($url, ['email' => 'absent@example.test'])->assertOk()->json('data');
            $this->postJson($url, ['email' => $user->email])->assertOk()->assertJsonPath('data', $unknown)->assertDontSee('private-fixture');
        }
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/auth/email/verification-notification')
            ->assertStatus(503)->assertJsonPath('error.code', 'EMAIL_UNAVAILABLE')->assertDontSee('private-fixture')->assertDontSee($user->email);
        $this->assertSame(3, $attempts);
        $this->assertCount(0, Mail::mailer()->getSymfonyTransport()->messages());
        $this->assertDatabaseCount('notice_deliveries', 0);
        Event::assertNotDispatched(PasswordResetLinkSent::class);
        foreach (['OTP email submission failed.', 'Password reset request could not be completed.', 'Verification email submission failed.'] as $message) {
            Log::shouldHaveReceived('warning')->with($message)->once();
        }
    }

    public function test_valid_signed_link_verifies_email(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute(
            'api.v1.auth.email.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('data.email_verified', true);

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_expired_signed_link_is_rejected_without_verifying_email(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute(
            'api.v1.auth.email.verify',
            now()->subMinutes(5),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        $this->getJson($url)->assertForbidden();

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_email_verification_requires_authentication_to_send_link(): void
    {
        $this->postJson('/api/v1/auth/email/verification-notification')
            ->assertUnauthorized();
    }
}
