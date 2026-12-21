<?php

namespace App\Services;

use App\Jobs\DeliverOrderNotice;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Throwable;

class OrderNotices
{
    public const DEFAULTS = ['email' => false, 'sms' => false, 'whatsapp' => false, 'in_app' => true, 'marketing' => false];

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
        $default = config('marketplace.notices.templates.'.$topic);
        $templates = DB::table('notice_templates')->whereIn('id', DB::table('notice_templates')->where('topic', $topic)->groupBy('channel')->selectRaw('MAX(id)'))->get()->keyBy('channel');
        foreach (['in_app', 'email', 'sms', 'whatsapp'] as $channel) {
            if ($externalOnly && $channel === 'in_app') {
                continue;
            }
            if (! $prefs[$channel] && ! ($mandatory && ! $marketing && $channel === 'in_app')) {
                continue;
            }
            $template = $templates->get($channel);
            $message = strtr($template?->active ? $template->body : $default, $values);
            if (mb_strlen($message) > 500) {
                $message = strtr($default, $values);
            }
            $unique = ['user_id' => $user, 'channel' => $channel, 'event_key' => $key];
            $created = DB::table('notice_deliveries')->insertOrIgnore($unique + [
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
