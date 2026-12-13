<?php

namespace App\Services\Checkout;

use App\Models\CheckoutSession;
use App\Models\SellerOffer;

class CashOnDelivery
{
    public function eligible(CheckoutSession $checkout): bool
    {
        if (! config('marketplace.cod_enabled') || ! config('marketplace.priced_checkout_placement_enabled')) {
            return false;
        }

        $policy = config('marketplace.cod');
        $amount = CheckoutPricing::minor($checkout->grand_total);
        $pin = $checkout->pricing_snapshot['shipping_address']['postal_code'] ?? '';
        $offers = $checkout->items->pluck('seller_offer_id')->all();
        if (array_intersect($offers, $policy['excluded_offers'] ?? [])) {
            return false;
        }
        $sellers = SellerOffer::whereKey($offers)->distinct()->pluck('seller_account_id')->all();

        return $sellers !== []
            && (count($sellers) === 1 || $policy['multi_seller'])
            && ($policy['sellers'] === [] || array_diff($sellers, $policy['sellers']) === [])
            && ($policy['pins'] === [] || in_array($pin, $policy['pins'], true))
            && ($policy['minimum'] === null || $amount >= $policy['minimum'])
            && ($policy['maximum'] === null || $amount <= $policy['maximum']);
    }
}
