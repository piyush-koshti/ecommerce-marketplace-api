<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Services\Checkout\CheckoutPricing;
use App\Support\IsolatedSimulation;
use Illuminate\Support\Facades\DB;

class VoucherLedger
{
    /** @param array{order_id?:int, other_minor?:int, payment_reference?:string, original_id?:int, reason?:string} $details */
    public function record(User $actor, int $voucher, int $funding, string $kind, string $key, int $amount, int $delta, array $details = []): void
    {
        IsolatedSimulation::ensure();
        abort_unless(DB::transactionLevel() > 0, 409);
        DB::table('voucher_ledger_entries')->insert([
            'voucher_id' => $voucher, 'funding_id' => $funding, 'actor_id' => $actor->id,
            'kind' => $kind, 'event_key' => $key, 'amount_minor' => $amount, 'delta_minor' => $delta, 'created_at' => now(),
        ] + $details);
    }

    public function allocate(User $buyer, object $funding, int $orderId, int $amount, string $key): void
    {
        IsolatedSimulation::ensure();
        $order = Order::where('user_id', $buyer->id)->lockForUpdate()->findOrFail($orderId);
        abort_unless($order->currency === 'INR' && ! in_array($order->status, ['cancelled', 'refunded'], true), 409);
        $total = CheckoutPricing::minor((string) $order->grand_total);
        abort_if($amount > $total || DB::table('voucher_ledger_entries')->where('order_id', $orderId)->lockForUpdate()->first(), 409);
        $this->record($buyer, $funding->voucher_id, $funding->id, 'redeemed', 'redeem:'.$key, $amount, -$amount, [
            'order_id' => $orderId, 'other_minor' => $total - $amount, 'payment_reference' => 'simulation:'.$key,
        ]);
    }

    public function restore(User $finance, int $entryId, string $scope): string
    {
        IsolatedSimulation::ensure();
        abort_unless($finance->canEnterAdministration() && $finance->hasRole('finance_admin') && $finance->hasAdminPermission('finance.reconcile'), 403);
        abort_unless(in_array($scope, ['full', 'partial'], true), 422);

        return DB::transaction(function () use ($finance, $entryId, $scope): string {
            $entry = DB::table('voucher_ledger_entries')->where('kind', 'redeemed')->find($entryId);
            abort_unless($entry, 404);
            $voucher = DB::table('gift_vouchers')->where('synthetic', true)->lockForUpdate()->find($entry->voucher_id);
            abort_unless($voucher, 404);
            $prior = DB::table('voucher_ledger_entries')->where('original_id', $entryId)->lockForUpdate()->first();
            if ($prior) {
                return $prior->kind;
            }
            $order = Order::lockForUpdate()->findOrFail($entry->order_id);
            $reason = match (true) {
                $scope !== 'full' => 'Partial return',
                ! DB::table('voucher_funding_references')->where('id', $entry->funding_id)->where('voucher_id', $voucher->id)
                    ->where('recipient_id', $entry->actor_id)->where('amount_minor', $voucher->value_minor)
                    ->where('synthetic', true)->whereNull('cancelled_at')->exists() => 'Funding mismatch',
                ! $voucher->enabled || $voucher->expires_on < today()->toDateString() => 'Expired or inactive voucher',
                $order->sellerOrders()->count() !== 1 => 'Seller allocation',
                CheckoutPricing::minor((string) $order->shipping_total) !== 0 => 'Shipping allocation',
                CheckoutPricing::minor((string) $order->tax_total) !== 0 => 'Tax allocation',
                $order->currency !== 'INR' || $order->user_id !== $entry->actor_id
                    || CheckoutPricing::minor((string) $order->grand_total) !== $entry->amount_minor + $entry->other_minor => 'Payment mismatch',
                DB::table('order_adjustments')->whereIn('seller_order_id', $order->sellerOrders()->select('id'))->where('status', '!=', 'declined')->exists() => 'Existing order adjustment',
                default => null,
            };
            $kind = $reason ? 'review' : 'restored';
            $this->record($finance, $voucher->id, $entry->funding_id, $kind, 'restore:'.$entryId, $entry->amount_minor, $reason ? 0 : $entry->amount_minor,
                ['original_id' => $entryId] + ($reason ? ['reason' => $reason] : []));

            return $kind;
        });
    }

    /** @return array{opening:int, change:int, closing:int, expected:int, difference:int, expired:int, reviews:int} */
    public function reconcile(): array
    {
        IsolatedSimulation::ensure();
        $entries = DB::table('voucher_ledger_entries');
        $day = today();
        $opening = (int) (clone $entries)->where('created_at', '<', $day)->sum('delta_minor');
        $change = (int) (clone $entries)->where('created_at', '>=', $day)->sum('delta_minor');
        $balances = DB::table('voucher_funding_references as f')->join('gift_vouchers as v', 'v.id', '=', 'f.voucher_id')
            ->where('f.synthetic', true)->whereNull('f.cancelled_at')->where('v.synthetic', true);
        $spent = DB::table('gift_voucher_redemptions')->whereIn('voucher_id', (clone $balances)->select('v.id'))->sum('amount_minor');
        $expected = (int) (clone $balances)->sum('f.amount_minor') - (int) $spent + (int) (clone $entries)->where('kind', 'restored')->sum('amount_minor');
        $expired = (int) (clone $entries)->whereIn('voucher_id', $balances->where('v.expires_on', '<', today()->toDateString())->select('v.id'))->sum('delta_minor');
        $closing = $opening + $change;

        return compact('opening', 'change', 'closing', 'expected', 'expired') + ['difference' => $closing - $expected, 'reviews' => $entries->where('kind', 'review')->count()];
    }
}
