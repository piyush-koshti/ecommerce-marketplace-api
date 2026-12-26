<?php

namespace App\Services;

use App\Jobs\DeliverOrderNotice;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Throwable;

class OrderNotices
{
    public const DEFAULTS = ['email' => false, 'sms' => false, 'whatsapp' => false, 'in_app' => true, 'marketing' => false];

    public const EMAIL_EVENTS = [
        'registration' => 'Welcome, :name.',
        'payment_confirmation' => 'Payment confirmed for :number.',
        'seller_registration' => 'Registration received for :seller.',
    ];

    public const EVENT_FAMILIES = [
        'order_confirmation' => 'order', 'shipment' => 'order', 'delivery' => 'order', 'cancellation' => 'order',
        'return_request' => 'adjustment', 'return_approval' => 'adjustment', 'refund' => 'adjustment',
        'seller_approval' => 'account',
    ];

    /** @param  array<string, string>  $values */
    private function eventTemplate(string $topic, array $values): ?string
    {
        $status = $values[':status'] ?? null;
        $return = ($values[':kind'] ?? null) === 'return';

        return match (true) {
            $topic === 'order' && $status === 'confirmed' => 'order_confirmation',
            $topic === 'order' && in_array($status, ['shipped', 'partially shipped'], true) => 'shipment',
            $topic === 'order' && $status === 'delivered' => 'delivery',
            $topic === 'order' && $status === 'cancelled' => 'cancellation',
            $topic === 'adjustment' && $return && $status === 'requested' => 'return_request',
            $topic === 'adjustment' && $return && $status === 'accepted' => 'return_approval',
            $topic === 'adjustment' && $status === 'refunded' => 'refund',
            $topic === 'account' && $status === 'approved' => 'seller_approval',
            default => null,
        };
    }

    public function preferences(int $user): array
    {
        $row = DB::table('notification_preferences')->where('user_id', $user)->first();

        if ($row?->marketing_suppressed_at) {
            $row->marketing = false;
        }

        return $row ? array_map('boolval', array_intersect_key((array) $row, self::DEFAULTS)) : self::DEFAULTS;
    }

    public function recover(): void
    {
        DB::table('notice_deliveries')->where('status', 'scheduled')->where('channel', CampaignPreview::CHANNEL)
            ->where('available_at', '<=', now())->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    if (DB::table('notice_deliveries')->where('id', $row->id)->where('status', 'scheduled')->where('available_at', '<=', now())->update(['status' => 'queued', 'updated_at' => now()])) {
                        DeliverOrderNotice::dispatch($row->id);
                    }
                }
            });
        $cutoff = now()->subMinutes(15);
        DB::table('notice_deliveries')->where('status', 'sending')->where('updated_at', '<', $cutoff)->where('channel', '!=', 'in_app')->update(['status' => 'review', 'updated_at' => now()]);
        DB::table('notice_deliveries')->where('updated_at', '<', $cutoff)
            ->where(function ($query): void {
                $query->whereIn('status', ['queued', 'retry'])->orWhere(function ($query): void {
                    $query->where('channel', 'in_app')->where('status', 'sending');
                });
            })->chunkById(100, function ($rows) use ($cutoff): void {
                foreach ($rows as $row) {
                    $retry = $row->attempts < 4;
                    $claimed = DB::table('notice_deliveries')->where('id', $row->id)->where('status', $row->status)->where('updated_at', '<', $cutoff)->update(['status' => $retry ? 'queued' : 'failed', 'updated_at' => now()]);
                    if ($retry && $claimed) {
                        DeliverOrderNotice::dispatch($row->id);
                    }
                }
            });
    }

    public function paymentConfirmed(Order $order): void
    {
        if ($order->user_id && $order->payment_status === 'paid') {
            $this->queue($order->user_id, 'paid-'.$order->id, 'payment_confirmation', [':number' => $order->order_number]);
        }
    }

    public function confirmed(Order $order): void
    {
        if ($order->user_id) {
            $this->queue($order->user_id, 'confirmed-'.$order->id, 'order', [':number' => $order->order_number, ':status' => 'confirmed'], true);
        }
        $order->load('sellerOrders.sellerAccount.users');
        foreach ($order->sellerOrders as $group) {
            foreach ($group->sellerAccount->users as $member) {
                if ($member->pivot->status === 'active' && $member->pivot->membership_role === 'owner') {
                    $this->queue($member->id, 'new-'.$group->id, 'seller', [':number' => $group->seller_order_number, ':status' => 'new order']);
                }
            }
            $group->unsetRelation('sellerAccount');
        }
    }

    public function queue(int $user, string $key, string $topic, array $values, bool $mandatory = false, bool $marketing = false, bool $externalOnly = false): void
    {
        $prefs = $this->preferences($user);
        if ($marketing && ! $prefs['marketing']) {
            return;
        }
        $emailOnly = isset(self::EMAIL_EVENTS[$topic]);
        if ($emailOnly && ! $prefs['email']) {
            return;
        }
        $default = self::EMAIL_EVENTS[$topic] ?? config('marketplace.notices.templates.'.$topic);
        $event = $this->eventTemplate($topic, $values);
        $latest = DB::table('notice_templates')->whereIn('topic', array_filter([$topic, $event]))
            ->groupBy('topic', 'channel')->selectRaw('MAX(id)');
        $templates = DB::table('notice_templates')->whereIn('id', $latest)->get()->groupBy('channel');
        foreach ($emailOnly ? ['email'] : ['in_app', 'email', 'sms', 'whatsapp'] as $channel) {
            if ($externalOnly && $channel === 'in_app') {
                continue;
            }
            if (! $prefs[$channel] && ! ($mandatory && ! $marketing && $channel === 'in_app')) {
                continue;
            }
            $versions = $templates->get($channel, collect());
            $specific = $event ? $versions->firstWhere('topic', $event) : null;
            $template = $specific?->active ? $specific : $versions->firstWhere('topic', $topic);
            if ($emailOnly && ! $template?->active) {
                continue;
            }
            $message = strtr($template?->active ? $template->body : $default, $values);
            if (mb_strlen($message) > 500) {
                $template = null;
                $message = strtr($default, $values);
            }
            $unique = ['user_id' => $user, 'channel' => $channel, 'event_key' => $key];
            $created = DB::table('notice_deliveries')->insertOrIgnore($unique + [
                'email_snapshot' => $channel === 'email' && $template?->active ? json_encode(NoticeEmail::render($template, $values), JSON_THROW_ON_ERROR) : null,
                'message' => $message, 'status' => 'queued', 'mandatory' => $mandatory && ! $marketing, 'marketing' => $marketing,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            if (! $created) {
                continue;
            }
            $id = DB::table('notice_deliveries')->where($unique)->value('id');
            DB::afterCommit(function () use ($id): void {
                try {
                    DeliverOrderNotice::dispatch($id);
                } catch (Throwable $error) {
                    DB::table('notice_deliveries')->where('id', $id)->whereIn('status', ['queued', 'retry'])->update(['status' => 'failed']);
                    report($error);
                }
            });
        }
    }
}
