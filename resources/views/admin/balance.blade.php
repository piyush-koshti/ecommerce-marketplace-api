<x-admin-shell title="Seller balance">
    <x-admin-filters>
        <form class="grid gap-4">
            <x-admin-size :chronological="true" :reset="true" />
            <button>Apply filters</button>
        </form>
    </x-admin-filters>
    <h2 class="mb-5 text-xl font-semibold">{{ $seller->legal_business_name }}</h2>
    <a class="mb-4 inline-block underline" href="{{ route('admin.settlements',$seller) }}">Settlement statements</a>
    <a class="ml-3 underline" href="{{ route('admin.finance', ['section'=>'ledger','seller_account_id'=>$seller->id]) }}">Seller ledger</a>
    <section class="mb-5 grid gap-4 rounded-xl bg-white p-6">
        @if($balance['exceptions'])
            <p role="alert">Balance withheld for reconciliation. {{ $balance['exceptions'] }} exceptions.</p>
            @foreach($issues as $issue)
                <p>{{ $issue['order'] }} · {{ $issue['reason'] }}</p>
            @endforeach
        @else
            <p>Seller orders pending settlement eligibility · {{ $balance['pending_orders'] }}</p>
            <p class="text-sm text-slate-600">Eligibility uses the final delivery date, recorded hold period, open adjustments and payment reconciliation. Payout reservations reduce the available balance.</p>
            @foreach(['commission'=>'Net commission','available'=>'Available after reservations','pending'=>'Pending eligibility','reserved'=>'Requested or approved payouts'] as $key=>$label)
                <p>{{ $label }} · INR {{ number_format($balance[$key] / 100, 2) }}</p>
            @endforeach
        @endif
    </section>
    @if($payouts)
        <h2 class="mb-3 text-xl font-semibold">Account statement</h2>
        <p>Amounts in paise. Refunded reversals are included in total reversals. Settlements do not reduce earnings. Unreserved earnings include pending orders.</p>
        <form class="admin-tools" method="get" action="{{ route('admin.balance.statement',$seller) }}">
            <label>From<input required type="date" name="from" value="{{ today()->startOfMonth()->toDateString() }}"></label>
            <label>Through<input required type="date" name="until" value="{{ today()->toDateString() }}"></label>
            <button name="format" value="csv"><x-admin-icon name="download" /> Download statement CSV</button>
            <button name="format" value="xlsx"><x-admin-icon name="download" /> Download statement Excel</button>
        </form>
        <h2 class="mb-3 text-xl font-semibold">Payout references</h2>
        <p>Requests and approvals reserve funds at seller level. A statement or approval does not confirm a transfer.</p>
        <x-admin-table label="Payout" :headings="['Payout', 'Status and amount']">
        @forelse($payouts as $payout)
            <tr><td>
                <p class="break-all"><a class="underline" href="{{ route('admin.finance',['section'=>'payouts','seller_account_id'=>$seller->id,'payout_id'=>$payout->id]) }}">Payout #{{ $payout->id }} · ****{{ substr($payout->request_key,-6) }}</a></p>
                </td><td>
                <p>{{ $payout->status }} · {{ $payout->amount_minor }} paise</p>
            </td></tr>
        @empty
            <tr><td colspan="2"><p>No payout requests.</p></td></tr>
        @endforelse
    </x-admin-table>
        <x-admin-pages :records="$payouts" />
    @endif
    <h2 class="mb-3 text-xl font-semibold">Seller-specific commission history</h2>
    <x-admin-table label="Effective date" :headings="['Effective date', 'Commission']">
        @forelse($rules as $rule)
            <tr><td>
            <p class="mb-3">{{ $rule->created_at }}</p>
                </td><td>
                <p>{{ $rule->category_id ? 'Category #'.$rule->category_id : 'All categories' }} · {{ $rule->rate_bps }} basis points · Hold {{ $rule->hold_days }} days</p>
            </td></tr>
        @empty
            <tr><td colspan="2"><p>No seller-specific rules recorded.</p></td></tr>
        @endforelse
    </x-admin-table>
    <x-admin-pages :records="$rules" />
    @if(auth()->user()->hasAdminPermission('finance.reconcile'))
        <details class="mt-6 rounded-xl bg-white p-5">
            <summary class="cursor-pointer font-semibold">Add commission rule for seller #{{ $seller->id }}</summary>
            <p class="my-3">Enter authorized terms for future sales. Existing order snapshots will remain unchanged.</p>
            <form method="post" action="{{ route('admin.commission',$seller) }}" class="grid max-w-lg gap-4">
                @csrf
                <input type="hidden" name="latest_rule" value="{{ $latestRule }}">
                <label>Category ID · leave blank for all categories<input type="number" min="1" name="category_id"></label>
                <label>Commission in basis points<input name="rate_bps" type="number" min="0" max="10000" required></label>
                <label>Hold period in days<input name="hold_days" type="number" min="0" max="3650" required></label>
                <label>Your password<input type="password" name="current_password" autocomplete="current-password" required></label>
                <button>Confirm commission rule</button>
            </form>
        </details>
    @endif
</x-admin-shell>
