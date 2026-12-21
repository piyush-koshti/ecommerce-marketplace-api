<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Mime\Email;

class CampaignPreview
{
    public const CHANNEL = 'campaign_test';

    public const SAMPLES = [':link' => 'https://example.test/preview', ':name' => 'Sample customer', ':sku' => 'Sample SKU', ':number' => 'Example order', ':status' => 'Example status', ':kind' => 'Example request', ':seller' => 'Example seller'];

    public static function audience(Builder $customers): Builder
    {
        return $customers->join('notification_preferences as prefs', 'prefs.user_id', '=', 'users.id')
            ->leftJoin('customer_memberships as m', 'm.user_id', '=', 'users.id')
            ->whereNull('users.suspended_at')->whereNotNull('users.email_verified_at')->whereNotNull('users.email')->where('users.email', '!=', '')
            ->whereNull('prefs.marketing_suppressed_at')->where('prefs.email', true)->where('prefs.marketing', true);
    }

    public function eligible(object $campaign, int $user): bool
    {
        $account = User::customerAccounts()->whereKey($user);
        $query = self::audience($account);
        if ($campaign->group_id) {
            $group = DB::table('customer_groups')->where('active', true)->where('id', $campaign->group_id)->lockForUpdate()->first();
            if (! $group) {
                return false;
            }
            $query->whereRaw('COALESCE(m.group_id, ?) = ?', [$group->default_slot ? $group->id : 0, $group->id]);
        }

        return (bool) $query->select('users.id')->lockForUpdate()->first();
    }

    public function process(object $delivery): void
    {
        DB::transaction(function () use ($delivery): void {
            $record = DB::table('notice_deliveries')->where('id', $delivery->id)->where('status', 'sending')->where('attempts', $delivery->attempts);
            if (! (clone $record)->lockForUpdate()->first()) {
                return;
            }
            $campaign = DB::table('marketing_campaigns')->where('id', (int) $delivery->event_key)->lockForUpdate()->first();
            $status = 'suppressed';
            if ($campaign && ! $campaign->archived_at && $this->eligible($campaign, $delivery->user_id)) {
                $this->capture($campaign);
                $status = 'simulated';
            }
            $record->update(['status' => $status, 'updated_at' => now()]);
        });
    }

    public function capture(object $row): void
    {
        $version = DB::table('notice_templates')->where('id', $row->template_id)->firstOrFail();
        $email = (new Email)->from('sender@example.test')->to('preview@example.test')->subject(strtr($version->subject, self::SAMPLES))->text(strtr($version->body, self::SAMPLES));
        if ($version->html_body) {
            $email->html(strtr($version->html_body, array_map('e', self::SAMPLES)));
        }
        $transport = new ArrayTransport;
        $transport->send($email);
        abort_unless($transport->messages()->count() === 1, 500);
    }
}
