<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use JsonException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class InvoiceTaxReport
{
    public const COMPONENTS = ['cgst', 'sgst', 'utgst', 'igst'];

    private Collection $versions;

    private Collection $adjustments;

    public function __construct(private CreditNoteReview $credits) {}

    public function prepare(Collection $rows): void
    {
        $ids = $rows->pluck('id');
        $this->versions = DB::table('invoice_versions')->whereIn('seller_order_id', $ids)
            ->orderByDesc('version')->get()->groupBy('seller_order_id');
        $this->adjustments = DB::table('order_adjustments')->whereIn('seller_order_id', $ids)
            ->whereIn('status', ['adjusted', 'refunded'])->orderBy('id')
            ->get(['id', 'seller_order_id', 'lines', 'shipping_minor', 'amount_minor', 'status'])->groupBy('seller_order_id');
    }

    public static function columns(): array
    {
        $fields = [];
        foreach (['invoice', 'credit', 'net'] as $prefix) {
            foreach (['amount', ...self::COMPONENTS, 'tax'] as $key) {
                $fields[] = $prefix.'_'.$key.'_minor';
            }
        }

        return $fields;
    }

    public function __invoke(object $row): object
    {
        $empty = array_fill_keys(self::columns(), null);
        if (isset($row->currency) && $row->currency !== 'INR') {
            return (object) ((array) $row + $empty + ['review' => 'Review invoice currency']);
        }
        $documents = $this->versions->get($row->id, collect())->uniqueStrict('document_key')->keyBy('document_key');
        $original = $documents->pull('invoice-'.$row->id);
        if (! $original) {
            return (object) ((array) $row + $empty + ['review' => 'Review missing invoice']);
        }
        try {
            $invoice = $this->read($original, $row, 'GST invoice');
            $group = $invoice['groups'][0];
            $gross = $this->totals($group);
            $credited = array_fill_keys(array_keys($gross), 0);
            $prior = [];
            $shipping = false;
            foreach ($this->adjustments->get($row->id, []) as $case) {
                $version = $documents->pull('credit-'.$case->id);
                abort_unless($version && in_array($case->status, ['adjusted', 'refunded'], true), 409);
                $credit = $this->read($version, $row, 'Credit note');
                $expected = $this->credits->allocate($invoice, $case, $prior);
                abort_unless(($credit['original'] ?? null) === $original->number
                    && ($credit['original_date'] ?? null) === $invoice['issued']
                    && $credit['groups'] === $expected['groups'] && $credit['total'] === $expected['total'], 409);
                abort_if($shipping && $case->shipping_minor > 0, 409);
                $shipping = $shipping || $case->shipping_minor > 0;
                foreach ($credit['groups'][0]['rows'] as $id => $line) {
                    $prior[$id] = ($prior[$id] ?? 0) + $line['units'];
                }
                foreach ($this->totals($credit['groups'][0]) as $key => $amount) {
                    $credited[$key] += $amount;
                    abort_if($credited[$key] > $gross[$key], 409);
                }
            }
            abort_unless($documents->isEmpty(), 409);
            $values = [];
            foreach ($gross as $key => $amount) {
                $values['invoice_'.$key.'_minor'] = $amount;
                $values['credit_'.$key.'_minor'] = $credited[$key];
                $values['net_'.$key.'_minor'] = $amount - $credited[$key];
            }

            return (object) ((array) $row + $values + ['review' => 'Reconciled']);
        } catch (DecryptException|JsonException|\TypeError|\ArithmeticError|HttpException $error) {
            if ($error instanceof HttpException && $error->getStatusCode() !== 409) {
                throw $error;
            }

            return (object) ((array) $row + $empty + ['review' => 'Review invoice or credits']);
        }
    }

    private function read(object $version, object $row, string $type): array
    {
        $doc = json_decode(Crypt::decryptString($version->snapshot), true, flags: JSON_THROW_ON_ERROR);
        $group = $doc['groups'][0] ?? null;
        abort_unless($version->order_id === $row->order_id && ($doc['key'] ?? null) === $version->document_key
            && ($doc['number'] ?? null) === $version->number && ($doc['type'] ?? null) === $type
            && ($doc['order'] ?? null) === $row->order_number && ! empty($doc['issued'])
            && is_array($group) && count($doc['groups']) === 1 && ($group['number'] ?? null) === $row->seller_order_number
            && is_int($doc['total'] ?? null) && ($group['amount'] ?? null) === $doc['total'], 409);

        return $doc;
    }

    private function totals(array $group): array
    {
        abort_unless(is_array($group['rows'] ?? null) && $group['rows'] && is_int($group['shipping'] ?? null) && $group['shipping'] >= 0, 409);
        $result = array_fill_keys(self::COMPONENTS, 0);
        $lines = $group['rows'];
        if ($group['shipping']) {
            $lines[] = ['units' => 1, 'amount' => $group['shipping'], 'parts' => $group['freight'] ?? null];
        }
        $total = 0;
        foreach ($lines as $line) {
            abort_unless(is_int($line['units'] ?? null) && $line['units'] > 0 && is_int($line['amount'] ?? null) && $line['amount'] >= 0, 409);
            $total += $line['amount'];
            $tax = 0;
            foreach (self::COMPONENTS as $key) {
                $part = $line['parts'][$key] ?? null;
                abort_unless(is_int($part) && $part >= 0, 409);
                $result[$key] += $part;
                $tax += $part;
            }
            abort_if($tax > $line['amount'], 409);
        }
        abort_unless($total === $group['amount'], 409);

        return $result + ['amount' => $total, 'tax' => array_sum($result)];
    }
}
