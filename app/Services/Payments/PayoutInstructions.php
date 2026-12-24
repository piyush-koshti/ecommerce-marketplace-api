<?php

namespace App\Services\Payments;

use App\Models\SellerAccount;
use App\Services\SellerFinance;
use App\Services\SettlementReview;
use Illuminate\Support\Facades\DB;

class PayoutInstructions
{
    public function __construct(private SellerFinance $finance) {}

    /** @return array{reference:string,amount_minor:int,currency:string,profile_id:int,seller_id:int} */
    public function prepare(int $payout, int $actor): array
    {
        $row = DB::table('seller_payouts')->where('id', $payout)->where('status', 'approved')->firstOrFail();

        return DB::transaction(function () use ($payout, $actor, $row): array {
            $seller = SellerAccount::lockForUpdate()->findOrFail($row->seller_account_id);
            $row = DB::table('seller_payouts')->where('status', 'approved')->lockForUpdate()->where('id', $payout)->firstOrFail();
            abort_if($seller->users()->whereKey($actor)->exists() || $row->requested_by === $actor, 403);
            app(SettlementReview::class)->verifyPayout($seller->id, $row->seller_settlement_id);
            $current = DB::table('seller_profiles')->where('seller_account_id', $seller->id)->where('status', 'approved')->latest('id')->value('id');
            $balance = $this->finance->balance($seller->id);
            abort_unless($seller->status === 'approved' && $current === $row->seller_profile_id && ! $balance['exceptions'] && $balance['reserved'] >= $row->amount_minor, 409, 'Reconcile funds and beneficiary before preparing payout instructions.');

            return ['reference' => $row->request_key, 'amount_minor' => (int) $row->amount_minor, 'currency' => 'INR', 'profile_id' => $current, 'seller_id' => $seller->id];
        }, 3);
    }
}
