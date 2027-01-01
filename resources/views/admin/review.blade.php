@if($section === 'returns')
    <x-admin-shell title="Open returns">
        <a class="underline" href="{{ route('admin.orders') }}">All orders</a>
        <ul class="my-5 divide-y rounded-xl bg-white">
            @forelse($records as $case)
                <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <a class="underline" href="{{ route('admin.orders.show', $case->order_id) }}">Return #{{ $case->id }} / {{ $case->seller_order_number }}</a>
                    <x-admin-badge :state="$case->status" />
                </li>
            @empty
                <li class="p-4">No open returns.</li>
            @endforelse
        </ul>
        {{ $records->links() }}
    </x-admin-shell>
@else
<x-admin-shell :title="ucfirst($section)">
    @if($section === 'products' && $canReview)
        <dialog id="metadata-import" aria-labelledby="import-title" class="m-auto w-lg max-w-[92vw] p-6" @if($errors->hasAny(['sheet','rows','rows.*'])) data-auto-open @endif>
            <button class="float-right" type="button" data-close aria-label="Close" title="Close">&times;</button>
            <h2 class="text-xl font-semibold" id="import-title">Import approved product metadata</h2>
            <span class="group relative inline-block cursor-help py-2 underline" tabindex="0" aria-describedby="csv-help">&#9432; CSV requirements
                <span role="tooltip" id="csv-help" class="absolute top-full left-0 z-10 hidden w-56 rounded-lg bg-slate-900 p-3 text-white group-hover:block group-focus:block">UTF-8 CSV up to 256 KB. Use unique positive IDs of approved products. Match the header order exactly.</span>
            </span>
            <p>Upload up to 100 rows. Add an optional fourth column named description to replace product descriptions. Omit that column to preserve them. Blank cells clear the field. All rows must pass validation.</p>
            @foreach($errors->get('rows*') as $messages)
                <p role="alert" class="text-red-800">{{ implode(' ', $messages) }}</p>
            @endforeach
            <form method="post" enctype="multipart/form-data" action="{{ route('admin.product.import') }}" class="mt-4 grid gap-3">
                @csrf
                <label>CSV with header id,meta_title,meta_description<input class="block max-w-full" name="sheet" type="file" accept=".csv" required></label>
                <div class="flex gap-2"><button>Import metadata</button><button type="button" data-close>Cancel</button></div>
            </form>
        </dialog>
    @endif
    <x-admin-filters>
        <x-slot:exports>
            @if($section==='orders' && auth()->user()->hasAdminPermission('finance.view') && auth()->user()->hasAdminPermission('reports.view'))
            @foreach(['csv','xlsx'] as $format)
                <a href="{{ route('admin.orders', request()->only(['search','customer','seller_account_id','seller','split','tracking','payment','status','from','until','sort'])+['format'=>$format]) }}"><x-admin-icon name="download" /> {{ strtoupper($format) }}</a>
            @endforeach
            @endif
            @if($section==='products' && $canReview)
                <button type="button" data-dialog="metadata-import"><x-admin-icon name="upload" /> Import</button>
            @endif
            @if($section==='products' && auth()->user()->hasAdminPermission('reports.view'))
            @foreach(['csv','xlsx'] as $format)
                <a href="{{ route('admin.products',request()->only(['search','status','category','brand','seller','sku','barcode','product_id','variant_id'])+['format'=>$format]) }}"><x-admin-icon name="download" /> Catalogue {{ strtoupper($format) }}</a>
            @endforeach
            @endif
        </x-slot:exports>
        <x-slot:create>
    @if($section === 'sellers' && auth()->user()->hasAdminPermission('sellers.approve'))
        <a class="primary" href="{{ route('admin.seller.group.create') }}"><x-admin-icon name="plus" /> Create seller group</a>
    @endif
            @if($section==='products' && $canReview && auth()->user()->hasAdminPermission('products.create'))
                <a class="primary" href="{{ route('admin.product.create') }}"><x-admin-icon name="plus" /> Add Product</a>
            @endif
        </x-slot:create>
    <form class="mb-6 grid grid-cols-1 items-end gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-admin-size :chronological="$section==='sellers'" />
        @if($section === 'sellers')
            <label>Seller group<select name="group">
                <option value="">All groups</option>
                @foreach($sellerGroups as $id=>$name)
                    <option value="{{ $id }}" @selected(request()->integer('group') === $id)>{{ $name }}</option>
                @endforeach
            </select></label>
        @endif
        <label>{{ $section === 'orders' ? 'Order number or customer name' : 'Name' }}<input name="search" value="{{ request('search') }}"></label>
        @if($section==='orders')
            @if(request()->filled('seller_account_id'))
                <label>Exclusive seller ID<input type="number" min="1" name="seller_account_id" value="{{ request('seller_account_id') }}"></label>
            @endif
        <label>Status<select name="status"><option value="">All Statuses</option>
        @foreach($orderLabels as $key=>$row)
            <option value="{{ $key }}" @selected(request('status')===$key)>{{ $row['active']?$row['label']:str($key)->headline() }}</option>
        @endforeach
        </select></label>
        @else
        @if($section==='products')
        <label>Status<select name="status"><option value="">All Statuses</option>
        @foreach(['draft','pending_review','approved','rejected','inactive','archived'] as $state)
        <option value="{{ $state }}" @selected(request('status')===$state)>{{ str($state)->headline() }}</option>
        @endforeach
        </select></label>
        @else
        <label>Status<input name="status" value="{{ request('status') }}"></label>
        @endif
        @endif
        @if($section==='products')
            <label>Category<select name="category"><option value="">All</option>
            @foreach($categoryOptions as $id=>$name)<option value="{{ $id }}" @selected(request()->integer('category')===$id)>{{ $name }}</option>@endforeach
            </select></label>
            <label>Product ID<input type="number" min="1" name="product_id" value="{{ request('product_id') }}"></label>
            <label>Variant ID<input type="number" min="1" name="variant_id" value="{{ request('variant_id') }}"></label>
            <label>Brand<select name="brand"><option value="">All</option>
            @foreach($brandOptions as $id=>$name)<option value="{{ $id }}" @selected(request()->integer('brand')===$id)>{{ $name }}</option>@endforeach
            </select></label>
            <label>Variant barcode<input name="barcode" maxlength="100" value="{{ request('barcode') }}"></label>
            <label>Seller SKU<input name="sku" maxlength="180" value="{{ request('sku') }}"></label>
            <label>Sort products<select name="sort" class="block w-full rounded-lg border p-3">
                @foreach(['newest'=>'Newest first','oldest'=>'Oldest first','name'=>'Name A to Z','reverse'=>'Name Z to A'] as $key=>$label)
                    <option value="{{ $key }}" @selected(request('sort')===$key)>{{ $label }}</option>
                @endforeach
            </select></label>
            <label>Offer seller ID<input type="number" name="seller" min="1" value="{{ request('seller') }}"></label>
        @endif
        @if($section === 'orders')
            <label>Sort orders<select name="sort">
                @foreach(['newest'=>'Newest','oldest'=>'Oldest','total'=>'Highest total','number'=>'Order number'] as $value=>$label)
                    <option value="{{ $value }}" @selected(request('sort')===$value)>{{ $label }}</option>
                @endforeach
            </select></label>
            <label>Payment status<select name="payment"><option value="">All</option>
                @foreach($payments as $payment)<option value="{{ $payment }}" @selected(request('payment')===$payment)>{{ str($payment)->headline() }}</option>@endforeach
            </select></label>
            <p>Order date filters include both days in {{ config('app.timezone') }}. Seller matches include shared orders at their full order value.</p>
            @foreach(['customer'=>'Customer ID','seller'=>'Seller ID','split'=>'Seller order number','tracking'=>'Tracking number','from'=>'Created from','until'=>'Through'] as $key=>$label)
                <label>{{ $label }}<input name="{{ $key }}" type="{{ in_array($key,['from','until']) ? 'date' : 'text' }}" value="{{ request($key) }}"></label>
            @endforeach
        @else
            <a class="py-3 underline" href="{{ route('admin.'.$section,['status'=>'pending_review']) }}">Pending review</a>
        @endif
        <button>Apply filters</button>
        <a class="underline" href="{{ route('admin.'.$section) }}">Clear filters</a>
    </form>
    </x-admin-filters>
    @if($section==='orders' && auth()->user()->hasAdminPermission('finance.view') && auth()->user()->hasAdminPermission('reports.view'))
        <p class="mb-4">Export filtered orders. Amounts cover the entire order, including other sellers in matching orders.
        </p>
    @endif
    @if($section==='products' && $canReview && $records->getCollection()->contains('status','pending_review'))
        <form class="mb-5 grid items-end gap-3 sm:grid-cols-3" id="bulk-review" method="post" action="{{ route('admin.product.bulk') }}">
            @csrf
            <label>Bulk action<select class="block w-full rounded-lg border p-3" name="decision" required>
                <option value="">Choose action</option><option value="approved">Approve</option><option value="rejected">Reject</option>
            </select></label>
            <label>Bulk rejection reason<input name="reason" maxlength="500"></label>
            <button>Review selected products</button>
        </form>
    @endif
    @if($section==='orders')
        <div class="overflow-x-auto rounded-xl bg-white">
            <table class="w-full text-left text-sm [&_th]:p-3 [&_td]:p-3">
                <thead class="bg-slate-100"><tr><th>Order</th><th>Customer</th><th>Date</th><th>Sellers</th><th>Payment</th><th>Status</th><th>Total</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse($records as $order)
                        <tr class="border-t">
                            <td>{{ $order->order_number }}</td><td>{{ $order->user?->name ?? 'Guest' }}</td>
                            <td>{{ ($order->placed_at ?? $order->created_at)?->format('d M Y H:i') }}</td>
                            <td>{{ $order->seller_orders_count }}</td>
                            <td>{{ $order->payment_method }} / {{ $order->payment_status }}</td>
                            <td><span class="admin-badge">{{ ($orderLabels[$order->status]['active']??false) ? $orderLabels[$order->status]['label'] : str($order->status)->headline() }}</span></td>
                            <td class="admin-quantity">{{ $order->currency }} {{ $order->grand_total }}</td>
                            <td><a class="underline" href="{{ route('admin.orders.show',$order) }}">View order</a></td>
                        </tr>
                    @empty <tr><td colspan="8">No matching orders.</td></tr> @endforelse
                </tbody>
            </table>
        </div>
    @else
    @if($section==='products')
    <div class="overflow-x-auto rounded-xl border bg-white">
    <table class="w-full text-left text-sm [&_td]:p-3 [&_th]:p-3">
    <thead class="bg-slate-100"><tr><th>Product</th><th>Category / Brand</th><th>Variants / Seller offers</th><th>Status</th><th>Actions</th></tr></thead><tbody>
    @else
    <div class="admin-records overflow-x-auto" tabindex="0">
        <table><thead><tr><th>Seller</th><th>Status</th><th>Review and actions</th></tr></thead><tbody>
    @endif
    @forelse($records as $record)
        @if($section==='products')
        <tr class="border-t align-top"><td class="min-w-48">
        @if($image=$record->media->first())
            @if($image->hasPreview())
                <img class="size-16 rounded-lg object-contain" src="{{ route('admin.product.image',[$record,$image->id]) }}" alt="{{ $image->alt_text }}">
            @else
                <span class="inline-block rounded-lg bg-slate-100 p-2 text-xs text-slate-600">Preview unavailable</span>
            @endif
        @endif
        <strong>#{{ $record->id }} {{ $record->name }}</strong><br>{{ $record->slug }}</td>
        <td>{{ $record->category?->name }} / {{ $record->brand?->name }}</td>
        <td class="min-w-64"><x-admin-offers :product="$record" /></td>
        <td><x-admin-badge :state="$record->status" /></td><td class="min-w-36 space-y-2">
        @if($canReview && auth()->user()->hasAdminPermission('products.update'))
        <a class="block underline" href="{{ route('admin.product.edit',$record) }}">Edit</a>
        @endif

        <a data-review href="{{ route('admin.product.show-review',$record) }}">Review</a>
        <details class="admin-more">
            <summary>More actions</summary>
            <button type="button" data-dialog="preview-{{ $record->id }}">View details</button>
            @if($record->status==='approved')
                <a href="{{ route('storefront.product',$record->slug) }}">View product</a>
            @endif
        </details>
        <dialog id="preview-{{ $record->id }}" class="w-lg max-w-[92vw] p-6" aria-labelledby="preview-title-{{ $record->id }}">
            <button type="button" class="float-right" data-close aria-label="Close" title="Close">&times;</button>
            <h2 class="text-xl font-semibold" id="preview-title-{{ $record->id }}">{{ $record->name }}</h2>
            <x-admin-badge :state="$record->status" />
            <dl class="my-4 grid gap-3 sm:grid-cols-2">
                <div><dt class="text-sm text-slate-600">Product ID</dt><dd>#{{ $record->id }}</dd></div>
                <div><dt class="text-sm text-slate-600">Variants</dt><dd>{{ $record->variants->count() }}</dd></div>
                <div><dt class="text-sm text-slate-600">Category</dt><dd>{{ $record->category?->name ?? 'Unassigned' }}</dd></div>
                <div><dt class="text-sm text-slate-600">Brand</dt><dd>{{ $record->brand?->name ?? 'Unassigned' }}</dd></div>
            </dl>
            @if(filled($record->description))
                <p class="my-4 wrap-anywhere">{{ $record->description }}</p>
            @endif
            <div class="admin-actions">
                <a href="{{ route('admin.product.show-review',$record) }}">Review product</a>
                <button type="button" data-close>Back to listing</button>
            </div>
        </dialog>
        @endif
        @if($section==='products' && $canReview && $record->status==='pending_review')
            <label class="mb-2 flex items-center gap-2"><input class="max-w-5" type="checkbox" name="products[]" form="bulk-review" value="{{ $record->id }}">Select #{{ $record->id }} for bulk review</label>
        @endif
        @if($section==='products')
            </td></tr>
        @else
        <tr><td>#{{ $record->id }} {{ $record->legal_business_name }}<small>{{ $record->display_name }}</small></td>
        <td><x-admin-badge :state="$record->status" /></td>
        <td><details>
            <summary class="cursor-pointer font-semibold">Review {{ $record->legal_business_name }}</summary>
            <div class="mt-4 grid gap-3 border-t border-line pt-4">
            @if($section === 'sellers')
                @php $membership = $memberships->get($record->id); @endphp
                <p>Seller group {{ $sellerGroups->get($membership?->seller_group_id, 'Unassigned') }}</p>
                @if(auth()->user()->hasAdminPermission('sellers.approve'))
                    <details>
                        <summary>Change seller group</summary>
                        <form method="post" action="{{ route('admin.seller.group', $record->id) }}" class="grid gap-2">
                            @csrf
                            <input type="hidden" name="revision" value="{{ $membership?->revision ?? 0 }}">
                            <label>Assign group<select name="group_id">
                                <option value="">Unassigned</option>
                                @foreach($sellerGroups as $id=>$name)
                                    <option value="{{ $id }}" @selected($membership?->seller_group_id === $id)>{{ $name }}</option>
                                @endforeach
                            </select></label>
                            <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
                            <button>Save group</button>
                        </form>
                    </details>
                @endif
                <p>{{ $record->display_name }} · {{ $record->business_type }} · {{ $record->offers_count }} offers</p>
                <p>Submitted {{ $record->submitted_at ?? '—' }} · Last review {{ $record->reviewed_at ?? '—' }}</p>
                <p>{{ $record->reviewer_note }}</p>
                <h2 class="font-semibold">Fulfilment performance · all time</h2>
                <p>Seller orders {{ $performance->get($record->id,collect())->sum('orders') }} · Orders with a return request {{ $returnCounts->get($record->id,0) }}</p>
                @foreach($performance->get($record->id,[]) as $state)
                    <p>{{ str($state->status)->headline() }} · {{ $state->orders }}</p>
                @endforeach
                <h2 class="font-semibold">Onboarding history</h2>
                @foreach($profiles->get($record->id, []) as $profile)
                    <p>Profile #{{ $profile->id }} · {{ $profile->status }} · {{ $profile->reviewed_at ?? $profile->created_at }} @if($profile->reviewed_by) · Reviewer #{{ $profile->reviewed_by }} @endif {{ $profile->reason }}</p>
                    <a class="underline" href="{{ route('admin.seller.file',[$record,$profile->id,'document']) }}">Review submitted proof if provided · {{ $profile->created_at }}</a>
                @endforeach
                <h2 class="font-semibold">Memberships</h2>
                @foreach($record->users as $member)
                    <p>{{ $member->name }} · {{ $member->pivot->membership_role }} · {{ $member->pivot->status }}</p>
                @endforeach
                <a class="underline" href="{{ route('admin.orders',['seller'=>$record->id]) }}">View seller orders</a>
                <a class="underline" href="{{ route('admin.products',['seller'=>$record->id]) }}">View listed products</a>
                @if($canFinance)
                    <a class="underline" href="{{ route('admin.balance',$record) }}">Balance and commission rules</a>
                @endif
            @endif
            @isset($reviews)
                @foreach($reviews->get($record->id,[]) as $event)
                    <p>{{ $event->created_at }} · Staff #{{ $event->actor_id }} · {{ $event->transition }}</p>
                @endforeach
            @endisset
            @include('admin.review-decision')
            </div>
        </details></td></tr>
        @endif
    @empty
        <tr><td colspan="{{ $section==='products' ? 5 : 3 }}">
        <p class="mb-6">No matching {{ $section }}.</p>
        </td></tr>
    @endforelse
    </tbody></table></div>
    @endif
    <x-admin-pages :records="$records" />
</x-admin-shell>

@endif
