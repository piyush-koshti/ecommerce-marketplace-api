<?php

namespace App\Http\Controllers\Api\V1\Orders;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SellerOrder;
use App\Services\Checkout\CheckoutPricing;
use App\Services\Checkout\HistoricalPricing;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function download(Request $request, Order $order, HistoricalPricing $pricing): Response
    {
        $data = $request->validate(['seller_order_id' => ['sometimes', 'integer', 'min:1'], 'credit_id' => ['sometimes', 'integer', 'min:1']]);
        $group = isset($data['seller_order_id']) ? $order->sellerOrders()->findOrFail($data['seller_order_id']) : null;
        $user = $request->user();
        if ($order->user_id !== $user->id && ! $user->hasRole('super_admin') && ! $user->hasRole('operations_admin')) {
            abort_unless($group && $user->hasVerifiedEmail() && $user->sellerAccounts()->where('seller_accounts.id', $group->seller_account_id)->where('seller_accounts.status', 'approved')
                ->wherePivot('status', 'active')->wherePivot('membership_role', 'owner')->exists(), 404);
        }
        abort_if(isset($data['credit_id']) && ! $group, 422);
        $document = DB::transaction(function () use ($order, $group, $pricing, $data): array {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            abort_unless($locked->placed_at && $locked->histories()->where('to_status', 'confirmed')->exists(), 409, 'Confirmation is required.');
            $key = $group ? 'invoice-'.$group->id : 'summary-'.$order->id;
            $base = $this->version($key, $locked, $group, fn (): array => $this->snapshot($locked, $group, $pricing));
            if (! isset($data['credit_id'])) {
                return $base;
            }
            $adjustment = DB::table('order_adjustments')->where('seller_order_id', $group->id)
                ->whereIn('status', ['adjusted', 'refunded'])->find($data['credit_id']);
            abort_unless($adjustment, 404);

            return $this->version('credit-'.$adjustment->id, $locked, $group, fn (): array => $this->credit($base, $adjustment));
        }, 3);

        $options = new Options;
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $pdf = new Dompdf($options);
        $pdf->setPaper('A4');
        $pdf->loadHtml(view('storefront.account.invoice', ['doc' => $document])->render(), 'UTF-8');
        $pdf->render();

        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$document['number'].'.pdf"', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function version(string $key, Order $order, ?SellerOrder $group, callable $create): array
    {
        $version = DB::table('invoice_versions')->where('document_key', $key)->orderByDesc('version')->first();
        if ($version) {
            $document = json_decode(Crypt::decryptString($version->snapshot), true, flags: JSON_THROW_ON_ERROR);
            abort_unless((int) $version->order_id === (int) $order->id && $version->seller_order_id === $group?->id, 409);
            abort_unless($document['key'] === $key && $document['order'] === $order->order_number && $document['number'] === $version->number, 409);

            return $document;
        }
        $document = $create();
        $prefix = match ($document['type']) {
            'Credit note' => 'CN','GST invoice' => 'IN',default => 'OS'
        };
        $date = now('Asia/Kolkata');
        $year = $date->month < 4 ? $date->year - 1 : $date->year;
        $series = $prefix.substr((string) $year, -2).substr((string) ($year + 1), -2);
        DB::table('invoice_sequences')->insertOrIgnore(['series' => $series, 'last_number' => 0]);
        $serial = DB::table('invoice_sequences')->where('series', $series)->lockForUpdate()->value('last_number') + 1;
        DB::table('invoice_sequences')->where('series', $series)->update(['last_number' => $serial]);
        $document['key'] = $key;
        $document['number'] = $series.'-'.str_pad((string) $serial, 8, '0', STR_PAD_LEFT);
        $document['issued'] = $date->toDateString();
        DB::table('invoice_versions')->insert(['document_key' => $key, 'number' => $document['number'], 'version' => 1,
            'order_id' => $order->id, 'seller_order_id' => $group?->id, 'snapshot' => Crypt::encryptString(json_encode($document, JSON_THROW_ON_ERROR)), 'created_at' => now()]);

        return $document;
    }

    private function snapshot(Order $order, ?SellerOrder $selected, HistoricalPricing $pricing): array
    {
        $prices = $pricing->groups($order);
        $snapshot = $order->pricing_snapshot;
        $lines = collect($snapshot['lines'])->keyBy('offer_id');
        $address = $order->billing_address_snapshot;
        foreach (['recipient_name', 'address_line_1', 'city', 'state', 'postal_code'] as $field) {
            abort_if(blank($address[$field] ?? null), 409, 'Billing information requires review.');
        }
        $doc = ['type' => $selected ? 'GST invoice' : 'Consolidated order summary', 'order' => $order->order_number,
            'placed' => $order->placed_at->toDateString(), 'address' => $address, 'groups' => [], 'total' => 0];
        foreach ($order->sellerOrders as $group) {
            if ($selected && ! $selected->is($group)) {
                continue;
            }
            $price = $prices[$group->id];
            $rows = [];
            $profile = null;
            foreach ($group->items as $item) {
                $line = $lines[$item->seller_offer_id];
                if ($selected) {
                    foreach (['seller_gst.gstin', 'seller_gst.legal_name', 'tax_rule.hsn', 'tax_rule.rate', 'tax_rule.mode'] as $field) {
                        abort_if(blank(data_get($line, $field)), 409, 'GST details require review. Contact support.');
                    }
                    abort_if($profile && $profile != $line['seller_gst'], 409, 'Seller registration requires review.');
                    abort_if($item->tax_snapshot !== null && $item->tax_snapshot != $line, 409, 'Conflicting tax records require review.');
                }
                $profile = $line['seller_gst'] ?? null;
                $rows[$item->id] = ['name' => trim($item->product_name.' '.$item->variant_name), 'units' => $item->quantity,
                    'unit' => CheckoutPricing::minor((string) $item->unit_price), 'hsn' => $line['tax_rule']['hsn'] ?? null,
                    'rate' => $line['tax_rule']['rate'] ?? null, 'mode' => $line['tax_rule']['mode'] ?? null, 'amount' => $price['items'][$item->id],
                    'parts' => $this->parts($line)];
            }
            $delivery = $snapshot['deliveries'][$group->seller_account_id];
            $doc['groups'][] = ['number' => $group->seller_order_number, 'seller' => $profile['legal_name'] ?? $group->items->first()->seller_name,
                'seller_address' => $profile['address'] ?? null,
                'gstin' => $profile['gstin'] ?? null, 'rows' => $rows, 'shipping' => $price['shipping'], 'freight' => $this->parts($delivery),
                'shipping_rate' => $delivery['settings']['gst_rate'] ?? null, 'amount' => $price['amount']];
            $doc['total'] += $price['amount'];
        }

        return $doc;
    }

    private function parts(array $line): array
    {
        $parts = [];
        foreach (['discount', 'cgst', 'sgst', 'utgst', 'igst'] as $field) {
            if (isset($line[$field])) {
                $parts[$field] = CheckoutPricing::minor($line[$field]);
            }
        }

        return $parts;
    }

    private function credit(array $doc, object $adjustment): array
    {
        $doc['type'] = 'Credit note';
        $doc['original'] = $doc['number'];
        $doc['original_date'] = $doc['issued'];
        $group = $doc['groups'][0];
        $prior = [];
        foreach (DB::table('order_adjustments')->where('seller_order_id', $adjustment->seller_order_id)->where('id', '<', $adjustment->id)->whereNotIn('status', ['declined', 'requested'])->pluck('lines') as $json) {
            foreach (json_decode($json, true) as $id => $line) {
                $prior[$id] = ($prior[$id] ?? 0) + $line['quantity'];
            }
        }
        $rows = [];
        $total = $adjustment->shipping_minor;
        foreach (json_decode($adjustment->lines, true) as $id => $line) {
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
}
