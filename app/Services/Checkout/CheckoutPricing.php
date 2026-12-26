<?php

namespace App\Services\Checkout;

use App\Models\CheckoutRule;
use App\Models\User;
use Brick\Math\BigInteger;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutPricing
{
    private const TAX_COMPONENTS = ['cgst' => 0, 'sgst' => 0, 'utgst' => 0, 'igst' => 0];

    public static function minor(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    public static function decimal(int $amount): string
    {
        return sprintf('%d.%02d', intdiv($amount, 100), $amount % 100);
    }

    private function divide(int $amount, int $divisor): int
    {
        return intdiv($amount + intdiv($divisor, 2), $divisor);
    }

    public function calculate(array $lines, array $shipping, ?string $code, ?int $userId, string $email): array
    {
        $subtotal = array_sum(array_column($lines, 'gross'));
        $this->require($subtotal <= 999999999999, 'cart', 'Checkout subtotal exceeds the supported amount.');
        $groups = collect($lines)->groupBy(fn ($line) => $line['offer']->seller_account_id);
        $offers = array_map(fn ($line) => (string) $line['offer']->id, $lines);
        $rules = CheckoutRule::whereIn('scope', [0, ...$groups->keys()])
            ->where(function ($query) use ($offers, $code, $shipping) {
                $query->where(fn ($rule) => $rule->where('type', 'shipping')->whereIn('code', [$shipping['postal_code'], '*']))
                    ->orWhere(fn ($rule) => $rule->where('type', 'tax')->whereIn('code', $offers))
                    ->orWhere('type', 'seller_gst');
                if ($code !== null) {
                    $query->orWhere(fn ($rule) => $rule->where('type', 'coupon')->where('code', $code));
                }
            })->get()->keyBy(fn ($rule) => "$rule->type/$rule->scope/$rule->code");

        $coupon = null;
        $eligible = [];
        $discount = 0;
        $customerKey = hash('sha256', strtolower(trim($email)));
        if ($code !== null) {
            $coupon = $rules->get("coupon/0/$code") ?? $rules->first(fn ($rule) => $rule->type === 'coupon');
            $this->checkCoupon($coupon, $customerKey, $userId);
            foreach ($lines as $index => $line) {
                if (($coupon->scope === 0 || $coupon->scope === (int) $line['offer']->seller_account_id)
                    && (empty($coupon->settings['product_ids']) || in_array((int) $line['offer']->variant->product_id, array_map('intval', $coupon->settings['product_ids']), true))
                    && (empty($coupon->settings['category_ids']) || in_array((int) $line['offer']->variant->product->category_id, array_map('intval', $coupon->settings['category_ids']), true))
                    && (empty($coupon->settings['offer_ids']) || in_array((int) $line['offer']->id, array_map('intval', $coupon->settings['offer_ids']), true))) {
                    $eligible[$index] = $line['gross'];
                }
            }
            $base = array_sum($eligible);
            $this->require($base > 0 && $base >= self::minor((string) ($coupon->settings['minimum'] ?? '0')), 'coupon_code', 'The cart does not qualify for this coupon.');
            $value = self::minor((string) $coupon->settings['value']);
            $cap = $coupon->settings['maximum_discount'] ?? null;
            $discount = min($base, $cap === null ? $base : self::minor((string) $cap), $coupon->settings['kind'] === 'fixed' ? $value : $this->divide($base * $value, 10000));
        }

        $components = self::TAX_COMPONENTS;
        $exclusive = 0;
        $allocated = 0;
        $runningEligible = 0;
        $details = [];
        $netBySeller = [];
        $pending = [];
        $pricedAt = now();
        foreach ($lines as $index => $line) {
            $offer = $line['offer'];
            $seller = $offer->seller_account_id;
            $runningEligible += $eligible[$index] ?? 0;
            $target = $discount ? BigInteger::of($runningEligible)->multipliedBy($discount)->dividedBy($base, RoundingMode::HalfUp)->toInt() : 0;
            $reduction = $target - $allocated;
            $allocated = $target;
            $net = $line['gross'] - $reduction;
            $taxBase = ($coupon?->settings['reduces_taxable_value'] ?? true) ? $net : $line['gross'];
            $netBySeller[$seller] = ($netBySeller[$seller] ?? 0) + $net;
            $tax = $rules->get("tax/0/$offer->id")?->settings;
            if ((isset($tax['destination_state']) && $tax['destination_state'] !== $shipping['state_code'])
                || (isset($tax['effective_from']) && $pricedAt->lt($tax['effective_from']))
                || (isset($tax['effective_until']) && $pricedAt->gte($tax['effective_until']))) {
                $tax = null;
            }
            $profile = $rules->get("seller_gst/$seller/profile")?->settings;
            $split = self::TAX_COMPONENTS;
            if ($tax === null) {
                $pending['tax'] = true;
            } elseif ($tax['rate'] > 0) {
                $this->require(! empty($profile['gstin']), 'shipping', 'Tax registration information is missing for a seller.');
                $split = $this->tax($taxBase, $tax, $profile, $shipping);
                $exclusive += $tax['mode'] === 'exclusive' ? array_sum($split) : 0;
                foreach ($split as $key => $amount) {
                    $components[$key] += $amount;
                }
            }
            $details[] = [
                'seller_account_id' => $seller,
                'offer_id' => $offer->id,
                'quantity' => $line['quantity'],
                'gross' => self::decimal($line['gross']),
                'discount' => self::decimal($reduction),
                'tax_rule' => $tax,
                'seller_gst' => $profile,
                'taxable_amount' => self::decimal($taxBase - (($tax['mode'] ?? null) === 'inclusive' ? array_sum($split) : 0)),
                ...array_map(self::decimal(...), $split),
            ];
        }

        $deliveries = [];
        foreach ($netBySeller as $seller => $net) {
            $pin = $shipping['postal_code'];
            $market = $rules->get("shipping/0/$pin") ?? $rules->get('shipping/0/*');
            $rule = $rules->get("shipping/$seller/$pin") ?? $rules->get("shipping/$seller/*") ?? $market;
            $this->require(($market?->settings['serviceable'] ?? true) && ($rule?->settings['serviceable'] ?? true), 'shipping', 'A seller cannot deliver to this PIN code.');
            foreach ([$market, $rule] as $destination) {
                $this->require(($destination?->settings['state_code'] ?? $shipping['state_code']) === $shipping['state_code'], 'shipping', 'The PIN code and shipping state do not match.');
            }
            if ($rule === null) {
                $pending['shipping'] = true;
            }
            $threshold = $rule?->settings['free_above'] ?? null;
            $free = $threshold !== null && $net >= self::minor((string) $threshold);
            $fee = $free ? 0 : self::minor((string) ($rule?->settings['charge'] ?? '0'));
            $shippingTax = self::TAX_COMPONENTS;
            $settings = $rule?->settings;
            $profile = $rules->get("seller_gst/$seller/profile")?->settings;
            if ($fee > 0 && ! isset($settings['gst_rate'])) {
                $pending['tax'] = true;
            } elseif ($fee > 0 && $settings['gst_rate'] > 0) {
                $this->require(! empty($profile['gstin']), 'shipping', 'Tax registration information is missing for a seller.');
                $shippingTax = $this->tax($fee, ['rate' => $settings['gst_rate'], 'mode' => $settings['gst_mode']], $profile, $shipping);
                $exclusive += $settings['gst_mode'] === 'exclusive' ? array_sum($shippingTax) : 0;
                foreach ($shippingTax as $key => $amount) {
                    $components[$key] += $amount;
                }
            }
            $deliveries[$seller] = [
                'rule_id' => $rule?->id, 'free' => $free, 'charge' => self::decimal($fee),
                'settings' => $settings, ...array_map(self::decimal(...), $shippingTax),
            ];
        }

        $delivery = array_sum(array_map(fn ($row) => self::minor($row['charge']), $deliveries));
        $total = $subtotal - $discount + $delivery + $exclusive;
        $this->require(max($subtotal, $delivery, array_sum($components), $total) <= 999999999999, 'cart', 'Checkout total exceeds the supported amount.');

        return [
            'pricing_version' => '2', 'currency' => 'INR',
            'subtotal' => self::decimal($subtotal), 'discount_total' => self::decimal($discount),
            'shipping_total' => self::decimal($delivery), 'tax_total' => self::decimal(array_sum($components)),
            'exclusive_tax_total' => self::decimal($exclusive),
            'grand_total' => self::decimal($total),
            'gst' => array_map(self::decimal(...), $components), 'lines' => $details, 'deliveries' => $deliveries,
            'coupon' => $coupon ? ['id' => $coupon->id, 'code' => $coupon->code, 'settings' => $this->publicSettings($coupon)] : null,
            'rules_pending' => array_keys($pending),
        ];
    }

    private function tax(int $net, array $tax, array $profile, array $shipping): array
    {
        $rate = self::minor((string) $tax['rate']);
        $taxAmount = $this->divide($net * $rate, 10000 + ($tax['mode'] === 'inclusive' ? $rate : 0));
        if ($profile['state_code'] !== $shipping['state_code']) {
            return array_replace(self::TAX_COMPONENTS, ['igst' => $taxAmount]);
        }
        $central = intdiv($taxAmount + 1, 2);
        $regional = in_array($profile['state_code'], ['04', '26', '31', '35', '38'], true) ? 'utgst' : 'sgst';

        return array_replace(self::TAX_COMPONENTS, ['cgst' => $central, $regional => $taxAmount - $central]);
    }

    public function redeem(array $snapshot, int $orderId, ?int $userId, string $email): void
    {
        if (! $snapshot['coupon']) {
            return;
        }
        $customerKey = hash('sha256', strtolower(trim($email)));
        $coupon = CheckoutRule::lockForUpdate()->find($snapshot['coupon']['id']);
        $this->checkCoupon($coupon, $customerKey, $userId, true);
        $this->require($this->publicSettings($coupon) == $snapshot['coupon']['settings'], 'coupon_code', 'The coupon changed. Request a new quote.');
        DB::table('coupon_redemptions')->insert([
            'checkout_rule_id' => $coupon->id,
            'order_id' => $orderId,
            'customer_key' => $customerKey,
            'created_at' => now(),
        ]);
    }

    private function publicSettings(CheckoutRule $coupon): array
    {
        return array_diff_key($coupon->settings, array_flip(['customer_ids', 'customer_group_ids']));
    }

    private function eligibleCustomer(array $settings, ?int $userId, bool $locking): bool
    {
        $customers = $settings['customer_ids'] ?? [];
        $groups = $settings['customer_group_ids'] ?? [];
        if (! $customers && ! $groups) {
            return true;
        }
        if (! $userId || ($customers && ! in_array($userId, array_map('intval', $customers), true))) {
            return false;
        }
        $customer = User::customerAccounts()->whereKey($userId)->whereNull('suspended_at');
        $membership = DB::table('customer_memberships')->where('user_id', $userId);
        $active = DB::table('customer_groups')->where('active', true)->whereIn('id', $groups);
        if ($locking) {
            $customer->sharedLock();
            $membership->sharedLock();
            $active->sharedLock();
        }
        if (! $customer->first(['id'])) {
            return false;
        }
        if (! $groups) {
            return true;
        }
        $group = $membership->value('group_id');

        return ($group ? $active->where('id', $group) : $active->where('default_slot', true))->first(['id']) !== null;
    }

    private function checkCoupon(?CheckoutRule $coupon, string $customerKey, ?int $userId, bool $locking = false): void
    {
        $settings = $coupon?->settings;
        $this->require($coupon && $settings['active']
            && now()->gte($settings['starts_at']) && now()->lt($settings['ends_at'])
            && (empty($settings['registered_only']) || $userId !== null)
            && $this->eligibleCustomer($settings, $userId, $locking), 'coupon_code', 'This coupon is unavailable.');
        $usage = DB::table('coupon_redemptions')->where('checkout_rule_id', $coupon->id)->orderBy('id');
        if ($locking) {
            $usage->lockForUpdate();
        }
        $this->require(! isset($settings['usage_limit']) || (clone $usage)->offset($settings['usage_limit'] - 1)->first(['id']) === null, 'coupon_code', 'This coupon has reached its usage limit.');
        $this->require(! isset($settings['customer_limit']) || $usage->where('customer_key', $customerKey)->offset($settings['customer_limit'] - 1)->first(['id']) === null, 'coupon_code', 'You have reached the usage limit for this coupon.');
    }

    private function require(bool $condition, string $field, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }
}
