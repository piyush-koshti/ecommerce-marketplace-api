<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SellerStatement
{
    public const COLUMNS = ['seller_account_id', 'from_date', 'through_date', 'opening_minor', 'sales_minor', 'reversals_minor', 'refunded_reversals_minor', 'adjustments_minor', 'commission_minor', 'closing_minor', 'approved_settlements_minor', 'opening_reserved_minor', 'closing_reserved_minor', 'closing_unreserved_minor', 'missing_commissions'];

    public function query(int $seller, string $from, string $until): Builder
    {
        $ledger = DB::table('seller_ledger')->where('seller_account_id', $seller)->where('created_at', '<', $until)
            ->selectRaw('CASE WHEN COUNT(CASE WHEN created_at < ? AND commission_minor IS NULL THEN 1 END)=0 THEN COALESCE(SUM(CASE WHEN created_at < ? THEN amount_minor-commission_minor ELSE 0 END),0) END AS opening_minor', [$from, $from])
            ->selectRaw('CASE WHEN COUNT(*)=COUNT(commission_minor) THEN COALESCE(SUM(amount_minor-commission_minor),0) END AS closing_minor, COUNT(*)-COUNT(commission_minor) AS missing_commissions');
        foreach (['sales' => "event_key LIKE 'order-%'", 'reversals' => 'order_adjustment_id IS NOT NULL', 'refunded_reversals' => "EXISTS (SELECT 1 FROM order_adjustments a WHERE a.id=seller_ledger.order_adjustment_id AND a.seller_order_id=seller_ledger.seller_order_id AND a.status='refunded')", 'adjustments' => "event_key LIKE 'manual-%'", 'commission' => '1=1'] as $name => $condition) {
            $field = $name === 'commission' ? 'commission_minor' : 'amount_minor';
            $ledger->selectRaw("COALESCE(SUM(CASE WHEN created_at >= ? AND $condition THEN $field ELSE 0 END),0) AS {$name}_minor", [$from]);
        }
        $approved = DB::table('seller_settlements')->where('seller_account_id', $seller)->where('status', 'approved')->where('updated_at', '>=', $from)->where('updated_at', '<', $until)->selectRaw('COALESCE(SUM(net_minor),0)');
        $summary = DB::query()->fromSub($ledger, 'ledger')->selectRaw('? AS id,? AS seller_account_id,? AS from_date,? AS through_date,ledger.*', [$seller, $seller, $from, Carbon::parse($until)->subDay()->toDateString()])->selectSub($approved, 'approved_settlements_minor');
        foreach (['opening' => $from, 'closing' => $until] as $label => $boundary) {
            $reserved = DB::table('seller_payouts as p')->where('p.seller_account_id', $seller)->where('p.created_at', '<', $boundary)
                ->whereNotExists(function (Builder $events) use ($boundary): void {
                    $events->from('payout_events')->whereColumn('seller_payout_id', 'p.id')->where('status', 'rejected')->where('created_at', '<', $boundary);
                })->selectRaw('COALESCE(SUM(p.amount_minor),0)');
            $summary->selectSub($reserved, $label.'_reserved_minor');
        }

        return DB::query()->fromSub($summary, 'statement_totals')->selectRaw('statement_totals.*,CASE WHEN missing_commissions=0 THEN closing_minor-closing_reserved_minor END AS closing_unreserved_minor');
    }
}
