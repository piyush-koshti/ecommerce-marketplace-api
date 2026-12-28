<x-admin-shell title="Marketing">
    <a class="underline" href="{{ route('admin.campaigns') }}">Campaign drafts</a>
    <section class="grid gap-4 rounded-xl bg-white p-5">
        <h2 class="font-semibold">Current email audience ({{ $subscribers->total() }})</h2>
        <p>Active, verified customer accounts with both email and marketing enabled. Preferences can change before delivery. This report sends no messages.</p>
        @if(auth()->user()->hasAdminPermission('audit_logs.view'))
            <a class="underline" href="{{ route('admin.activity', ['module' => 'marketing.consent']) }}">Customer consent changes</a>
            <p>Only changes recorded since tracking began are available. Administrative suppressions are logged separately.</p>
        @endif
        <form class="flex flex-wrap items-end gap-3">
        <x-admin-size :reset="true" />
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
        <h2 class="font-semibold">Potentially abandoned carts</h2>
        <p>Choose a cutoff to review active nonempty carts in this audience. Recorded cart, current item and checkout updates must predate that day in {{ config('app.timezone') }}. Open checkout sessions are excluded. This does not establish abandonment or send reminders.</p>
        @if($carts)
            <p>Matching carts {{ $carts->total() }}</p>
            @foreach($carts as $cart)
                <p>Cart #{{ $cart->id }} / Customer #{{ $cart->user_id }} / Units {{ $cart->items_sum_quantity }} / Latest item update {{ $cart->items_max_updated_at }}</p>
            @endforeach
            <x-admin-pages :records="$carts" />
        @endif
        @foreach(['suppress'=>$subscribers,'release'=>$suppressed] as $mode=>$accounts)
        @if($mode==='release')
            <h2 class="font-semibold">Suppressed accounts across all groups</h2>
            <p>Releasing a suppression leaves marketing disabled until the customer opts in again.</p>
        @endif
        @forelse($accounts as $subscriber)
            <p>Customer #{{ $subscriber->id }} &middot; Preferences updated {{ $subscriber->preference_updated_at ?? $subscriber->marketing_suppressed_at }}</p>
            <details>
                <summary>{{ ucfirst($mode) }} marketing for #{{ $subscriber->id }}</summary>
                <form method="post" action="{{ route('admin.marketing.suppression',$subscriber->id) }}">
                    @csrf
                    <input type="hidden" name="mode" value="{{ $mode }}">
                    <label>Current password<input required type="password" name="current_password" autocomplete="current-password"></label>
                    <button>{{ ucfirst($mode) }} marketing</button>
                </form>
            </details>
        @empty
            <p>{{ $mode==='suppress' ? 'No matching subscribers.' : 'No suppressed accounts.' }}</p>
        @endforelse
        <x-admin-pages :records="$accounts" />
        @endforeach
    </section>
    <section class="mt-4 rounded-xl bg-white p-5">
        <h2 class="font-semibold">Marketing email records across all groups</h2>
        <p>Grouped by current delivery status and filtered by creation date in {{ config('app.timezone') }}. Historical group membership is unavailable.</p>
        @foreach(['csv'=>'CSV','xlsx'=>'Excel'] as $format=>$label)
            <a class="mr-3 underline" href="{{ route('admin.marketing', [...request()->only('from','until'),'outcomes'=>$format]) }}">Email outcomes {{ $label }}</a>
        @endforeach
        @forelse($outcomes as $row)
            <p><meter aria-label="Share of email records" value="{{ $row->total }}" max="{{ $outcomes->sum('total') }}"></meter> {{ $row->status }} &middot; {{ $row->total }}</p>
        @empty
            <p>No marketing email records for these dates.</p>
        @endforelse
    </section>
</x-admin-shell>
