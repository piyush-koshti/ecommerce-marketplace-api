<x-admin-shell title="Inventory">
    <x-admin-filters>
    <form class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-admin-size />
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
            @foreach(['low'=>'Low stock','review'=>'Discrepancies'] as $key=>$label)
                <option value="{{ $key }}" @selected(request('state')===$key)>{{ $label }}</option>
            @endforeach
        </select></label>
        <button>Apply Filters</button> <a class="underline" href="{{ request()->url() }}">Clear Filters</a>
        <button name="format" value="csv">Export filtered CSV</button>
        <button name="format" value="xlsx">Export filtered Excel</button>
    </form>
    </x-admin-filters>
    @php $canViewProducts = (auth()->user()->hasRole('super_admin') || auth()->user()->hasRole('operations_admin')) && auth()->user()->hasAdminPermission('products.view'); @endphp
    @forelse($items as $item)
        <article class="my-4 grid gap-2 rounded-xl bg-white p-5 [overflow-wrap:anywhere]">
            <h2 class="font-semibold">{{ $item->seller_sku }} · Seller #{{ $item->seller_account_id }}</h2>
            <p>Product #{{ $item->product_id }} · Variant #{{ $item->product_variant_id }} · Offer #{{ $item->seller_offer_id }}</p>
            @if($canViewProducts)
                <div class="flex flex-wrap gap-3">
                    <a class="underline" href="{{ route('admin.products', ['product_id' => $item->product_id]) }}">View product #{{ $item->product_id }}</a>
                    <a class="underline" href="{{ route('admin.products', ['product_id' => $item->product_id, 'variant_id' => $item->product_variant_id]) }}#variant-{{ $item->product_variant_id }}">View variant #{{ $item->product_variant_id }}</a>
                </div>
            @endif
            <p>Available {{ $item->available }} · On hand {{ $item->quantity_on_hand }} · Reserved {{ $item->quantity_reserved }} · Damaged {{ $item->quantity_damaged }}</p>
            @php $stockLabel = $stockLabels[$item->available > 0 ? 'in_stock' : 'out_of_stock']; @endphp
            <p><strong>{{ $stockLabel['label'] }}</strong> {{ $stockLabel['description'] }}</p>
            @if($item->available > 0 && $item->available <= $item->low_stock_threshold)
                <strong>Low stock · Threshold {{ $item->low_stock_threshold }}</strong>
            @endif
            @if($item->discrepancy)
                <strong>Review required · Active reservations {{ $item->active_holds }} · Last recorded count {{ $item->last_count ?? 'Unavailable' }}</strong>
            @endif
            <a class="underline" href="{{ route('admin.inventory',['seller_offer_id'=>$item->seller_offer_id]) }}">Movement history</a>
        </article>
    @empty
        <p>No matching stock.</p>
    @endforelse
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
        @forelse($movements as $movement)
            <p>{{ $movement->created_at }} · {{ $movement->movement_type }} · {{ $movement->quantity_before }} → {{ $movement->quantity_after }}</p>
        @empty
            <p>No stock movements recorded.</p>
        @endforelse
        <x-admin-pages :records="$movements" />
    @endif
</x-admin-shell>
