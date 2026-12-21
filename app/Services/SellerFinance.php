<?php

namespace App\Services;

use App\Models\Order;
use App\Models\SellerOrder;
use App\Services\Checkout\CheckoutPricing;
use App\Services\Checkout\HistoricalPricing;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SellerFinance
{
    public function __construct(private HistoricalPricing $pricing) {}

    public function snapshot(Order $order): void
    {
        $order->loadMissing('sellerOrders.items.variant.product');
        $prices = $this->pricing->groups($order);
        $lines = collect($order->pricing_snapshot['lines'])->keyBy('offer_id');
        $at = now();
        $rules = DB::table('commission_rules')->where(fn ($q) => $q->whereNull('seller_account_id')->orWhereIn('seller_account_id', $order->sellerOrders->pluck('seller_account_id')))
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhere('effective_from', '<=', $at))
            ->where(fn ($q) => $q->whereNull('effective_until')->orWhere('effective_until', '>', $at))
            ->whereRaw('COALESCE((SELECT active FROM commission_rule_events WHERE commission_rule_id = commission_rules.id ORDER BY id DESC LIMIT 1), 1) = 1')
            ->orderByDesc('priority')
            ->orderByRaw('CASE WHEN seller_account_id IS NULL THEN 1 ELSE 0 END, CASE WHEN category_id IS NULL THEN 1 ELSE 0 END')->latest('id')->get();
        foreach ($order->sellerOrders as $group) {
            $snapshot = [];
            $commission = 0;
            $hold = 0;
            $missing = false;
            foreach ($group->items as $item) {
                $category = $item->variant->product->category_id;
                $rule = $rules->first(fn ($r) => ($r->seller_account_id === null || $r->seller_account_id === $group->seller_account_id) && ($r->category_id === null || $r->category_id === $category));
                $line = $lines[$item->seller_offer_id];
                $basis = CheckoutPricing::minor($line['gross']) - CheckoutPricing::minor($line['discount']);
                $fee = $rule ? intdiv($basis * $rule->rate_bps + 5000, 10000) : null;
                if (! $rule) {
                    $missing = true;
                }
                $commission += $fee ?? 0;
                $hold = max($hold, $rule?->hold_days ?? 0);
                $snapshot[$item->id] = ['category' => $category, 'quantity' => $item->quantity, 'rule' => $rule?->id, 'rate_bps' => $rule?->rate_bps, 'basis_minor' => $basis, 'commission_minor' => $fee];
            }
            DB::table('seller_ledger')->insert(['seller_order_id' => $group->id, 'seller_account_id' => $group->seller_account_id,
                'event_key' => 'order-'.$group->id, 'amount_minor' => $prices[$group->id]['amount'], 'commission_minor' => $missing ? null : $commission,
                'hold_days' => $missing ? null : $hold, 'lines' => json_encode($snapshot, JSON_THROW_ON_ERROR), 'created_at' => now()]);
        }
        $order->unsetRelation('sellerOrders');
    }

    public function adjustment(int $id): void
    {
        $row = DB::table('order_adjustments')->find($id);
        $original = DB::table('seller_ledger')->where('event_key', 'order-'.$row->seller_order_id)->first();
        if (! $original || DB::table('seller_ledger')->where('order_adjustment_id', $id)->exists()) {
            return;
        }
        $items = json_decode($original->lines, true, flags: JSON_THROW_ON_ERROR);
        $offsets = [];
        foreach (DB::table('seller_ledger')->where('seller_order_id', $row->seller_order_id)->whereNotNull('order_adjustment_id')->pluck('lines') as $previous) {
            foreach (json_decode($previous, true) as $item => $part) {
                $offsets[$item] = ($offsets[$item] ?? 0) + $part['quantity'];
            }
        }
        $fee = 0;
        $parts = json_decode($row->lines, true);
        foreach ($parts as $item => $part) {
            $before = $offsets[$item] ?? 0;
            $after = $before + $part['quantity'];
            $sale = $items[$item];
            abort_if($after > $sale['quantity'], 409, 'Commission allocation exceeds purchase.');
            $amount = $sale['commission_minor'];
            $reversal = $amount === null ? null : intdiv($amount * $after, $sale['quantity']) - intdiv($amount * $before, $sale['quantity']);
            $fee += $reversal ?? 0;
            $parts[$item]['commission_minor'] = $reversal;
        }
        DB::table('seller_ledger')->insert(['seller_order_id' => $row->seller_order_id, 'seller_account_id' => $original->seller_account_id,
            'order_adjustment_id' => $id, 'event_key' => 'adjustment-'.$id, 'amount_minor' => -$row->amount_minor,
            'commission_minor' => $original->commission_minor === null ? null : -$fee, 'lines' => json_encode($parts, JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }

    public function balance(int $seller, array &$issues = [], ?\Closure $onEligible = null): array
    {
        $summary = ['pending' => 0, 'pending_orders' => 0, 'available' => 0, 'commission' => 0, 'reserved' => 0, 'exceptions' => 0];
        $groups = SellerOrder::where('seller_account_id', $seller)->whereNotIn('status', ['pending_payment', 'expired'])->with('order.paymentIntents.transactions', 'order.sellerOrders.items', 'shipments');
        $groups->chunkById(100, function ($batch) use (&$summary, &$issues, $onEligible): void {
            $ids = $batch->modelKeys();
            $ledger = DB::table('seller_ledger')->where('seller_account_id', $batch->first()->seller_account_id)->whereIn('seller_order_id', $ids)->orderBy('id')->get()->groupBy('seller_order_id');
            $cash = DB::table('cod_collections')->whereIn('seller_order_id', $ids)->pluck('amount_minor', 'seller_order_id');
            $cases = DB::table('order_adjustments')->whereIn('seller_order_id', $ids)->get()->groupBy('seller_order_id');
            $refunds = DB::table('order_adjustments')->whereIn('payment_intent_id', $batch->flatMap(fn (SellerOrder $group) => $group->order->paymentIntents)->pluck('id'))->where('status', 'refunded')->get()->groupBy('payment_intent_id');
            foreach ($batch as $group) {
                $entries = $ledger->get($group->id);
                if (! $entries || $entries->containsStrict('commission_minor', null) || $entries->first()->hold_days === null) {
                    $summary['exceptions']++;
                    if (count($issues) < 100) {
                        $issues[] = ['order' => $group->seller_order_number, 'reason' => 'Missing sale or commission terms'];
                    }

                    continue;
                }
                $adjustments = $cases->get($group->id, collect());
                try {
                    $price = $this->pricing->groups($group->order)[$group->id];
                } catch (HttpException) {
                    $summary['exceptions']++;
                    if (count($issues) < 100) {
                        $issues[] = ['order' => $group->seller_order_number, 'reason' => 'Historical pricing discrepancy'];
                    }

                    continue;
                }
                $reversals = $adjustments->filter(fn (object $a): bool => $a->kind === 'cancel' ? in_array($a->status, ['adjusted', 'refund_pending', 'approved', 'refund_denied', 'refunded'], true) : $a->status === 'refunded');
                $manual = $entries->filter(fn (object $entry): bool => str_starts_with($entry->event_key, 'manual-') && $entry->commission_minor === 0 && $entry->order_adjustment_id === null);
                if ($entries->first()->event_key !== 'order-'.$group->id || $entries->first()->amount_minor !== $price['amount'] || $entries->count() !== $reversals->count() + $manual->count() + 1 || $reversals->contains(fn (object $a): bool => $entries->firstWhere('order_adjustment_id', $a->id)?->amount_minor !== -$a->amount_minor)) {
                    $summary['exceptions']++;
                    if (count($issues) < 100) {
                        $issues[] = ['order' => $group->seller_order_number, 'reason' => 'Ledger allocation mismatch'];
                    }

                    continue;
                }
                $fees = $entries->sum('commission_minor');
                $amount = $entries->sum('amount_minor') - $manual->sum('amount_minor');
                $net = $amount - $fees + $manual->sum('amount_minor');
                if ($net < 0 || $fees < 0 || ($group->status === 'cancelled' && $amount !== 0)) {
                    $summary['exceptions']++;
                    if (count($issues) < 100) {
                        $issues[] = ['order' => $group->seller_order_number, 'reason' => 'Negative or unbalanced settlement'];
                    }

                    continue;
                }
                $summary['commission'] += $fees;

                $delivered = $group->shipments->where('status', 'delivered');
                $delivery = $delivered->max('delivered_at');
                if ($group->status === 'delivered' && (! $delivery || $delivered->count() !== $group->shipments->count() || $delivered->containsStrict('delivered_at', null))) {
                    $summary['exceptions']++;
                    if (count($issues) < 100) {
                        $issues[] = ['order' => $group->seller_order_number, 'reason' => 'Incomplete parcel delivery history'];
                    }

                    continue;
                }
                $captured = $group->order->paymentIntents->whereNotNull('captured_at');
                $paid = $group->order->payment_method === 'cod'
                    ? $cash->get($group->id) === $amount + $adjustments->where('kind', 'return')->where('status', 'refunded')->sum('amount_minor')
                    : $captured->count() === 1 && $captured->first()->amount_minor === CheckoutPricing::minor((string) $group->order->grand_total);
                if ($group->order->payment_method !== 'cod' && $paid) {
                    $intent = $captured->first();
                    $payments = $intent->transactions->where('transaction_type', 'payment')->where('status', 'captured');
                    $processed = $intent->transactions->where('transaction_type', 'refund')->where('status', 'processed');
                    $approved = $refunds->get($intent->id, collect());
                    $paid = $intent->currency === $group->order->currency && $payments->count() === 1 && $payments->first()->provider_transaction_id === $intent->provider_payment_id && CheckoutPricing::minor((string) $payments->first()->amount) === $intent->amount_minor
                        && $processed->count() === $approved->count() && ! $processed->contains(fn ($tx): bool => $approved->firstWhere('refund_reference', $tx->provider_transaction_id)?->amount_minor !== CheckoutPricing::minor((string) $tx->amount));
                }
                if (! $paid && ($delivery || $group->order->payment_method !== 'cod')) {
                    $summary['exceptions']++;
                    if (count($issues) < 100) {
                        $issues[] = ['order' => $group->seller_order_number, 'reason' => 'Payment or refund mismatch'];
                    }
                }
                if ($group->status === 'cancelled') {
                    continue;
                }
                $eligible = $paid && $group->status === 'delivered' && $delivery && $delivery->copy()->addDays($entries->first()->hold_days)->isPast()
                    && $adjustments->whereNotIn('status', ['declined', 'adjusted', 'refunded'])->isEmpty();
                $summary[$eligible ? 'available' : 'pending'] += $net;
                if ($eligible && $onEligible) {
                    $onEligible($group, $entries);
                }
                if (! $eligible && $net > 0) {
                    $summary['pending_orders']++;
                }
            }
        });
        $summary['reserved'] = (int) DB::table('seller_payouts')->where('seller_account_id', $seller)->whereIn('status', ['requested', 'approved'])->sum('amount_minor');
        $summary['available'] -= $summary['reserved'];
        if ($summary['available'] < 0) {
            $summary['exceptions']++;
            if (count($issues) < 100) {
                $issues[] = ['order' => 'Account', 'reason' => 'Reservations exceed available funds'];
            }
        }

        return $summary;
    }
}
