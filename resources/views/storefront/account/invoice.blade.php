<!doctype html>
<html lang="en"><head><meta charset="utf-8">
<title>{{ $doc['number'] }}</title>
<style>
@page {margin:36pt;}
body{font:9pt "DejaVu Sans",sans-serif;color:#17283a}
h1{font-size:22pt;color:#154f56;margin:0 0 4pt}
h2{font-size:12pt;margin:12pt 0 2pt}
header{border-top:5pt solid #126364;padding-top:15pt}
aside{float:right;text-align:right}
table{border-collapse:collapse;width:100%;margin:12pt 0}
th{background:#164e54;color:white;font-weight:normal}
td,th{text-align:right;padding:5pt 3pt;border-bottom:1pt solid #dae3e8;font-size:8pt}
td:first-child,th:first-child{text-align:left;width:28%;word-wrap:break-word}
small{color:#45596d}
tr{page-break-inside:avoid}
.total{text-align:right;font-size:14pt;background:#ecf5f4;padding:12pt}
</style></head>
<body>
@php($money = fn(int $value): string => \App\Services\Checkout\CheckoutPricing::decimal($value))
<header>
<aside>{{ $doc['number'] }}<br>Issued {{ $doc['issued'] }}<br>INR</aside>
<h1>{{ $doc['type'] }}</h1>
Order {{ $doc['order'] }} · {{ $doc['placed'] }}
@isset($doc['original'])<br>Against invoice {{ $doc['original'] }} {{ $doc['original_date'] ?? '' }}@endisset
</header>
<h2>Bill to</h2>
{{ $doc['address']['recipient_name'] }}<br>
{{ implode(', ', array_filter([$doc['address']['address_line_1'], $doc['address']['address_line_2'] ?? null, $doc['address']['city'], $doc['address']['state'], $doc['address']['postal_code']])) }}
@foreach($doc['groups'] as $group)
<h2>{{ $group['seller'] }}</h2>
@if(!empty($group['seller_address'])) {{ $group['seller_address'] }}<br>
@elseif($doc['type']!=='Consolidated order summary') <strong>Review required · registered address missing from the order snapshot</strong><br>@endif
{{ $group['number'] }} @if($group['gstin']) · GSTIN {{ $group['gstin'] }} @endif
<table>
<thead><tr><th>Item / HSN</th><th>Qty</th><th>Unit</th><th>Discount</th><th>CGST</th><th>SGST</th><th>UTGST</th><th>IGST</th><th>Total</th></tr></thead>
<tbody>
@foreach($group['rows'] as $line)
<tr><td>{{ $line['name'] }}<br><small>{{ $line['hsn'] }} · {{ $line['rate'] }}% {{ $line['mode'] }}</small></td>
<td>{{ $line['units'] }}</td><td>{{ $money($line['unit']) }}</td>
@foreach(['discount','cgst','sgst','utgst','igst'] as $part)<td>{{ $money($line['parts'][$part]) }}</td>@endforeach
<td>{{ $money($line['amount']) }}</td></tr>
@endforeach
@if($group['freight'])
<tr><td>Shipping @if(isset($group['shipping_rate'])){{ $group['shipping_rate'] }}%@endif</td><td colspan="3"></td>
@foreach(['cgst','sgst','utgst','igst'] as $part)<td>{{ $money($group['freight'][$part]) }}</td>@endforeach
<td>{{ $money($group['shipping']) }}</td></tr>
@endif
<tr><td colspan="8">Seller total</td><td>{{ $money($group['amount']) }}</td></tr>
</tbody></table>
@endforeach
<div class="total">{{ $doc['type']==='Credit note' ? 'Credit' : 'Total' }} INR {{ $money($doc['total']) }}</div>
<p><small>Amounts reflect the original checkout. Adjustments are recorded separately. This document does not confirm a funds transfer.</small></p>
</body></html>
