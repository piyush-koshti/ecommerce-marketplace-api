<x-admin-shell :title="'Order '.$record->order_number">
    <a class="underline" href="{{ route('admin.orders') }}">All orders</a>
    <div class="my-4 grid min-w-0 gap-4 rounded-xl bg-white p-5 [overflow-wrap:anywhere]">
        <h2 class="font-semibold">Order summary</h2>
        <p>{{ $record->user?->name ?? 'Guest' }} @if($canDocument) {{ $record->user?->email ?? $record->guest_email }} @endif</p>
        <p>Status {{ $statusLabel }}</p>
        <h2 class="font-semibold">Recorded totals and payments</h2>
        <p>{{ $record->created_at }} · {{ $record->payment_method }} · {{ $record->payment_status }}</p>
        <p>Subtotal {{ $record->subtotal }} · Discount {{ $record->discount_total }} · Tax {{ $record->tax_total }} · Shipping {{ $record->shipping_total }}</p>
        <strong>Order total {{ $record->currency }} {{ $record->grand_total }}</strong>
        <x-admin-table label="Payment attempts" :headings="['Attempt', 'Provider', 'Status and date']">
        @forelse($record->paymentIntents as $attempt)
            <tr><td>
            <p>Payment attempt #{{ $attempt->id }}</p></td><td><p>{{ $attempt->provider }}</p></td><td><p>{{ $attempt->status }} · {{ $attempt->created_at }}</p>
            </td></tr>
        @empty
            <tr><td colspan="3">No payment attempts recorded.</td></tr>
        @endforelse
        </x-admin-table>
        @if($canDocument)
            @foreach(['Shipping'=>$record->shipping_address_snapshot,'Billing'=>$record->billing_address_snapshot] as $label=>$address)
                <p>{{ $label }} · {{ collect($address)->only(['address_line_1','address_line_2','city','state','postal_code','country_code'])->filter()->implode(', ') ?: 'Snapshot unavailable' }}</p>
            @endforeach
        @endif
        @foreach($record->sellerOrders as $group)
            <h2 class="font-semibold">{{ $group->seller_order_number }} · Seller #{{ $group->seller_account_id }} · {{ $group->status }}</h2>
            @if($canDocument)
                <form method="post" action="{{ route('admin.document',$record) }}">
                    @csrf
                    <input type="hidden" name="seller_order_id" value="{{ $group->id }}">
                    <button>Download seller invoice</button>
                </form>
            @endif
            <x-admin-table label="Items" :headings="['Product and variant', 'Quantity and totals']">
            @forelse($group->items as $item)
                <tr><td>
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
        @endforeach
        <h2 class="font-semibold">Status history</h2>
        <x-admin-table label="Status changes" :headings="['Order and date', 'Transition']">
        @forelse($record->histories as $change)
            <tr><td>
            <p>{{ $record->sellerOrders->find($change->seller_order_id)?->seller_order_number }} {{ $change->created_at }}</p></td><td><p>{{ $change->from_status }} → {{ $change->to_status }}</p>
            </td></tr>
        @empty
            <tr><td colspan="2">No status changes recorded.</td></tr>
        @endforelse
        </x-admin-table>
        @isset($publishedNotes)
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
        @endisset
        @isset($notes)
            <x-admin-notes subject="order" :record="$record->id" :notes="$notes->get($record->id, [])" />
        @endisset
    </div>
</x-admin-shell>
