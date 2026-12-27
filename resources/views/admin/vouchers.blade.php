<x-admin-shell title="Voucher drafts">
    <p>No actual funds or external messages are issued. Isolated simulations use test codes only. Financial redemption is disabled. Amounts are INR minor units (paise).</p>
    @php($manage = auth()->user()->hasRole('super_admin') && auth()->user()->hasAdminPermission('finance.reconcile'))
    @php($finance = $simulation && auth()->user()->hasRole('finance_admin') && auth()->user()->hasAdminPermission('finance.reconcile'))
    @if($manage)
        <details class="my-4 rounded-xl bg-white p-5">
            <summary>Create voucher draft</summary>
            <form class="grid gap-4 sm:grid-cols-2" method="post" action="{{ route('admin.vouchers.save') }}">
                @csrf
                <input type="hidden" name="request_key" value="{{ Str::uuid() }}">
                <input type="hidden" name="currency" value="INR">
                <label>Recipient email<input type="email" maxlength="254" name="recipient" required></label>
                <label>Value in paise<input type="number" min="1" max="999999999999" name="value_minor" required></label>
                <label>Planned issue date<input type="date" name="issue_on" required></label>
                <label>Expiry date (optional)<input type="date" name="expires_on"></label>
                <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
                <button>Save draft</button>
            </form>
        </details>
    @endif
    <form class="my-4 flex flex-wrap items-end gap-3">
        <label>Draft ID<input name="voucher" type="number" min="1" value="{{ request('voucher') }}"></label>
        <label>Draft state<select class="block rounded border p-3" name="state">
            <option value="">All</option>
            @foreach(['enabled','disabled'] as $state)
                <option value="{{ $state }}" @selected(request('state')===$state)>{{ ucfirst($state) }}</option>
            @endforeach
        </select></label>
        <label>Issue date from<input type="date" name="from" value="{{ request('from') }}"></label>
        <label>Through<input type="date" name="until" value="{{ request('until') }}"></label>
        <button>Filter drafts</button>
        @if(auth()->user()->hasAdminPermission('reports.view'))
            <button name="format" value="csv">Draft CSV</button>
            <button name="format" value="xlsx">Draft Excel</button>
        @endif
    </form>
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
    @forelse($vouchers as $row)
        <article class="mb-4 rounded-lg bg-white p-4">
            <h2>Draft #{{ $row->id }} / ending {{ $row->suffix }} / {{ $row->enabled ? 'Enabled' : 'Disabled' }}</h2>
            <p>{{ $row->issue_on }} through {{ $row->expires_on ?? 'no expiry set' }}</p>
            <p>Face value {{ $row->value_minor }} / Unused draft amount {{ $row->value_minor - $spent->get($row->id,0) }}</p>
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
        </article>
    @empty
        <p>No matching drafts.</p>
    @endforelse
    {{ $vouchers->links() }}
    @if($history)
        @forelse($history as $entry)
            <p>{{ $entry->created_at }} / Amount {{ $entry->amount_minor }} / Remaining {{ $entry->remaining_minor }}</p>
        @empty
            <p>No redemptions recorded.</p>
        @endforelse
        {{ $history->links() }}
    @endif
</x-admin-shell>
