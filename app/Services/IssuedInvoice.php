<?php

namespace App\Services;

use App\Models\Order;
use App\Models\SellerOrder;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class IssuedInvoice
{
    public function render(array $document): string
    {
        $options = new Options;
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $pdf = new Dompdf($options);
        $pdf->setPaper('A4');
        $pdf->loadHtml(view('storefront.account.invoice', ['doc' => $document])->render(), 'UTF-8');
        $pdf->render();

        return $pdf->output();
    }

    public function bytes(Order $order, SellerOrder $group, string $number): string
    {
        $key = 'invoice-'.$group->id;
        $version = DB::table('invoice_versions')->where('document_key', $key)->where('order_id', $order->id)
            ->where('seller_order_id', $group->id)->latest('version')->firstOrFail();
        abort_unless($version->number === $number && $group->order_id === $order->id, 409);
        $doc = json_decode(Crypt::decryptString($version->snapshot), true, flags: JSON_THROW_ON_ERROR);
        abort_unless($doc['type'] === 'GST invoice' && $doc['number'] === $number && $doc['order'] === $order->order_number
            && $doc['key'] === $key && count($doc['groups']) === 1 && $doc['groups'][0]['number'] === $group->seller_order_number, 409);

        return $this->render($doc);
    }
}
