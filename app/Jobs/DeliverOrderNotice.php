<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\CampaignPreview;
use App\Services\GiftVouchers;
use App\Services\OrderEmail;
use App\Services\OrderNotices;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DeliverOrderNotice implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public array $backoff = [30, 120, 600];

    public function __construct(public int $deliveryId) {}

    public function handle(OrderNotices $notices): void
    {
        $record = DB::table('notice_deliveries')->where('id', $this->deliveryId);
        if (! (clone $record)->whereIn('status', ['queued', 'retry'])->update(['status' => 'sending', 'attempts' => DB::raw('attempts + 1'), 'updated_at' => now()])) {
            return;
        }
        $row = $record->first();
        $uncertainEmail = false;
        try {
            if ($row->channel === GiftVouchers::PREVIEW) {
                app(GiftVouchers::class)->preview($row);

                return;
            }
            if ($row->channel === CampaignPreview::CHANNEL) {
                app(CampaignPreview::class)->process($row);

                return;
            }
            $user = User::findOrFail($row->user_id);
            $prefs = $notices->preferences($user->id);
            $channel = $row->channel;
            if (($row->marketing && ($channel !== 'in_app' || ! $prefs['marketing'])) || (! $prefs[$channel] && ! ($row->mandatory && $channel === 'in_app'))) {
                $record->update(['status' => 'suppressed', 'updated_at' => now()]);

                return;
            }
            if ($channel === 'in_app') {
                DB::transaction(function () use ($record, $row, $user): void {
                    $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'marketplace.order', 'data' => ['event' => $row->event_key, 'message' => $row->message]]);
                    $record->update(['status' => 'stored', 'updated_at' => now()]);
                });

                return;
            }
            if ($channel === 'email') {
                if (! $user->hasVerifiedEmail() || in_array(config('mail.default'), ['array', 'log'], true)) {
                    $record->update(['status' => 'unavailable', 'updated_at' => now()]);

                    return;
                }
                $snapshot = json_decode($row->email_snapshot ?? '{}', true, flags: JSON_THROW_ON_ERROR);
                $email = app(OrderEmail::class);
                $facts = isset($snapshot['transaction']) ? $email->compose($user, $snapshot['transaction']) : [];
                $body = $row->message.($facts ? "\n\n".$facts['text'] : '');
                $uncertainEmail = true;
                if (! Mail::raw($body, function (Message $message) use ($user, $snapshot, $email, $facts, $row): void {
                    $email->populate($message, $user, $snapshot, $row->message, $facts);
                })) {
                    $uncertainEmail = false;
                    throw new RuntimeException('Mail transport did not accept the notice.');
                }
            } else {
                $url = config("marketplace.notices.$channel.url");
                $token = config("marketplace.notices.$channel.token");
                if (! $user->mobile || ! $token || ! is_string($url) || ! str_starts_with($url, 'https://')) {
                    $record->update(['status' => 'unavailable', 'updated_at' => now()]);

                    return;
                }
                $result = Http::withToken($token)->acceptJson()->withoutRedirecting()->timeout(8)
                    ->withHeaders(['Idempotency-Key' => 'marketplace-notice-'.$row->id])
                    ->post($url, ['channel' => $channel, 'to' => $user->mobile, 'message' => $row->message]);
                if (! $result->successful()) {
                    throw new RuntimeException('Messaging provider rejected the notice.');
                }
            }
            $record->where('status', 'sending')->where('attempts', $row->attempts)->update(['status' => 'accepted', 'updated_at' => now()]);
        } catch (Throwable $exception) {
            $claim = DB::table('notice_deliveries')->where('id', $this->deliveryId)->where('status', 'sending')->where('attempts', $row->attempts);
            if ($uncertainEmail) {
                if ($claim->update(['status' => 'review', 'updated_at' => now()])) {
                    Log::warning('Transactional email requires review.', ['delivery_id' => $this->deliveryId, 'attempt' => $row->attempts]);
                }

                return;
            }
            $claim->update(['status' => $row->attempts >= $this->tries ? 'failed' : 'retry', 'updated_at' => now()]);
            throw new RuntimeException('Order notification dispatch failed.');
        }
    }

    public function failed(?Throwable $error): void
    {
        DB::table('notice_deliveries')->where('id', $this->deliveryId)->whereIn('status', ['retry', 'sending'])->update([
            'status' => DB::raw("CASE WHEN channel = 'email' AND status = 'sending' THEN 'review' ELSE 'failed' END"),
            'updated_at' => now(),
        ]);
    }
}
