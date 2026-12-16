<?php

namespace App\Services\Checkout;

use App\Models\Order;
use Illuminate\Support\Collection;

class HistoricalPricing
{
    private function check(bool $condition): void
    {
        abort_unless($condition, 409, 'Historical pricing needs review. No adjustment has been made.');
    }

    private function minor(mixed $value): int
    {
        $this->check(is_string($value) && preg_match('/^\d{1,10}\.\d{2}$/D', $value) === 1);

        return CheckoutPricing::minor($value);
    }

    private function tax(array $row, ?string $mode, array &$components): int
    {
        $total = 0;
        foreach (array_keys($components) as $key) {
            $part = $this->minor($row[$key] ?? null);
            $components[$key] += $part;
            $total += $part;
        }
        $this->check(! $total || in_array($mode, ['exclusive', 'inclusive'], true));

        return $mode === 'exclusive' ? $total : 0;
    }

    /** @return Collection<int,array{shipping:int,amount:int,items:array<int,int>}> */
    public function groups(Order $order): Collection
    {
        $snapshot = $order->pricing_snapshot;
        $this->check(($snapshot['pricing_version'] ?? null) === '2' && ($snapshot['rules_pending'] ?? null) === []
            && ($snapshot['currency'] ?? null) === 'INR' && $order->currency === 'INR'
            && is_array($snapshot['lines'] ?? null) && is_array($snapshot['deliveries'] ?? null));
        $order->loadMissing('sellerOrders.items');
        $lines = collect($snapshot['lines'])->keyBy('offer_id');
        $this->check($lines->count() === count($snapshot['lines']) && count($snapshot['deliveries']) === $order->sellerOrders->count());
        $components = ['cgst' => 0, 'sgst' => 0, 'utgst' => 0, 'igst' => 0];
        $groups = collect();
        $gross = $discount = $freight = $exclusive = 0;
        $deliveries = $snapshot['deliveries'];
        foreach ($order->sellerOrders as $group) {
            $seller = $group->seller_account_id;
            $delivery = $deliveries[$seller] ?? null;
            unset($deliveries[$seller]);
            $this->check(is_array($delivery) && $group->items->isNotEmpty());
            $charge = $this->minor($delivery['charge'] ?? null);
            $freight += $charge;
            $extra = $this->tax($delivery, $delivery['settings']['gst_mode'] ?? null, $components);
            $exclusive += $extra;
            $shipping = $charge + $extra;
            $items = [];
            foreach ($group->items as $item) {
                $line = $lines->pull($item->seller_offer_id);
                $this->check(is_array($line) && $item->seller_offer_id && (int) ($line['seller_account_id'] ?? 0) === (int) $seller
                    && (int) ($line['quantity'] ?? 0) === (int) $item->quantity && $item->quantity > 0);
                $this->check($item->tax_snapshot === null || $item->tax_snapshot == $line);
                $base = $this->minor($line['gross'] ?? null);
                $off = $this->minor($line['discount'] ?? null);
                $this->check($base === (int) $item->quantity * CheckoutPricing::minor((string) $item->unit_price)
                    && $base === CheckoutPricing::minor((string) $item->line_total) && $off <= $base);
                $gross += $base;
                $discount += $off;
                $extra = $this->tax($line, $line['tax_rule']['mode'] ?? null, $components);
                $exclusive += $extra;
                $items[$item->id] = $base - $off + $extra;
            }
            $groups->put($group->id, ['shipping' => $shipping, 'items' => $items, 'amount' => array_sum($items) + $shipping]);
        }
        $this->check($lines->isEmpty() && ! $deliveries && $exclusive === $this->minor($snapshot['exclusive_tax_total'] ?? null));
        foreach ($components as $key => $amount) {
            $this->check($amount === $this->minor($snapshot['gst'][$key] ?? null));
        }
        foreach (['subtotal' => $gross, 'discount_total' => $discount, 'shipping_total' => $freight, 'tax_total' => array_sum($components), 'grand_total' => $groups->sum('amount')] as $key => $amount) {
            $this->check($amount === $this->minor($snapshot[$key] ?? null) && $amount === CheckoutPricing::minor((string) $order->$key));
        }

        return $groups;
    }
}
