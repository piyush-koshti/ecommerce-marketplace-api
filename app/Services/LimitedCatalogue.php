<?php

namespace App\Services;

use RuntimeException;

final class LimitedCatalogue
{
    private const RECORDS = [
        'catalogue-image-manifest.json' => 'f5f3c4cdf63520059b32018541a327fb53c33a57d54ccad14f8737141ed9c078',
        'checksums.json' => '5cf3871ac40b4191918749b23c3dd516dc6cb9ed34cf8111869226ce951b864e',
        'generation-progress.json' => 'db3925bf72a66d4561ce4b8830257e8c4f1f1efd7b7b3957f21ada0dc1240a32',
    ];

    public function prepare(string $dir, array $plan): array
    {
        foreach (self::RECORDS as $file => $digest) {
            $path = $dir.'/'.$file;
            if (! is_file($path) || is_link($path) || hash_file('sha256', $path) !== $digest) {
                throw new RuntimeException('Limited checkpoint mismatch.');
            }
        }
        $ids = [1, 4, 5, ...range(7, 28)];
        $products = [];
        $units = 0;
        foreach ($plan['products'] as $row) {
            if (! in_array($row['id'], $ids, true)) {
                continue;
            }
            if ($row['protected_reasons'] || count($row['proposed_variants']) !== 10) {
                throw new RuntimeException('Limited product no longer eligible.');
            }
            $row['images'] = array_slice($row['images'], 0, $row['id'] === 28 ? 4 : 5);
            foreach ($row['images'] as $index => $image) {
                $keys = collect($row['proposed_variants'])->whereStrict('attributes.colour', $image['colour'])->pluck('key')->all();
                if (count($keys) !== 5 || $keys !== $image['variant_keys'] || ! trim($image['alt']) || $image['primary'] !== ($index === 0) || $image['display_order'] !== $index + 1) {
                    throw new RuntimeException('Invalid limited gallery.');
                }
            }
            $units += array_sum(array_column($row['proposed_variants'], 'quantity'));
            $products[] = $row;
        }
        $limited = $plan;
        $limited['products'] = $products;
        $limited['summary'] = ['scope' => 'limited-staging', 'products' => 25, 'outside' => 75, 'variants' => 250, 'allocated_units' => $units, 'outside_units' => $plan['summary']['total_units'] - $units, 'product_images' => 124, 'category_images' => 12, 'total_images' => 136];
        $limited['records'] = self::RECORDS;

        return $limited;
    }
}
