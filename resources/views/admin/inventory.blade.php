<x-admin-shell title="Inventory">
    <x-admin-filters>
        <x-slot:exports>
            <button form="listing-filters" name="format" value="csv"><x-admin-icon name="download" /> Export filtered CSV</button>
            <button form="listing-filters" name="format" value="xlsx"><x-admin-icon name="download" /> Export filtered Excel</button>
        </x-slot:exports>
    <form id="listing-filters" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-admin-size :chronological="true" />
        <label>Stock updated from (UTC)<input type="date" name="from" value="{{ request('from') }}"></label>
        <label>Through (UTC)<input type="date" name="until" value="{{ request('until') }}"></label>
        <label>Category ID including descendants<input type="number" min="1" name="category_id" value="{{ request('category_id') }}"></label>
        @foreach($fields as $field)
            <label>{{ str($field)->headline() }}<input type="number" min="1" name="{{ $field }}" value="{{ request($field) }}"></label>
        @endforeach
        <label>Stock status<select name="state">
            <option value="">All</option>
            @foreach($stockLabels as $code => $status)
                @php $state = $code === 'in_stock' ? 'available' : 'empty'; @endphp
                <option value="{{ $state }}" @selected(request('state') === $state)>{{ $status['label'] }}</option>
            @endforeach
            @foreach(['threshold'=>'Low or out of stock','low'=>'Low stock','review'=>'Discrepancies'] as $key=>$label)
                <option value="{{ $key }}" @selected(request('state')===$key)>{{ $label }}</option>
            @endforeach
        </select></label>
        <button>Apply Filters</button> <a class="underline" href="{{ request()->url() }}">Clear Filters</a>
    </form>
    </x-admin-filters>
    @php $canViewProducts = (auth()->user()->hasRole('super_admin') || auth()->user()->hasRole('operations_admin')) && auth()->user()->hasAdminPermission('products.view'); @endphp
    <x-admin-table label="Inventory" :headings="['SKU / Seller', 'Product / Variant', 'Stock', 'Availability', 'Reconciliation', 'Actions']">
        @forelse($items as $item)
            @php $stockLabel = $stockLabels[$item->available > 0 ? 'in_stock' : 'out_of_stock']; @endphp
            <tr>
                <td><strong>{{ $item->seller_sku }}</strong><small>{{ $item->seller_name }} · Seller #{{ $item->seller_account_id }}</small>Offer #{{ $item->seller_offer_id }}</td>
                <td>{{ $item->product_name }} <small>Product #{{ $item->product_id }}</small>{{ $item->variant_name }} <small>Variant #{{ $item->product_variant_id }}</small></td>
                <td class="admin-quantity"><strong>Available {{ $item->available }}</strong><small>On hand {{ $item->quantity_on_hand }}</small><small>Reserved {{ $item->quantity_reserved }}</small><small>Damaged {{ $item->quantity_damaged }}</small></td>
                <td>
                    <span class="admin-badge" data-state="{{ $item->available > 0 ? 'active' : 'inactive' }}">{{ $stockLabel['label'] }}</span>
                    <small>{{ $stockLabel['description'] }}</small>
                    @if($item->available > 0 && $item->available <= $item->low_stock_threshold)
                        <strong>Low stock · Threshold {{ $item->low_stock_threshold }}</strong>
                    @endif
                </td>
                <td>
                    <span class="admin-badge" data-state="{{ $item->discrepancy ? 'pending' : 'active' }}">{{ $item->discrepancy ? 'Review required' : 'Matched' }}</span>
                    <small>Active reservations {{ $item->active_holds }}</small>
                    <small>Last recorded count {{ $item->last_count ?? 'Unavailable' }}</small>
                </td>
                <td>
                    @if($canViewProducts)
                        <div class="admin-actions">
                            <a class="underline" href="{{ route('admin.products', ['product_id' => $item->product_id]) }}">View product #{{ $item->product_id }}</a>
                            <a class="underline" href="{{ route('admin.product.show-review',$item->product_id) }}#variant-{{ $item->product_variant_id }}">View variant #{{ $item->product_variant_id }}</a>
                        </div>
                    @endif
                    <a class="underline" href="{{ route('admin.inventory',['seller_offer_id'=>$item->seller_offer_id]) }}">Movement history</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="6">No matching stock.</td></tr>
        @endforelse
    </x-admin-table>
    <x-admin-pages :records="$items" />
    @if($movements)
        @if($version !== null && auth()->user()->hasAdminPermission('inventory.manage'))
            <details class="my-4 rounded-xl bg-white p-5">
                <summary class="cursor-pointer">Correct stock for offer #{{ $items->first()->seller_offer_id }}</summary>
                <form class="grid gap-3" method="post" action="{{ route('admin.inventory.adjust',$items->first()->seller_offer_id) }}">
                    @csrf
                    <input type="hidden" name="version" value="{{ $version }}">
                    <input type="hidden" name="reference_id" value="{{ old('reference_id', (string) Illuminate\Support\Str::uuid()) }}">
                    <label>Units to add or subtract<input required type="number" name="quantity_change" min="-1000000" max="1000000"></label>
                    <label>Reason<input required maxlength="500" name="reason"></label>
                    <label>Current password<input required type="password" name="current_password" autocomplete="current-password"></label>
                    <button>Record stock correction</button>
                </form>
            </details>
        @endif
        <h2 class="font-semibold">Stock movements</h2>
        <p>All movement dates for the selected stock item. The date filter above applies to stock updates.</p>
        @foreach(['csv'=>'CSV','xlsx'=>'Excel'] as $format=>$label)
            <a class="mr-3 underline" href="{{ route('admin.inventory', ['seller_offer_id'=>$items->first()->seller_offer_id,'movements'=>1,'format'=>$format]) }}">Movements {{ $label }}</a>
        @endforeach
        <x-admin-table label="Movement history" :headings="['Recorded', 'Movement', 'Stock change']">
        @forelse($movements as $movement)
            <tr><td>{{ $movement->created_at }}</td><td>{{ $movement->movement_type }}</td><td class="admin-quantity">{{ $movement->quantity_before }} → {{ $movement->quantity_after }}</td></tr>
        @empty
            <tr><td colspan="3">No stock movements recorded.</td></tr>
        @endforelse
        </x-admin-table>
        <x-admin-pages :records="$movements" />
    @endif
</x-admin-shell>
