<x-admin-shell title="Marketing">
    <a class="underline" href="{{ route('admin.campaigns') }}">Campaign drafts</a>
    <section class="grid gap-4 rounded-xl bg-white p-5">
        <h2 class="font-semibold">Current email audience ({{ $subscribers->total() }})</h2>
        <p>Active, verified customer accounts with both email and marketing enabled. Preferences can change before delivery. This report sends no messages.</p>
        @if(auth()->user()->hasAdminPermission('audit_logs.view'))
            <a class="underline" href="{{ route('admin.activity', ['module' => 'marketing.consent']) }}">Customer consent changes</a>
            <p>Only changes recorded since tracking began are available. Administrative suppressions are logged separately.</p>
        @endif
    <x-admin-filters>
        <x-slot:exports>
            @foreach(['csv'=>'CSV','xlsx'=>'Excel'] as $format=>$label)
            <a href="{{ route('admin.marketing', [...request()->only('from','until'),'outcomes'=>$format]) }}"><x-admin-icon name="download" /> Email outcomes {{ $label }}</a>
            @endforeach
        </x-slot:exports>
        <form class="flex flex-wrap items-end gap-3">
        <x-admin-size :chronological="true" :reset="true" />
            <label>Audience group<select name="group" class="block rounded border p-2">
                <option value="">All customers</option>
                @foreach($groups as $group)
                    <option value="{{ $group->id }}" @selected(request('group') == $group->id)>{{ $group->name }}</option>
                @endforeach
            </select></label>
            <label>Delivery records from<input type="date" name="from" value="{{ request('from') }}"></label>
            <label>Through<input type="date" name="until" value="{{ request('until') }}"></label>
            <label>Cart inactivity before<input type="date" name="inactive_before" max="{{ today()->toDateString() }}" value="{{ request('inactive_before') }}"></label>
            <button>Apply filters</button>
        </form>
    </x-admin-filters>
        <h2 class="font-semibold">Potentially abandoned carts</h2>
        <p>Choose a cutoff to review active nonempty carts in this audience. Recorded cart, current item and checkout updates must predate that day in {{ config('app.timezone') }}. Open checkout sessions are excluded. This does not establish abandonment or send reminders.</p>
        @if($carts)
            <p>Matching carts {{ $carts->total() }}</p>
            <x-admin-table label="Matching carts" :headings="['Cart','Customer','Units','Latest item update']">
            @forelse($carts as $cart)
                <tr><td>Cart #{{ $cart->id }}</td><td>Customer #{{ $cart->user_id }}</td><td>Units {{ $cart->items_sum_quantity }}</td><td>{{ $cart->items_max_updated_at }}</td></tr>
            @empty
                <tr><td colspan="4">No matching carts.</td></tr>
            @endforelse
            </x-admin-table>
            <x-admin-pages :records="$carts" />
        @endif
        @foreach(['suppress'=>$subscribers,'release'=>$suppressed] as $mode=>$accounts)
        @if($mode==='release')
            <h2 class="font-semibold">Suppressed accounts across all groups</h2>
            <p>Releasing a suppression leaves marketing disabled until the customer opts in again.</p>
        @endif
        <x-admin-table label="Subscriber" :headings="['Subscriber', 'Actions']">
        @forelse($accounts as $subscriber)
            <tr><td>
                <p>Customer #{{ $subscriber->id }} &middot; Preferences updated {{ $subscriber->preference_updated_at ?? $subscriber->marketing_suppressed_at }}</p>
                </td><td>
                <details>
                    <summary>{{ ucfirst($mode) }} marketing for #{{ $subscriber->id }}</summary>
                    <form method="post" action="{{ route('admin.marketing.suppression',$subscriber->id) }}">
                        @csrf
                        <input type="hidden" name="mode" value="{{ $mode }}">
                        <label>Current password<input required type="password" name="current_password" autocomplete="current-password"></label>
                        <button>{{ ucfirst($mode) }} marketing</button>
                    </form>
                </details>
            </td></tr>
        @empty
            <tr><td colspan="2"><p>{{ $mode==='suppress' ? 'No matching subscribers.' : 'No suppressed accounts.' }}</p></td></tr>
        @endforelse
    </x-admin-table>
        <x-admin-pages :records="$accounts" />
        @endforeach
    </section>
    <section class="mt-4 rounded-xl bg-white p-5">
        <h2 class="font-semibold">Marketing email records across all groups</h2>
        <p>Grouped by current delivery status and filtered by creation date in {{ config('app.timezone') }}. Historical group membership is unavailable.</p>
        <x-admin-table label="Share" :headings="['Share', 'Results']">
        @forelse($outcomes as $row)
            <tr><td>
                <p><meter aria-label="Share of email records" value="{{ $row->total }}" max="{{ $outcomes->sum('total') }}"></meter></p>
                </td><td>
                <p> {{ $row->status }} &middot; {{ $row->total }}</p>
            </td></tr>
        @empty
            <tr><td colspan="2"><p>No marketing email records for these dates.</p></td></tr>
        @endforelse
    </x-admin-table>
    </section>
</x-admin-shell>
