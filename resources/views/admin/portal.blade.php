<x-admin-shell :title="match(request()->route()->getName()) {
    'admin.login' => 'Staff sign in',
    'admin.profile' => 'My profile',
    'admin.activity' => 'Activity',
    'admin.customers' => 'Customers',
    'admin.customer.history' => 'Customer activity',
    default => 'Overview'
}">
@if(request()->routeIs('admin.login'))
    <form method="post" action="{{ route('admin.authenticate') }}" class="grid max-w-md gap-5 rounded-xl bg-white p-6 shadow-sm">
        @csrf
        <label>Email<input required type="email" name="email" autocomplete="username" value="{{ old('email') }}"></label>
        <label>Password<input required type="password" name="password" autocomplete="current-password"></label>
        <button>Sign in</button>
        <a class="underline" href="{{ route('storefront.auth','forgot-password') }}">Forgot password?</a>
    </form>
@elseif(request()->routeIs('admin.profile'))
    <form method="post" action="{{ route('admin.password') }}" class="grid max-w-lg gap-5 rounded-xl bg-white p-6 shadow-sm">
        @csrf
        <p class="break-all">{{ auth()->user()->name }} · {{ auth()->user()->email }}</p>
        <label>Current password<input required type="password" name="current_password" autocomplete="current-password"></label>
        <label>New password<input required type="password" name="password" autocomplete="new-password"></label>
        <label>Confirm password<input required type="password" name="password_confirmation" autocomplete="new-password"></label>
        <button>Change password and sign out</button>
    </form>
@elseif(isset($events))
    <section class="mb-5 rounded-xl bg-white p-5">
        <h2 class="text-xl font-semibold">{{ $account->name }} · #{{ $account->id }}</h2>
        <p>Registered {{ $account->created_at }}</p>
        <p>Email verified {{ $account->email_verified_at ?? '—' }}</p>
        @if($account->suspended_at)<p>Suspended {{ $account->suspended_at }}</p>@endif
        <a class="underline" href="{{ route('admin.orders',['customer'=>$account->id]) }}">View order details</a>
    </section>
    <h2 class="mb-3 text-lg font-semibold">Orders, cancellations and returns · current status</h2>
    <x-admin-filters>
        <form class="grid gap-4">
            <x-admin-size :chronological="true" :reset="true" />
            <button>Apply filters</button>
        </form>
    </x-admin-filters>
    <x-admin-table label="Customer history" :headings="['Recorded','Order','Event','Status']">
    @forelse($events as $event)
        <tr><td>{{ $event->created_at }}</td><td>{{ $event->order_number }}</td>
            <td>{{ $event->kind }}</td><td><x-admin-badge :state="$event->status" /></td></tr>
    @empty
        <tr><td colspan="4">No order activity.</td></tr>
    @endforelse
    </x-admin-table>
    <x-admin-pages :records="$events" />
@elseif(isset($customers))
    <p>Only accounts without staff or seller access appear here.</p>
    <p>Matching customers {{ $customers->total() }}. Unassigned accounts follow the current default. Inactive groups retain existing assignments. Groups do not change prices.</p>
    @if(auth()->user()->hasRole('super_admin'))
        <a class="my-4 block underline" href="{{ route('admin.groups.index') }}">Manage customer groups</a>
    @endif
    <x-admin-filters>
        <x-slot:exports>
            @if(auth()->user()->hasAdminPermission('reports.view'))
            @foreach(['csv','xlsx'] as $format)
            <a href="{{ route('admin.customers', request()->only(['group','status','search','customer_id']) + ['format'=>$format]) }}"><x-admin-icon name="download" /> {{ strtoupper($format) }}</a>
            @endforeach
            @endif
        </x-slot:exports>
    <form class="my-5 flex flex-wrap items-end gap-4">
        <x-admin-size :chronological="true" />
        <label>Customer group<select name="group" class="block rounded border bg-white p-3">
            <option value="">All groups</option>
            <option value="0" @selected(request('group')==='0')>No group</option>
            @foreach($groups as $group)
                <option value="{{ $group->id }}" @selected(request('group')===(string)$group->id)>{{ $group->name }}</option>
            @endforeach
        </select></label>
        <label>Customer ID<input type="number" min="1" name="customer_id" value="{{ request('customer_id') }}"></label>
        <label>Customer name<input name="search" value="{{ request('search') }}"></label>
        <label>Status<select class="block rounded-lg border bg-white p-3" name="status">
            <option value="">All</option>
            <option value="active" @selected(request('status')==='active')>Active</option>
            <option value="suspended" @selected(request('status')==='suspended')>Suspended</option>
        </select></label>
        <button>Apply Filters</button> <a class="underline" href="{{ request()->url() }}">Clear Filters</a>
    </form>
    </x-admin-filters>
    @php($canUpdate = auth()->user()->hasAdminPermission('customers.update'))
    <x-admin-table label="Customer" :headings="['Customer', 'Group', 'Account and actions']">
        @forelse($customers as $customer)
            <tr><td>
            <h2 class="break-words font-semibold">#{{ $customer->id }} · {{ $customer->name }}</h2>
                </td><td>
                <p>Group {{ $groups->get($customer->group_id ?? $defaultGroup)?->name ?? 'None' }} {{ $customer->group_id ? '(assigned)' : '(automatic)' }}</p>
                @if($canUpdate)
                    <form method="post" action="{{ route('admin.groups.assign',$customer->id) }}" class="my-3 flex flex-wrap items-end gap-3">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="previous" value="{{ $customer->group_id ?? 0 }}">
                        <label>Assignment for #{{ $customer->id }}<select name="group_id" class="block rounded border p-3">
                            <option value="">Follow default</option>
                            @foreach($groups as $group)
                                @if($group->active || $customer->group_id===$group->id)
                                    <option value="{{ $group->id }}" @selected($customer->group_id===$group->id)>{{ $group->name }}{{ $group->active ? '' : ' (inactive)' }}</option>
                                @endif
                            @endforeach
                        </select></label>
                        <button>Update assignment</button>
                    </form>
                @endif
                </td><td>
                <p><span class="admin-badge">{{ $customer->suspended_at ? 'Suspended' : 'Active' }}</span> · {{ $customer->email_verified_at ? 'Email verified' : 'Email unverified' }}</p>
                    <p>Registered {{ $customer->created_at }}</p>
                    @foreach($customer->addresses as $address)
                        <p>{{ $address->city }}, {{ $address->state }} · {{ $address->postal_code }} · {{ $address->country_code }}</p>
                    @endforeach
                    <a class="underline" href="{{ route('admin.customer.history',$customer) }}">Order and return history</a>
                    <x-admin-notes subject="customer" :record="$customer->id" :notes="$notes->get($customer->id, [])" />
                @if($canUpdate)
                    <details class="mt-3">
                        <summary class="cursor-pointer">{{ $customer->suspended_at ? 'Activate' : 'Suspend' }} account</summary>
                        <form class="mt-4 grid max-w-md gap-3" method="post" action="{{ route('admin.customers.update', $customer) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $customer->suspended_at ? 'active' : 'suspended' }}">
                            <label>Your password<input name="current_password" type="password" autocomplete="current-password" required></label>
                            <button>Confirm {{ $customer->suspended_at ? 'activation' : 'suspension' }} for #{{ $customer->id }}</button>
                        </form>
                    </details>
                @endif
            </td></tr>
        @empty
            <tr><td colspan="3"><p>No matching customers.</p></td></tr>
        @endforelse
    </x-admin-table>
    <x-admin-pages :records="$customers" />
@elseif(isset($audits))
    <x-admin-filters>
    <form class="mb-6 grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-3">
        <x-admin-size :chronological="true" :reset="true" />
        @foreach(['actor_id'=>'number','action'=>'text','module'=>'text','from'=>'date','until'=>'date'] as $key=>$type)
            <label>{{ str($key)->headline() }}<input type="{{ $type }}" name="{{ $key }}" value="{{ is_string(request($key)) ? request($key) : '' }}"></label>
        @endforeach
        <button>Filter activity</button>
    </form>
    </x-admin-filters>
    <div class="mb-4 overflow-x-auto rounded-xl bg-white p-4" tabindex="0" role="region" aria-label="Audit records">
        <table class="w-full whitespace-nowrap text-left text-sm [&_td]:p-3 [&_th]:p-3">
            <thead><tr><th>Time</th><th>Actor ID</th><th>Action</th><th>References</th><th>Transition</th><th>HTTP</th></tr></thead>
            <tbody>
            @forelse($audits as $entry)
                <tr class="border-t border-line">
                    <td>{{ $entry->created_at }}</td><td>{{ $entry->actor_id ?? 'System' }}</td><td>{{ $entry->action }}</td>
                    <td>@foreach(json_decode($entry->entities,true) ?? [] as $key=>$id) @if(is_int($id)) {{ $key }} #{{ $id }} @endif @endforeach</td>
                    <td>{{ $entry->transition }}</td><td>{{ $entry->response_status }}</td>
                </tr>
            @empty
                <tr><td colspan="6">No matching activity.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <x-admin-pages :records="$audits" />
@else
    @if(isset($metrics['Orders']) || $finance)
    <x-admin-filters>
        <x-slot:exports>
            @if($finance && !request()->filled('seller_account_id') && auth()->user()->hasAdminPermission('reports.view'))
            @foreach(['csv'=>'CSV','xlsx'=>'Excel'] as $format=>$label)
            <a href="{{ route('admin.home', [...request()->only('from','until'),'conversion'=>$format]) }}"><x-admin-icon name="download" /> Conversion {{ $label }}</a>
            @endforeach
            @endif
        </x-slot:exports>
        <form class="mb-6 flex flex-wrap items-end gap-4">
        <x-admin-size />
            <label>Orders created from<input type="date" name="from" value="{{ request('from') }}"></label>
            <label>Through<input type="date" name="until" value="{{ request('until') }}"></label>
            <label>Seller account ID<input type="number" min="1" name="seller_account_id" value="{{ request('seller_account_id') }}"></label>
            <button>Filter orders</button>
            <a class="underline" href="{{ route('admin.home') }}">Clear order filters</a>
            <p class="w-full">Dates include both days in {{ config('app.timezone') }}. Order counts and financial snapshots exclude shared orders when a seller is selected. Other dashboard counts are marketplace-wide.</p>
        </form>
    </x-admin-filters>
    @endif
    <dl class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($metrics as $label=>$count)
            <div class="rounded-xl border border-line bg-white p-5">
                <dt class="text-sm text-slate-600">{{ $label }}</dt>
                <dd class="mt-2 text-3xl font-semibold tabular-nums">{{ number_format($count) }}</dd>
            </div>
        @endforeach
    </dl>
    @if($finance)
        <section class="mb-6 grid gap-3 rounded-xl bg-white p-6">
            <h2 class="text-xl font-semibold">Order financial snapshots</h2>
            <h3 class="font-semibold">Period comparison · {{ config('app.timezone') }}</h3>
            <p>Defaults to seven calendar days including today. Commission includes subsequent ledger reversals for orders placed in each period.</p>
            @if(request()->filled('seller_account_id'))
                <p>Visit statistics are available for all sellers together.</p>
                <a class="underline" href="{{ route('admin.finance',['section'=>'ledger']+request()->only('seller_account_id','from','until')) }}">Seller ledger including shared orders by entry date</a>
            @elseif($finance['coverage'])
                <p>People online (sessions active in the last five minutes) · {{ $finance['online'] }}</p>
                <p>First recorded visit {{ $finance['coverage'] }}. Coverage may be partial. Conversion counts visits starting in each period with at least one resulting order, including later placements.</p>
            @else
                <p>Visitor statistics unavailable. No measured sessions.</p>
            @endif
            @foreach($finance['comparison'] as $period)
                <section aria-label="{{ $loop->first ? 'Selected period' : 'Previous period' }}" class="my-3 rounded-lg border border-line p-3">
                <h4 class="font-semibold">{{ $loop->first ? 'Selected period' : 'Previous period' }}</h4>
                <p>{{ $period['from'] }} through {{ $period['through'] }} · Orders {{ $period['orders'] }}</p>
                @if(request()->filled('seller_account_id'))
                    <p>Single-seller orders only.</p>
                @elseif($period['sessions'])
                    <meter aria-label="Converted visits" max="{{ $period['sessions'] }}" value="{{ $period['converted'] }}"></meter>
                    <p>Visits {{ $period['sessions'] }} · Converted {{ $period['converted'] }} · Conversion {{ number_format(100 * $period['converted'] / $period['sessions'], 2) }}%</p>
                @else
                    <p>No recorded visits in this period.</p>
                @endif
                @forelse($period['revenue'] as $amount)
                    <p>Recorded commission · {{ $amount->currency }} {{ $amount->missing ? 'Incomplete ledger' : number_format($amount->fees / 100,2) }}</p>
                @empty
                    <p>No commission records for this period.</p>
                @endforelse
                </section>
            @endforeach
            <p class="text-sm text-slate-600">Filtered by order creation date. Gross merchandise value includes all placed merchandise before discounts, cancellations and returns. Order totals include taxes and shipping. Neither measures cash received.</p>
            @forelse($finance['totals'] as $row)
                <p>{{ $row->currency }} · GMV {{ number_format($row->gmv,2) }} · Order totals {{ number_format($row->payable,2) }}</p>
            @empty
                <p>No orders in this period.</p>
            @endforelse
            @foreach($finance['payments'] as $state=>$count)
                <p>Payment {{ $state }} · {{ $count }} orders</p>
            @endforeach
            <h3 class="font-semibold">Recorded ledger entries</h3>
            <p class="text-sm">Includes subsequent adjustments for these orders. Net sales include shipping and tax after discounts and recorded reversals. Manual ledger corrections affect earnings only. Unpaid pending and expired orders are excluded. Missing sales, commission amounts or unmatched reversals withhold totals. Seller earnings are before payout eligibility checks.</p>
            @foreach($finance['ledger'] as $row)
                @if($row->missing)
                    <p>{{ $row->currency }} · Ledger review required for {{ $row->missing }} ledger issues. Totals withheld.</p>
                @else
                    <p>{{ $row->currency }} · Net sales {{ number_format($row->net_sales/100,2) }}</p>
                    <p>{{ $row->currency }} &middot; Net commission {{ number_format($row->commission/100,2) }} · Seller earnings {{ number_format($row->earnings/100,2) }}</p>
                @endif
            @endforeach
            @foreach($finance['refunds'] as $row)
                <p>Completed refunds · {{ $row->currency }} {{ number_format($row->refunded/100,2) }}</p>
            @endforeach
            <h3 class="font-semibold">Daily GMV · latest 14 date and currency combinations</h3>
            @foreach($finance['trend'] as $day)
                <p>{{ $day->orders }} orders · {{ $day->currency }}</p>
                <meter class="w-full" aria-label="Order count {{ $day->sales_day }} {{ $day->currency }}" min="0" max="{{ $finance['trend']->max('orders') }}" value="{{ $day->orders }}"></meter>
                <meter class="w-full" aria-label="Daily GMV {{ $day->sales_day }} {{ $day->currency }}" min="0" max="{{ max(1, $finance['trend']->where('currency', $day->currency)->max('gmv')) }}" value="{{ $day->gmv }}"></meter>
                <p class="flex flex-wrap justify-between gap-2 border-t border-line pt-2"><span>{{ $day->sales_day }}</span><span>{{ $day->currency }} {{ number_format($day->gmv,2) }}</span></p>
            @endforeach
            <h3 class="font-semibold">Current seller balances · all dates</h3>
            @if($finance['balance'])
                <div class="rounded-xl bg-slate-100 p-4">
                    <a class="underline" href="{{ route('admin.balance',$finance['selected']) }}">Seller #{{ $finance['selected'] }} · reconciliation details</a>
                    @if($finance['balance']['exceptions'])
                        <p role="alert">Reconciliation required. Balance withheld.</p>
                    @else
                        <p>Pending settlement eligibility · {{ $finance['balance']['pending_orders'] }} seller orders · INR {{ number_format($finance['balance']['pending']/100,2) }}</p>
                        <p>Available after reservations · INR {{ number_format($finance['balance']['available']/100,2) }}</p>
                        <p>Reserved for payouts · INR {{ number_format($finance['balance']['reserved']/100,2) }}</p>
                    @endif
                </div>
            @endif
            <x-admin-table label="Seller balances" :headings="['Seller','Actions']">
            @forelse($finance['sellers'] as $seller)
                <tr><td>{{ $seller->legal_business_name }}</td><td>
                <a class="underline" href="{{ route('admin.home',['balance_seller'=>$seller->id]+request()->only('from','until','balances','seller_account_id')) }}">#{{ $seller->id }} · {{ $seller->legal_business_name }}</a>
                </td></tr>
            @empty
                <tr><td colspan="2">No matching sellers.</td></tr>
            @endforelse
            </x-admin-table>
            {{ $finance['sellers']->links() }}
        </section>
    @endif
    @if(count($registrations))
        <h2 class="mb-3 text-xl font-semibold">Recent seller registrations</h2>
        <x-admin-table label="Recent seller registrations" :headings="['Date','Seller','Status']">
            @foreach($registrations as $row)
                <tr><td>{{ $row->created_at }}</td><td>{{ $row->legal_business_name }}</td><td><x-admin-badge :state="$row->status" /></td></tr>
            @endforeach
        </x-admin-table>
    @endif
    @if(count($activity))
        <h2 class="mb-3 text-xl font-semibold">Recent staff activity</h2>
        <x-admin-table label="Recent staff activity" :headings="['Date','Staff','Action']">
            @foreach($activity as $row)
                <tr><td>{{ $row->created_at }}</td><td>#{{ $row->actor_id }}</td><td>{{ $row->action }}</td></tr>
            @endforeach
        </x-admin-table>
    @endif
    @if(isset($metrics['Orders']))
        <section class="mb-6 rounded-xl bg-white p-6">
            <h2 class="mb-4 text-xl font-semibold">Recent orders</h2>
            <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Recent order list">
                <table class="w-full text-left text-sm">
                    <thead><tr><th scope="col">Order</th><th scope="col">Created</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                        @forelse($recent as $order)
                            <tr class="border-t border-line">
                                <th scope="row" class="py-3 pr-3">
                                    <a class="underline" href="{{ route('admin.orders', ['search' => $order->order_number]) }}">{{ $order->order_number }}</a>
                                </th>
                                <td class="pr-3">{{ $order->created_at }}</td>
                                <td><span class="admin-badge">{{ $order->status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3">No orders in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
    <section class="rounded-xl bg-white p-6 shadow-sm">
        <h2 class="text-xl font-semibold">Welcome, {{ auth()->user()->name }}</h2>
        <a href="{{ route('admin.profile') }}" class="mt-4 inline-block underline">Manage your sign-in details</a>
    </section>
@endif
</x-admin-shell>
