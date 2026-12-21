<?php

namespace App\Support;

use App\Models\ProductVariant;

class ProductMeasurements
{
    public const LENGTH = ['cm' => 10, 'in' => 25.4, 'mm' => 1];

    public const WEIGHT = ['kg' => 1000, 'g' => 1, 'oz' => 28.349523125, 'lb' => 453.59237];

    /** @param array<string,mixed> $settings */
    public static function describe(ProductVariant $variant, array $settings): string
    {
        $length = $settings['length_unit'] ?? 'cm';
        $weight = $settings['weight_unit'] ?? 'kg';
        $parts = [];
        foreach (['length_mm' => 'Length', 'width_mm' => 'Width', 'height_mm' => 'Height', 'weight_grams' => 'Weight'] as $column => $label) {
            if ($variant->$column === null) {
                continue;
            }
            $mass = $column === 'weight_grams';
            $unit = $mass ? $weight : $length;
            $factor = $mass ? self::WEIGHT[$weight] : self::LENGTH[$length];
            $amount = rtrim(rtrim(number_format($variant->$column / $factor, 6, '.', ''), '0'), '.');
            $parts[] = $label.' '.$amount.' '.$unit;
        }

        return implode(' / ', $parts);
    }
}
