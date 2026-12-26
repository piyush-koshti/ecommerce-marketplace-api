<?php

namespace App\Services;

final class FinancialTotals
{
    /** @var array<string,array<string,int|string>> */
    private array $groups = [];

    /** @param list<string> $fields */
    private function __construct(private array $fields, private ?string $group) {}

    public static function forReport(string $section): ?self
    {
        return match ($section) {
            'reconciliation' => new self(['amount_minor', 'commission_minor', 'net_minor'], 'reconciliation'),
            'settlement-eligibility' => new self(['net_minor'], null),
            'earned-commissions','sales','commissions-earned','ledger' => new self(['amount_minor', 'commission_minor', 'net_minor'], null),
            'settlements','settlement-batches' => new self(['net_minor'], 'status'),
            'payouts','adjustments','refunds' => new self(['amount_minor'], 'status'),
            'transactions' => new self(['amount_minor'], 'transaction_type'),
            'payments','discrepancies' => new self(['amount_minor', 'refunded_minor'], 'reconciliation'),
            'invoice-gst' => new self(InvoiceTaxReport::columns(), null),
            default => null
        };
    }

    public function add(object $row): void
    {
        $currency = $row->currency ?? 'INR';
        $label = $this->group ? $row->{$this->group} : 'All';
        if ($this->group === 'transaction_type') {
            $label .= ' / '.$row->status;
        }
        $key = $currency.' / '.$label;
        $this->groups[$key] ??= ['currency' => $currency, 'group' => $label, 'included' => 0, 'excluded' => 0] + array_fill_keys($this->fields, 0);
        $total = &$this->groups[$key];
        foreach ($this->fields as $field) {
            if (! isset($row->$field)) {
                $total['excluded']++;

                return;
            }
        }
        $total['included']++;
        foreach ($this->fields as $field) {
            $total[$field] += (int) $row->$field;
        }
    }

    /** @return list<array<string,int|string>> */
    public function rows(): array
    {
        ksort($this->groups);

        return array_values($this->groups);
    }

    /** @param list<string> $columns
     * @return \Generator<int,list<int|string>>
     */
    public function footers(array $columns): \Generator
    {
        foreach ($this->rows() as $total) {
            $label = "Total {$total['currency']} / {$total['group']} ({$total['included']} included, {$total['excluded']} excluded)";
            yield [$label, ...array_map(fn (string $key): int|string => ! $total['included'] && in_array($key, $this->fields, true) ? '' : ($total[$key] ?? ''), array_slice($columns, 1))];
        }
    }
}
