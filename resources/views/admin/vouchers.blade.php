<x-admin-shell title="Voucher drafts">
    <p>No actual funds or external messages are issued. Isolated simulations use test codes only. Financial redemption is disabled. Amounts are INR minor units (paise).</p>
    @php($manage = auth()->user()->hasRole('super_admin') && auth()->user()->hasAdminPermission('finance.reconcile'))
    @php($finance = $simulation && auth()->user()->hasRole('finance_admin') && auth()->user()->hasAdminPermission('finance.reconcile'))
    <x-admin-filters>
        <x-slot:exports>
            @if(auth()->user()->hasAdminPermission('reports.view'))
            <button form="listing-filters" name="format" value="csv"><x-admin-icon name="download" /> Draft CSV</button>
            <button form="listing-filters" name="format" value="xlsx"><x-admin-icon name="download" /> Draft Excel</button>
            @endif
        </x-slot:exports>
        <x-slot:create>
            @if($manage)
            <a class="primary" href="{{ route('admin.vouchers.create') }}"><x-admin-icon name="plus" /> Create voucher draft</a>
            @endif
        </x-slot:create>
    <form id="listing-filters" class="my-4 flex flex-wrap items-end gap-3">
        <x-admin-size :chronological="true" />
        <label>Draft ID<input name="voucher" type="number" min="1" value="{{ request('voucher') }}"></label>
        <label>Draft state<select class="block rounded border p-3" name="state">
            <option value="">All</option>
            @foreach(['enabled','disabled'] as $state)
                <option value="{{ $state }}" @selected(request('state')===$state)>{{ ucfirst($state) }}</option>
            @endforeach
        </select></label>
        <label>Issue date from<input type="date" name="from" value="{{ request('from') }}"></label>
        <label>Through<input type="date" name="until" value="{{ request('until') }}"></label>
        <button>Apply Filters</button> <a class="underline" href="{{ request()->url() }}">Clear Filters</a>
    </form>
    </x-admin-filters>
    @if($summary)
        <section class="my-4 rounded border p-4">
            <h2>All synthetic liabilities today (paise)</h2>
            <p>Opening {{ $summary['opening'] }} / Change {{ $summary['change'] }} / Closing {{ $summary['closing'] }}</p>
            <p>Expected {{ $summary['expected'] }} / Difference {{ $summary['difference'] }} / Expired still held {{ $summary['expired'] }} / Reviews {{ $summary['reviews'] }}</p>
            <p>Simulation only. No accounting export or tax posting.</p>
        </section>
    @endif
    @foreach($totals as $total)
        <meter aria-label="Share of filtered drafts" value="{{ $total->drafts }}" max="{{ $totals->sum('drafts') }}"></meter>
        <p>{{ $total->synthetic ? 'Synthetic' : 'Unissued' }} drafts {{ $total->drafts }} / Face value {{ $total->face_total }} {{ $total->currency }} minor units</p>
    @endforeach
    <x-admin-table label="Draft" :headings="['Draft', 'Value', 'History and actions']">
        @forelse($vouchers as $row)
            <tr><td>
            <h2>Draft #{{ $row->id }} / ending {{ $row->suffix }} / {{ $row->enabled ? 'Enabled' : 'Disabled' }}</h2>
                <p>{{ $row->issue_on }} through {{ $row->expires_on ?? 'no expiry set' }}</p>
                </td><td>
                <p>Face value {{ $row->value_minor }} / Unused draft amount {{ $row->value_minor - $spent->get($row->id,0) }}</p>
                </td><td>
                <a class="underline" href="{{ route('admin.vouchers',['voucher'=>$row->id]) }}">Redemption history</a>
                @if($row->synthetic && $manage && auth()->user()->hasAdminPermission('roles.manage'))
                    @if(isset($previews[$row->id]))
                        <p>In-memory voucher test - {{ $previews[$row->id] }}</p>
                    @elseif($template && $row->enabled && !$spent->has($row->id))
                        <form method="post" action="{{ route('admin.vouchers.preview',$row->id) }}" class="grid gap-2">
                            @csrf
                            <input type="hidden" name="revision" value="{{ $row->revision }}">
                            <input type="hidden" name="template_id" value="{{ $template }}">
                            <label>Preview password<input type="password" name="current_password" autocomplete="current-password" required></label>
                            <button>Test voucher email #{{ $template }} in memory</button>
                        </form>
                    @endif
                @endif
                @php($allocation = $funding->get($row->id))
                @if($allocation)
                    <p>Simulation / {{ $allocation->cancelled_at ? 'Cancelled' : ($allocation->claimed_at ? 'Claimed' : 'Approved') }}</p>
                    <p>Marketplace liability (paise) {{ $allocation->cancelled_at ? 0 : $row->value_minor - $spent->get($row->id, 0) }} / Funding headroom {{ $allocation->amount_minor - $row->value_minor }}</p>
                @endif
                @if($finance && ($allocation ? !$allocation->cancelled_at && !$spent->has($row->id) : $row->revision === 1 && $row->expires_on >= today()->toDateString()))
                    <form method="post" class="my-3 flex flex-wrap items-end gap-3" action="{{ route('admin.vouchers.decide', [$row->id, $allocation ? 'cancel' : 'approve']) }}">
                        @csrf
                        @unless($allocation)
                            <label>Approved synthetic funding reference<input name="reference" required maxlength="36" autocomplete="off"></label>
                        @endunless
                        <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
                        <button>{{ $allocation ? 'Cancel unused simulation' : 'Approve synthetic voucher' }}</button>
                    </form>
                @endif
                @if($finance && $allocation?->claimed_at && !$allocation->cancelled_at && !$spent->has($row->id) && $row->expires_on >= today()->toDateString())
                    <form class="flex flex-wrap items-end gap-3" method="post" action="{{ route('admin.vouchers.decide', [$row->id,'recover']) }}">
                        @csrf
                        <input type="hidden" name="revision" value="{{ $row->revision }}">
                        <label>Recovery password<input type="password" required name="current_password" autocomplete="current-password"></label>
                        <button>Invalidate unused code and allow another reveal</button>
                    </form>
                @endif
                @if($entries->has($row->id))
                    <details class="my-3">
                        <summary>Simulation ledger</summary>
                        @foreach($entries[$row->id] as $entry)
                            <p class="break-all">#{{ $entry->id }} {{ $entry->kind }} / {{ $entry->created_at }} / Change {{ $entry->delta_minor }} / Funding #{{ $entry->funding_id }} {{ $entry->reason }}</p>
                            @if($entry->original_id)
                                <p>Linked entry #{{ $entry->original_id }}</p>
                            @endif
                            @if($entry->order_id)
                                <p>Order #{{ $entry->order_id }} / Voucher {{ $entry->amount_minor }} / Other {{ $entry->other_minor }}</p>
                                @if($finance && !$entries[$row->id]->contains('original_id', $entry->id))
                                    <form method="post" class="grid gap-2" action="{{ route('admin.vouchers.restore', $entry->id) }}">
                                        @csrf
                                        <label>Simulation scope<select name="scope" required><option value="">Select</option><option value="full">Full reversal</option><option value="partial">Partial return for review</option></select></label>
                                        <label>Finance password<input name="current_password" type="password" required autocomplete="current-password"></label>
                                        <button>Review or restore voucher component</button>
                                    </form>
                                @endif
                            @endif
                        @endforeach
                    </details>
                @endif
                @if($manage && !$allocation)
                    <form class="flex flex-wrap items-end gap-3" method="post" action="{{ route('admin.vouchers.save',$row->id) }}">
                        @csrf
                        <input type="hidden" name="revision" value="{{ $row->revision }}">
                        <input type="hidden" name="enabled" value="{{ $row->enabled ? 0 : 1 }}">
                        <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
                        <button>{{ $row->enabled ? 'Disable' : 'Enable' }} draft</button>
                    </form>
                @endif
            </td></tr>
        @empty
            <tr><td colspan="3"><p>No matching drafts.</p></td></tr>
        @endforelse
    </x-admin-table>
    <x-admin-pages :records="$vouchers" />
    @if($history)
        <x-admin-table label="Redemption" :headings="['Redemption', 'Amount and reference']">
        @forelse($history as $entry)
            <tr><td>
                <p>{{ $entry->created_at }}</p>
                </td><td>
                <p>Amount {{ $entry->amount_minor }} / Remaining {{ $entry->remaining_minor }}</p>
            </td></tr>
        @empty
            <tr><td colspan="2"><p>No redemptions recorded.</p></td></tr>
        @endforelse
    </x-admin-table>
        <x-admin-pages :records="$history" />
    @endif
</x-admin-shell>
