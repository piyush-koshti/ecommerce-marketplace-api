<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GiftVouchers
{
    public const PREVIEW = 'voucher_test';

    public function eligibleForPreview(int $id, int $revision): bool
    {
        $today = today()->toDateString();

        return DB::table('gift_vouchers')->where('id', $id)->where('revision', $revision)
            ->where('synthetic', true)->where('enabled', true)->where('issue_on', '<=', $today)
            ->where(fn ($query) => $query->whereNull('expires_on')->orWhere('expires_on', '>=', $today))
            ->lockForUpdate()->first(['id']) !== null
            && ! DB::table('gift_voucher_redemptions')->where('voucher_id', $id)->exists();
    }

    public function preview(object $delivery): void
    {
        DB::transaction(function () use ($delivery): void {
            $snapshot = json_decode($delivery->email_snapshot, true, flags: JSON_THROW_ON_ERROR);
            $eligible = $this->eligibleForPreview((int) $delivery->event_key, $snapshot['voucher_revision']);
            $record = DB::table('notice_deliveries')->where('id', $delivery->id)->where('attempts', $delivery->attempts)->where('status', 'sending');
            if (! (clone $record)->lockForUpdate()->first()) {
                return;
            }
            $actor = User::find($delivery->user_id);
            $status = 'suppressed';
            if ($eligible && $actor?->canEnterAdministration() && $actor->hasRole('super_admin') && $actor->hasAdminPermission('finance.reconcile') && $actor->hasAdminPermission('finance.view') && $actor->hasAdminPermission('roles.manage')) {
                DB::table('notice_templates')->where('topic', 'gift_voucher')->where('channel', 'email')->where('id', $snapshot['revision'])->firstOrFail();
                app(CampaignPreview::class)->captureVersion($snapshot['revision']);
                $status = 'simulated';
            }
            $record->update(['status' => $status, 'updated_at' => now()]);
        });
    }

    public function simulate(int $id, int $amount, string $key): int
    {
        abort_unless(app()->runningUnitTests() && DB::connection()->getDriverName() === 'sqlite' && DB::connection()->getDatabaseName() === ':memory:', 403);
        abort_unless($amount > 0 && Str::isUuid($key), 422);

        return DB::transaction(function () use ($id, $amount, $key): int {
            $voucher = DB::table('gift_vouchers')->where('synthetic', true)->lockForUpdate()->find($id);
            abort_unless($voucher, 404);
            $journal = DB::table('gift_voucher_redemptions');
            $prior = (clone $journal)->where('request_key', $key)->first();
            if ($prior) {
                abort_unless($prior->voucher_id === $id && $prior->amount_minor === $amount, 409);

                return $prior->remaining_minor;
            }
            $today = today()->toDateString();
            abort_unless($voucher->enabled && $voucher->issue_on <= $today && (! $voucher->expires_on || $voucher->expires_on >= $today), 409);
            $remaining = $voucher->value_minor - (clone $journal)->where('voucher_id', $id)->sum('amount_minor') - $amount;
            abort_if($remaining < 0, 409);
            $journal->insert(['voucher_id' => $id, 'request_key' => $key, 'amount_minor' => $amount, 'remaining_minor' => $remaining, 'created_at' => now()]);

            return $remaining;
        });
    }
}
