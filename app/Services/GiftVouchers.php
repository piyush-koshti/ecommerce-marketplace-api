<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GiftVouchers
{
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
