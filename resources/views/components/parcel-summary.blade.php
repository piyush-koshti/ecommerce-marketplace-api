@props(['shipment'])
<div class="my-3 rounded-lg border p-3 [overflow-wrap:anywhere]">
    <p><strong>Parcel #{{ $shipment->id }}</strong> / {{ str_replace('_', ' ', $shipment->status) }}</p>
    <p>{{ $shipment->carrier_name }} / {{ $shipment->tracking_number ?? 'Tracking pending' }}</p>
    @if($shipment->items->isNotEmpty())
        <p>Units {{ $shipment->items->sum('quantity') }}</p>
    @endif
    @foreach(['shipped_at'=>'Dispatched','delivered_at'=>'Delivered'] as $field=>$label)
        @if($shipment->$field)
            <p>{{ $label }} <time datetime="{{ $shipment->$field->toAtomString() }}">{{ $shipment->$field->format('d M Y H:i T') }}</time></p>
        @endif
    @endforeach
    @if($shipment->tracking_url)
        <a class="underline" rel="noreferrer noopener" href="{{ $shipment->tracking_url }}">Track with courier</a>
    @endif
    {{ $slot }}
</div>
