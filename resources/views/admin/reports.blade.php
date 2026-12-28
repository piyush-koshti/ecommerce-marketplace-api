<x-admin-shell title="Sales reports">
    <p>Gross ordered value includes cancelled lines before discounts, shipping and refunds. Dates use order creation (UTC). Categories, product names and customer groups use current assignments.</p>
    @if($report === 'coupons')
        <p>Gross covers matching lines on redeemed orders within the coupon seller scope, before coupon savings.</p>
    @elseif(in_array($report, ['customers','groups'], true))
        <p>Registered customers only. Unassigned customers use the active default group when available.</p>
    @endif
    <x-admin-filters>
    <form class="my-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3" method="get">
        <x-admin-size />
        <label>Group by
            <select name="report">
                @foreach(array_keys($groups) as $key)
                    <option value="{{ $key }}" @selected($report === $key)>{{ $key === 'sales' ? 'Sales by day' : ($key === 'groups' ? 'Customer groups' : ucfirst($key)) }}</option>
                @endforeach
            </select>
        </label>
        <label>Category and descendants
            <select name="category_id" class="max-w-full">
                <option value="">All categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }} (#{{ $category->id }})</option>
                @endforeach
            </select>
        </label>
        <label>Seller ID <input type="number" min="1" name="seller_account_id" value="{{ request('seller_account_id') }}"></label>
        <label>Seller order status
            <select name="status">
                <option value="">All statuses</option>
                @foreach($statuses as $status)
                    <option @selected(request('status') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </label>
        @foreach(['from','until'] as $field)
            <label>{{ ucfirst($field) }} <input type="date" name="{{ $field }}" value="{{ request($field) }}"></label>
        @endforeach
        @foreach(['sort'=>['gross','orders','units'],'direction'=>['desc','asc']] as $field=>$choices)
            <label>{{ ucfirst($field) }}
                <select name="{{ $field }}">
                    @foreach($choices as $choice)
                        <option value="{{ $choice }}" @selected(request($field) === $choice)>{{ ucfirst($choice) }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
        <div class="flex flex-wrap items-center gap-3">
            <button>Apply Filters</button> <a class="underline" href="{{ request()->url() }}">Clear Filters</a>
        </div>
    </form>
    </x-admin-filters>
    <div class="mb-4 flex flex-wrap gap-3">
        Export applied filters
        @foreach(['csv'=>'CSV','xlsx'=>'Excel'] as $format=>$label)
            <a class="underline" href="{{ route('admin.reports', [...request()->only('report','from','until','category_id','seller_account_id','status','sort','direction'),'format'=>$format]) }}">{{ $label }}</a>
        @endforeach
    </div>
    @foreach($totals as $total)
        <p class="mb-3 font-semibold">{{ $total->currency }} {{ number_format($total->gross,2) }} gross / {{ $total->orders }} distinct orders / {{ $total->units }} units</p>
    @endforeach
    <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Report results">
        <table class="w-full text-left">
            <caption>Ordered value by {{ $report }} with share of currency total</caption>
            <thead><tr>
                @foreach($columns as $column)
                    <th scope="col" class="p-2">{{ ucfirst(str_replace('_',' ',$column)) }}</th>
                @endforeach
                <th scope="col">Gross share</th>
            </tr></thead>
            <tbody>
                @forelse($rows as $row)
                    <tr class="border-t">
                        @foreach($columns as $column)
                            <td class="p-2">{{ $row->$column ?? 'Unassigned' }}</td>
                        @endforeach
                        @php($share = round(100 * $row->gross / max(0.01,$totals->firstWhere('currency',$row->currency)->gross),1))
                        <td><meter min="0" max="100" value="{{ $share }}" aria-label="Gross share"></meter> {{ $share }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns)+1 }}">No matching order lines.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-admin-pages :records="$rows" />
</x-admin-shell>
