<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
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

    public static function inactiveCarts(string $cutoff): Builder
    {
        return Cart::active()
            ->where('updated_at', '<', $cutoff)
            ->whereHas('items')->whereDoesntHave('items', function (Builder $items) use ($cutoff): void {
                $items->whereNull('updated_at')->orWhere('updated_at', '>=', $cutoff);
            })
            ->whereNotExists(function (\Illuminate\Database\Query\Builder $sessions) use ($cutoff): void {
                $sessions->selectRaw('1')->from('checkout_sessions')->whereColumn('checkout_sessions.cart_id', 'carts.id')
                    ->where(function (\Illuminate\Database\Query\Builder $dates) use ($cutoff): void {
                        $dates->whereNull('updated_at')->orWhere('updated_at', '>=', $cutoff)->orWhere('expires_at', '>', now());
                    });
            });
    }

    public function eligibleCart(object $campaign, int $user, ?object $delivery = null): int|false|null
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

        if (! $query->select('users.id')->lockForUpdate()->first()) {
            return false;
        }

        $template = DB::table('notice_templates')->where('id', $campaign->template_id)->firstOrFail();
        if ($template->topic !== 'abandoned_cart') {
            return $template->topic === 'marketing' ? null : false;
        }

        if ($delivery && ! $delivery->reminder_cart_id) {
            return false;
        }
        $cart = self::inactiveCarts(now()->subHours(24)->addSecond()->toDateTimeString())
            ->where('user_id', $user)->when($delivery, fn ($query) => $query->whereKey($delivery->reminder_cart_id))
            ->orderBy('id')->lockForUpdate()->first();
        if (! $cart) {
            return false;
        }

        $history = DB::table('notice_deliveries')->where('channel', self::CHANNEL)
            ->whereNotNull('reminder_cart_id')->whereIn('status', ['scheduled', 'queued', 'retry', 'sending', 'review', 'simulated'])
            ->when($delivery, fn ($query) => $query->where('id', '<>', $delivery->id));
        if ((clone $history)->where('reminder_cart_id', $cart->id)->lockForUpdate()->first(['id'])
            || $history->where('user_id', $user)->where(function ($query): void {
                $query->whereNull('reminded_at')->orWhere('reminded_at', '>', now()->subDays(7))->orWhere('status', 'review');
            })->lockForUpdate()->first(['id'])) {
            return false;
        }

        return $cart->id;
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
            $approval = json_decode($delivery->email_snapshot ?? '{}', true, flags: JSON_THROW_ON_ERROR);
            $actor = isset($approval['approved_by']) ? User::find($approval['approved_by']) : null;
            $authorized = ($actor?->canEnterAdministration() && $actor->hasRole('super_admin')
                && $actor->hasAdminPermission('roles.manage') && $actor->hasAdminPermission('customers.view') && $actor->hasAdminPermission('reports.view'));
            if ($authorized && $campaign && ! $campaign->archived_at && ($approval['revision'] ?? null) === $campaign->template_id && $this->eligibleCart($campaign, $delivery->user_id, $delivery) !== false) {
                $campaign->delivery_id = $delivery->id;
                $campaign->delivery_key = 'marketplace-campaign-'.$delivery->id;
                try {
                    $this->capture($campaign);
                    $status = 'simulated';
                } catch (TransportExceptionInterface) {
                    $status = 'review';
                }
            }
            $record->update(['status' => $status, 'reminded_at' => $delivery->reminder_cart_id && in_array($status, ['simulated', 'review'], true) ? now() : null, 'updated_at' => now()]);
        });
    }

    public function capture(object $row): void
    {
        if (! isset($row->delivery_id)) {
            $this->captureVersion($row->template_id);

            return;
        }
        $key = ['delivery_id' => $row->delivery_id, 'template_id' => $row->template_id, 'delivery_key' => $row->delivery_key];
        if (! DB::table('campaign_simulation_receipts')->where($key)->exists()) {
            $this->captureVersion($row->template_id, $row->delivery_key);
            DB::table('campaign_simulation_receipts')->insert($key + ['captured_at' => now()]);
        }
    }

    public function reconcile(int $id): void
    {
        $delivery = DB::table('notice_deliveries')->where('channel', self::CHANNEL)->where('status', 'review')
            ->where('id', $id)->lockForUpdate()->firstOrFail();
        $snapshot = json_decode($delivery->email_snapshot, true, flags: JSON_THROW_ON_ERROR);
        $proof = DB::table('campaign_simulation_receipts')->where('delivery_id', $id)
            ->where('delivery_key', 'marketplace-campaign-'.$id)->where('template_id', $snapshot['revision'])
            ->lockForUpdate()->first();
        if (! $proof) {
            throw ValidationException::withMessages(['delivery' => 'No matching capture receipt. Delivery remains in review.']);
        }
        DB::table('notice_deliveries')->where('id', $id)->update([
            'status' => 'simulated', 'reminded_at' => $delivery->reminder_cart_id ? $proof->captured_at : null, 'updated_at' => now(),
        ]);
    }

    public function captureVersion(int $id, ?string $key = null): void
    {
        $version = DB::table('notice_templates')->where('id', $id)->where('channel', 'email')->firstOrFail();
        $content = NoticeEmail::render($version, self::SAMPLES);
        $email = (new Email)->from('sender@example.test')->to('preview@example.test')->subject($content['subject'])->text(strtr($version->body, self::SAMPLES));
        if ($content['html']) {
            $email->html($content['html']);
        }
        if ($key !== null) {
            $email->getHeaders()->addTextHeader('Idempotency-Key', $key);
        }
        $transport = new ArrayTransport;
        $transport->send($email);
        abort_unless($transport->messages()->count() === 1, 500);
    }
}
