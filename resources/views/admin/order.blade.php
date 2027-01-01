<x-admin-shell :title="$record->order_number">
    <x-slot:breadcrumb>Operations / <a class="underline" href="{{ route('admin.orders') }}">Orders</a> / {{ $record->order_number }}</x-slot:breadcrumb>
    <x-slot:actions>
        <div class="admin-tools"><a href="{{ route('admin.orders') }}"><x-admin-icon name="back" /> Back to orders</a></div>
    </x-slot:actions>
    @php
        $stamp = static fn (?\DateTimeInterface $time): ?string => $time?->copy()->timezone('Asia/Kolkata')->format('d M Y, H:i T');
    @endphp
    <div class="grid min-w-0 gap-4 [overflow-wrap:anywhere]">
        @if($record->placed_at)<p>Placed {{ $stamp($record->placed_at) }}</p>@endif
        <dl class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            @foreach(['Customer'=>$record->user?->name ?? 'Guest', 'Order total'=>$record->currency.' '.$record->grand_total, 'Payment status'=>$record->payment_status,'Order status'=>$statusLabel] as $label=>$value)
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <dt class="text-sm text-slate-600">{{ $label }}</dt>
                    <dd @class(['mt-2 font-semibold','order-badge'=>str_ends_with($label,'status')])>{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
        <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,2fr)_minmax(17rem,1fr)]">
        <div class="grid min-w-0 gap-4">
        @foreach($record->sellerOrders as $group)
            <section class="grid min-w-0 gap-3 rounded-xl bg-white p-4">
            <h2 class="font-semibold">{{ $group->items->first()?->seller_name }} · {{ $group->seller_order_number }} · Seller #{{ $group->seller_account_id }} · {{ $group->status }}</h2>
            @if($canDocument)
                <form method="post" action="{{ route('admin.document',$record) }}">
                    @csrf
                    <input type="hidden" name="seller_order_id" value="{{ $group->id }}">
                    <button class="inline-flex items-center gap-2"><x-admin-icon name="download" /> Download seller invoice</button>
                </form>
            @endif
            <x-admin-table label="Items" :headings="['Product and variant', 'Quantity and totals']">
            @forelse($group->items as $item)
                <tr><td>
                @if($image = $item->thumbnailUrl())
                    <img class="mb-2 rounded-lg object-cover" loading="lazy" alt="" width="56" height="64" src="{{ $image }}">
                @endif
                @if($item->seller_sku)<small>SKU {{ $item->seller_sku }}</small>@endif
                <p>{{ $item->product_name }} · {{ $item->variant_name }}</p></td><td><p>{{ $item->quantity }} × {{ $item->unit_price }} · Line total {{ $item->line_total }}</p>
                @if(isset($item->tax_snapshot['discount'],$item->tax_snapshot['taxable_amount'],$item->tax_snapshot['cgst'],$item->tax_snapshot['sgst'],$item->tax_snapshot['utgst'],$item->tax_snapshot['igst']))
                    <p>Line discount {{ $item->tax_snapshot['discount'] }} · Taxable {{ $item->tax_snapshot['taxable_amount'] }}
                        @foreach(['cgst','sgst','utgst','igst'] as $component)
                            · {{ strtoupper($component) }} {{ $item->tax_snapshot[$component] }}
                        @endforeach
                    </p>
                @else
                    <p>Historical line tax or discount incomplete · review required</p>
                @endif
                @if($item->replacement)
                    <section class="my-3 rounded-lg border p-3 break-words">
                        <h4>{{ $item->replacement['label'] }} / {{ $item->replacement['quantity'] }} units</h4>
                        <p>Simulation #{{ $item->replacement['id'] }} / {{ $item->replacement['updated_at'] }}</p>
                        @if($item->replacement['reference'])
                            <p>Shipment reference {{ $item->replacement['reference'] }}</p>
                        @elseif($item->replacement['status'] === 'requested')
                            <form class="flex flex-wrap items-end gap-3" method="post" action="{{ route('admin.replacements.approve', $item->replacement['id']) }}">
                                @csrf
                                <label>Current password<input required type="password" autocomplete="current-password" name="current_password"></label>
                                <button>Approve replacement</button>
                            </form>
                        @endif
                    </section>
                @endif
                </td></tr>
            @empty
                <tr><td colspan="2">No items recorded.</td></tr>
            @endforelse
            </x-admin-table>
            @forelse($group->shipments as $shipment)
                <x-parcel-summary :shipment="$shipment">
                    @if($canDocument && in_array($group->status,['packed','shipped'],true) && in_array($shipment->status,['created','in_transit'],true) && !$shipment->delivered_at)
                        <details>
                            <summary>Correct tracking for parcel #{{ $shipment->id }}</summary>
                            <form class="grid gap-3 sm:grid-cols-2" method="post" action="{{ route('admin.orders.tracking', [$group,$shipment->id]) }}">
                                @csrf
                                <input type="hidden" name="previous_carrier" value="{{ $shipment->carrier_name }}">
                                <input type="hidden" name="previous_number" value="{{ $shipment->tracking_number }}">
                                <label>Carrier<input required maxlength="100" name="carrier_name" value="{{ $shipment->carrier_name }}"></label>
                                <label>New tracking number<input required maxlength="150" name="tracking_number" value="{{ $shipment->tracking_number }}"></label>
                                <button>Save parcel tracking</button>
                            </form>
                        </details>
                    @endif
                </x-parcel-summary>
            @empty
                <p>No parcel assigned.</p>
            @endforelse
            @if($canDocument && $group->status === 'cancellation_requested')
                <form method="post" action="{{ route('admin.cancellation', $group) }}" class="grid gap-3">
                    @csrf
                    <label>Cancellation decision
                        <select name="status" required>
                            <option value="">Choose a decision</option>
                            <option value="cancelled">Approve cancellation</option>
                            <option value="declined">Decline cancellation</option>
                        </select>
                    </label>
                    <label>Reason <input name="reason" required maxlength="500"></label>
                    <label>Current password <input name="current_password" type="password" autocomplete="current-password" required></label>
                    <button>Review cancellation</button>
                </form>
            @endif
            <x-admin-table label="Adjustments" :headings="['Case', 'Review and documents']">
            @forelse($adjustments->get($group->id,[]) as $case)
                <tr><td>
                <p>{{ $case->created_at }} · {{ $case->kind }} · {{ $case->status }} · {{ $record->currency }} {{ number_format($case->amount_minor / 100,2) }}</p>
                <p>Units restored for case #{{ $case->id }} · {{ $restored->get($case->id, 0) }}</p>
                </td><td>
                @if($canDocument)
                    @if($case->has_evidence)
                        <a href="{{ route('admin.case.evidence', $case->id) }}">Download evidence for case #{{ $case->id }}</a>
                    @endif
                    @php
                        $decisions = match ($case->status) {
                            'requested' => $case->kind === 'return' ? ['accepted', 'declined'] : [],
                            'accepted' => ['received'],
                            'received' => ['refund_pending', 'declined'],
                            'refund_pending' => ['approved', 'declined'],
                            'approved' => !$case->payment_intent_id && config('marketplace.cod.refunds') === 'manual' ? ['refunded'] : [],
                            default => [],
                        };
                    @endphp
                    @if($decisions)
                        <form method="post" action="{{ route('admin.case.decide', $case->id) }}" class="grid gap-3">
                            @csrf
                            <label>Case #{{ $case->id }} decision
                                <select name="status" required>
                                    <option value="">Choose a decision</option>
                                    @foreach($decisions as $decision)
                                        <option value="{{ $decision }}">{{ ucfirst(str_replace('_', ' ', $decision)) }}</option>
                                    @endforeach
                                </select>
                            </label>
                            @if(in_array('refund_pending', $decisions, true))
                                <label><input type="checkbox" name="restock" value="1"> Restore inspected units when requesting a refund</label>
                            @endif
                            @if(in_array('refunded', $decisions, true))
                                <label>Completed manual COD refund reference <input name="reference" required maxlength="100" pattern="[A-Za-z0-9_\-]+"></label>
                            @endif
                            <label>Reason <input name="reason" required maxlength="500"></label>
                            <label>Current password <input name="current_password" type="password" autocomplete="current-password" required></label>
                            <button>Record case decision</button>
                        </form>
                    @endif
                @endif
                @foreach($events->get($case->id,[]) as $event)
                    <p>Adjustment #{{ $case->id }} · {{ $event->created_at }} · {{ $event->status }}</p>
                @endforeach
                @if($canDocument && in_array($case->status,['adjusted','refunded'],true))
                    <form method="post" action="{{ route('admin.document',$record) }}">
                        @csrf
                        <input type="hidden" name="seller_order_id" value="{{ $group->id }}">
                        <input type="hidden" name="credit_id" value="{{ $case->id }}">
                        <button>Download credit note #{{ $case->id }}</button>
                    </form>
                @endif

                </td></tr>
            @empty
                <tr><td colspan="2">No adjustments recorded.</td></tr>
            @endforelse
            </x-admin-table>
            </section>
        @endforeach
        <section class="grid min-w-0 gap-3 rounded-xl bg-white p-4">
            <h2 class="font-semibold">Payment attempts · {{ $record->payment_method }}</h2>
            <x-admin-table label="Payment attempts" :headings="['Attempt', 'Provider and amount', 'Status and date']">
                @forelse($record->paymentIntents as $attempt)
                    <tr>
                        <td>Payment attempt #{{ $attempt->id }}
                            @if($canDocument)<p>{{ $attempt->attempt_id }}</p><p>{{ $attempt->provider_payment_id }}</p>@endif
                        </td>
                        <td>{{ $attempt->provider }} {{ $attempt->method }}<p>{{ $attempt->currency }} {{ $attempt->amount }}</p></td>
                        <td>{{ $attempt->status }}
                            @foreach(['created_at'=>'Created','authorized_at'=>'Authorized','captured_at'=>'Captured','failed_at'=>'Failed'] as $field=>$label)
                                @if($attempt->$field)<p>{{ $label }} {{ $stamp($attempt->$field) }}</p>@endif
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3">No payment attempts recorded.</td></tr>
                @endforelse
            </x-admin-table>
        </section>
        </div>
        <div class="grid min-w-0 gap-4">
        <section class="rounded-xl bg-white p-4">
            <h2 class="font-semibold">Recorded totals</h2>
            <dl>
                @foreach(['Subtotal'=>$record->subtotal,'Discount'=>$record->discount_total,'Shipping'=>$record->shipping_total,'GST included'=>$record->includedGst(),'Additional GST'=>$record->pricing_snapshot['exclusive_tax_total'] ?? null,'Total GST'=>$record->tax_total,'Grand total'=>$record->grand_total] as $label=>$amount)
                    @if($amount !== null)
                        <div class="flex justify-between gap-2 border-b border-slate-200 py-2"><dt>{{ $label }}</dt><dd>{{ $record->currency }} {{ $amount }}</dd></div>
                    @endif
                @endforeach
            </dl>
        </section>
        @if($canDocument)
            <section class="grid gap-2 rounded-xl bg-white p-4">
                <h2 class="font-semibold">Customer and delivery</h2>
                <p>{{ $record->pricing_snapshot['email'] ?? $record->guest_email ?? $record->user?->email }}</p>
                @foreach(['Shipping'=>$record->shipping_address_snapshot,'Billing'=>$record->billing_address_snapshot] as $label=>$address)
                    <h3 class="font-semibold">{{ $label }}</h3>
                    <p>{{ collect($address)->only(['recipient_name','mobile','address_line_1','address_line_2','landmark','city','state','state_code','postal_code','country_code'])->filter()->implode(', ') ?: 'Snapshot unavailable' }}</p>
                @endforeach
            </section>
        @endif
        <section class="rounded-xl bg-white p-4">
            <h2 class="font-semibold">Status history</h2>
            <ol class="mt-3 border-l-2 border-teal-700 pl-3">
                @forelse($record->histories->sortBy(['created_at','id']) as $change)
                    <li class="mb-3">
                        <small>{{ $stamp($change->created_at) }}</small>
                        <p>{{ $record->sellerOrders->find($change->seller_order_id)?->seller_order_number }} {{ $change->from_status }} → {{ $change->to_status }}</p>
                        @if($canDocument && $change->actor_id)<small>Actor #{{ $change->actor_id }}</small>@endif
                    </li>
                @empty
                    <li>No status changes recorded.</li>
                @endforelse
            </ol>
        </section>
        @isset($publishedNotes)
            <details class="rounded-xl bg-white p-4">
            <summary class="cursor-pointer font-semibold">Customer-visible notes</summary>
            @foreach($publishedNotes->get($record->id,[]) as $published)
                <p class="wrap-anywhere">Published {{ $published->created_at }} &middot; {{ $published->body }}</p>
            @endforeach
            @if($canDocument && $record->user_id && $record->user_id !== auth()->id())
                <details class="my-3 rounded border p-3">
                    <summary>Publish a customer-visible note</summary>
                    <form method="post" action="{{ route('admin.orders.publish',$record) }}" class="grid gap-3">
                        @csrf
                        <label>Message for {{ $record->order_number }}
                            <textarea class="block w-full rounded border p-2" name="body" maxlength="1000" required></textarea>
                        </label>
                        <label><input type="checkbox" name="publish" value="1" required> Show permanently in the customer's order details</label>
                        <button class="rounded bg-blue-800 p-2 text-white">Publish to customer</button>
                    </form>
                </details>
            @endif
            </details>
        @endisset
        @isset($notes)
            <x-admin-notes subject="order" :record="$record->id" :notes="$notes->get($record->id, [])" />
        @endisset
        </div>
        </div>
    </div>
</x-admin-shell>
