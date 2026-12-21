<?php

namespace App\Support;

use App\Services\StorefrontContent;

class MarketplaceLabels
{
    public const ORDERS = ['pending_payment' => 'Pending payment', 'confirmed' => 'Confirmed', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'];

    public const RETURNS = ['return_requested' => 'Pending', 'return_accepted' => 'Awaiting products', 'return_received' => 'Received', 'return_refund_pending' => 'Pending refund', 'return_approved' => 'Approved', 'return_declined' => 'Declined', 'return_refunded' => 'Complete', 'return_adjusted' => 'Adjusted'];

    public const ACTIONS = ['credit_issued' => 'Credit issued', 'refund_completed' => 'Refunded', 'replacement_sent' => 'Replacement sent'];

    public const STOCK = ['in_stock' => 'In stock', 'out_of_stock' => 'Out of stock'];

    /** @return array<string,array{label:string,description:string,position:int,active:bool}> */
    public static function display(bool $stock = false, bool $returns = false): array
    {
        $settings = app(StorefrontContent::class)->settings()['display_labels'] ?? [];
        $labels = [];
        foreach (($returns ? self::RETURNS + self::ACTIONS : ($stock ? self::STOCK : self::ORDERS)) as $key => $default) {
            $row = $settings[$key] ?? [];
            $active = (bool) ($row['active'] ?? true);
            $labels[$key] = ['label' => $active ? ($row['label'] ?? $default) : $default, 'description' => $active ? ($row['description'] ?? '') : '', 'position' => (int) ($row['position'] ?? count($labels)), 'active' => $active];
        }
        uasort($labels, fn (array $left, array $right): int => $left['position'] <=> $right['position']);

        return $labels;
    }
}
