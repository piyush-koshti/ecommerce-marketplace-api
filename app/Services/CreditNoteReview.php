<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use JsonException;

class CreditNoteReview
{
    /** @param array<int,int> $prior */
    public function allocate(array $doc, object $adjustment, array $prior): array
    {
        $doc['type'] = 'Credit note';
        $doc['original'] = $doc['number'];
        $doc['original_date'] = $doc['issued'];
        $group = $doc['groups'][0];
        $rows = [];
        $total = $adjustment->shipping_minor;
        $lines = json_decode($adjustment->lines, true);
        abort_unless(is_array($lines) && $lines, 409);
        foreach ($lines as $id => $line) {
            abort_unless(isset($group['rows'][$id]) && is_int($line['quantity'] ?? null) && $line['quantity'] > 0 && is_int($line['amount_minor'] ?? null), 409);
            $row = $group['rows'][$id];
            $before = $prior[$id] ?? 0;
            $after = $before + $line['quantity'];
            abort_if($after > $row['units'], 409);
            $share = fn (int $minor): int => intdiv($minor * $after, $row['units']) - intdiv($minor * $before, $row['units']);
            abort_unless($share($row['amount']) === $line['amount_minor'], 409);
            $row['parts'] = array_map($share, $row['parts']);
            $row['units'] = $line['quantity'];
            $row['amount'] = $line['amount_minor'];
            $rows[$id] = $row;
            $total += $row['amount'];
        }
        abort_unless($total === $adjustment->amount_minor && (! $adjustment->shipping_minor || $adjustment->shipping_minor === $group['shipping']), 409);
        $group['rows'] = $rows;
        $group['amount'] = $doc['total'] = $total;
        $group['shipping'] = $adjustment->shipping_minor;
        if (! $group['shipping']) {
            $group['freight'] = [];
        }
        $doc['groups'] = [$group];

        return $doc;
    }

    public function project(object $record): object
    {
        $result = (object) array_intersect_key((array) $record, array_flip([
            'id', 'order_id', 'seller_order_id', 'seller_account_id', 'number', 'version', 'created_at',
        ]));
        $result->review = 'Review credit history';
        $components = ['cgst_minor' => 0, 'sgst_minor' => 0, 'utgst_minor' => 0, 'igst_minor' => 0];
        $empty = array_fill_keys(array_keys($components), null);
        $result = (object) ((array) $result + $empty + ['credit_minor' => null]);
        if (! is_string($record->snapshot) || ! preg_match('/^credit-[1-9][0-9]*$/D', $record->document_key)) {
            return $result;
        }
        try {
            $document = json_decode(Crypt::decryptString($record->snapshot), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return $result;
        }
        $group = $document['groups'][0] ?? null;
        if (! is_array($group) || ! is_array($document['groups']) || count($document['groups']) !== 1
            || ($document['type'] ?? null) !== 'Credit note' || ($document['number'] ?? null) !== $record->number
            || ($document['key'] ?? null) !== $record->document_key || ! $record->seller_account_id
            || ! $record->order_reference || ($document['order'] ?? null) !== $record->order_reference
            || ! $record->group_reference || ($group['number'] ?? null) !== $record->group_reference
            || ! is_int($document['total'] ?? null) || $record->adjusted_minor === null
            || $document['total'] !== (int) $record->adjusted_minor || ($group['amount'] ?? null) !== $document['total']
            || ! is_int($group['shipping'] ?? null) || $group['shipping'] < 0
            || ! is_array($group['rows'] ?? null) || ! $group['rows']) {
            return $result;
        }
        $amount = $group['shipping'];
        $sources = [];
        foreach ($group['rows'] as $line) {
            if (! is_int($line['amount'] ?? null) || $line['amount'] < 0) {
                return $result;
            }
            $amount += $line['amount'];
            $sources[] = $line['parts'] ?? null;
        }
        if ($amount !== $document['total']) {
            return $result;
        }
        if ($group['shipping'] === 0 && ($group['freight'] ?? null) !== []) {
            return $result;
        }
        if ($group['shipping'] > 0) {
            $sources[] = $group['freight'] ?? null;
        }
        foreach ($sources as $parts) {
            foreach ($components as $field => $value) {
                $part = $parts[substr($field, 0, -6)] ?? null;
                if (! is_int($part) || $part < 0 || $part > $amount - $value) {
                    return $result;
                }
                $components[$field] += $part;
            }
        }
        if (array_sum($components) > $amount) {
            return $result;
        }

        return (object) array_replace((array) $result, $components, ['credit_minor' => $amount, 'review' => 'Credit amount matched']);
    }
}
