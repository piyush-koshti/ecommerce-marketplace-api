<?php

namespace App\Support;

use App\Services\StorefrontContent;

class ReturnReasons
{
    public const LABELS = ['arrival' => 'Dead On Arrival', 'faulty' => 'Faulty', 'order_error' => 'Order Error', 'other' => 'Other', 'wrong_item' => 'Received Wrong Item'];

    /** @return array<string,array{label:string,details:bool}> */
    public static function active(): array
    {
        $reasons = [];
        $modes = app(StorefrontContent::class)->settings()['return_reasons'] ?? [];
        foreach (self::LABELS as $code => $label) {
            $mode = $modes[$code] ?? 'disabled';
            if ($mode !== 'disabled') {
                $reasons[$code] = ['label' => $label, 'details' => $mode === 'required'];
            }
        }

        return $reasons;
    }
}
