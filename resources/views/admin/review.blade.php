<x-admin-shell :title="ucfirst($section)">
    @if($section === 'sellers' && auth()->user()->hasAdminPermission('sellers.approve'))
        <a class="mb-4 block underline" href="{{ route('admin.seller.group.create') }}">Create seller group</a>
    @endif
    @if($section === 'products')
        @if($canReview && auth()->user()->hasAdminPermission('products.create'))
        <a class="inline-block rounded-lg bg-teal-800 p-3 text-white" href="{{ route('admin.product.create') }}">Add Product</a>
        @endif
        @if(auth()->user()->hasAdminPermission('reports.view'))
            <p>Matching products, newest first
            @foreach(['csv','xlsx'] as $format)
                <a class="mx-2 underline" href="{{ route('admin.products',request()->only(['search','status','category','brand','seller','sku','barcode','product_id','variant_id'])+['format'=>$format]) }}">Catalogue {{ strtoupper($format) }}</a>
            @endforeach
            </p>
        @endif
        @php $displayUnits = app(\App\Services\StorefrontContent::class)->settings(); @endphp
    @endif
    @if($section === 'products' && $canReview)
        <details class="mb-3 rounded border p-3">
            <summary>Import approved product metadata</summary>
            <p>Upload up to 100 rows. Add an optional fourth column named description to replace product descriptions. Omit that column to preserve them. Blank cells clear the field. All rows must pass validation.</p>
            <form method="post" enctype="multipart/form-data" action="{{ route('admin.product.import') }}" class="grid gap-3">
                @csrf
                <label>CSV with header id,meta_title,meta_description<input class="block max-w-full" name="sheet" type="file" accept=".csv" required></label>
                <button>Import metadata</button>
            </form>
        </details>
        <a class="underline" href="{{ route('admin.ratings') }}">Product reviews</a>
    @endif
    <x-admin-filters>
    <form class="mb-6 grid grid-cols-1 items-end gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-admin-size />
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
            @foreach(['csv','xlsx'] as $format)
                <a class="mx-2 underline" href="{{ route('admin.orders', request()->only(['search','customer','seller','split','tracking','payment','status','from','until','sort'])+['format'=>$format]) }}">{{ strtoupper($format) }}</a>
            @endforeach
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
                            <td>{{ ($orderLabels[$order->status]['active']??false) ? $orderLabels[$order->status]['label'] : str($order->status)->headline() }}</td>
                            <td>{{ $order->currency }} {{ $order->grand_total }}</td>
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
    @endif
    @forelse($records as $record)
        @if($section==='products')
        <tr class="border-t align-top"><td class="min-w-48">
        @if($image=$record->media->first())
        <img class="size-16 rounded-lg object-contain" src="{{ route('admin.product.image',[$record,$image->id]) }}" alt="{{ $image->alt_text }}">
        @endif
        <strong>#{{ $record->id }} {{ $record->name }}</strong><br>{{ $record->slug }}</td>
        <td>{{ $record->category?->name }} / {{ $record->brand?->name }}</td>
        <td class="min-w-64"><x-admin-offers :product="$record" /></td>
        <td>{{ str($record->status)->headline() }}</td><td class="min-w-36 space-y-2">
        @if($canReview && auth()->user()->hasAdminPermission('products.update'))
        <a class="block underline" href="{{ route('admin.product.edit',$record) }}">Edit</a>
        @endif
        @if($record->status==='approved') <a class="block underline" href="{{ route('storefront.product',$record->slug) }}">View product</a> @endif
        <button type="button" data-review="review-{{ $record->id }}">Review</button>
        @endif
        @if($section==='products' && $canReview && $record->status==='pending_review')
            <label class="mb-2 flex items-center gap-2"><input class="max-w-5" type="checkbox" name="products[]" form="bulk-review" value="{{ $record->id }}">Select #{{ $record->id }} for bulk review</label>
        @endif
        @if($section==='products')
        <dialog class="m-auto max-h-[85vh] w-3xl max-w-[94vw] overflow-y-auto rounded-xl p-5 backdrop:bg-black/40" id="review-{{ $record->id }}" @if(request()->filled('product_id')) data-auto-open @endif>
        <form method="dialog"><button>Close</button></form><strong>{{ $record->name }}</strong>
        @else
        <details @if($section === 'products' && request()->filled('product_id')) open @endif class="mb-4 rounded-xl border border-line bg-white p-5 [overflow-wrap:anywhere]">
            <summary class="cursor-pointer font-semibold">
                #{{ $record->id }} · {{ $record->order_number ?? $record->name ?? $record->legal_business_name }}
                <span class="ml-2 rounded-full bg-teal-50 px-3 py-1 text-sm text-teal-900">{{ ($orderLabels[$record->status]['active']??false) ? $orderLabels[$record->status]['label'] : str($record->status)->headline() }}</span>
            </summary>
        @endif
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
            @elseif($section === 'products')
                <p>{{ $record->category?->name }} · {{ $record->brand?->name }} · {{ $record->slug }}</p>
                <p>{{ $record->description }}</p>
                <p>{{ $record->moderation_note }}</p>
                @if($record->status==='approved' && $canReview)
                    <x-admin-placement :record="$record" :action="route('admin.product.feature',$record)" />
                    <form class="grid max-w-lg gap-3" method="post" action="{{ route('admin.product.metadata',$record) }}">
                        @csrf
                        <label>Search title<input name="meta_title" maxlength="160" value="{{ $record->meta_title }}"></label>
                        <label>Search description<input name="meta_description" maxlength="320" value="{{ $record->meta_description }}"></label>
                        <button>Save product metadata</button>
                    </form>
                @endif
                @foreach($record->media as $image)
                    <a class="underline" href="{{ route('admin.product.image',[$record,$image->id]) }}">Inspect image {{ $loop->iteration }} · {{ $image->alt_text }}</a>
                @endforeach
                @forelse($record->variants as $variant)
                    <h2 id="variant-{{ $variant->id }}" class="font-semibold">{{ $variant->name }} (#{{ $variant->id }})</h2>
                    @if($measurements = \App\Support\ProductMeasurements::describe($variant,$displayUnits))
                        <p>{{ $measurements }}</p>
                    @endif
                    <p>{{ $variant->is_active ? 'Active' : 'Inactive' }} / Barcode {{ $variant->barcode ?? 'unassigned' }}</p>
                    @foreach($variant->attribute_values ?? [] as $option=>$value)
                        <p>{{ $option }} / {{ is_scalar($value) ? $value : json_encode($value) }}</p>
                    @endforeach
                    @foreach($variant->offers as $offer)
                        <p>Seller #{{ $offer->seller_account_id }} · {{ $offer->seller_sku }} · {{ $offer->price }} · {{ $offer->status }}</p>
                        @if($offer->relationLoaded('inventory'))
                            @if($offer->inventory)
                                <a class="underline" href="{{ route('admin.inventory', ['seller_offer_id' => $offer->id]) }}">Offer #{{ $offer->id }} inventory ({{ $offer->inventory->available_quantity }} available)</a>
                            @else
                                <p>No stock record for offer #{{ $offer->id }}</p>
                            @endif
                        @endif
                        @if($canReview && in_array($offer->status,['active','suspended'],true))
                            <form class="grid gap-3" action="{{ route('admin.offer.review',$offer) }}" method="post">
                                @csrf
                                <input type="hidden" name="status" value="{{ $offer->status === 'active' ? 'suspended' : 'inactive' }}">
                                <label>Reason for offer #{{ $offer->id }}<input name="reason" required maxlength="500"></label>
                                <button>{{ $offer->status === 'active' ? 'Suspend offer' : 'Release to seller as inactive' }}</button>
                            </form>
                        @endif
                    @endforeach
                @empty
                    <p>No variants.</p>
                @endforelse
            @endif
            @isset($reviews)
                @foreach($reviews->get($record->id,[]) as $event)
                    <p>{{ $event->created_at }} · Staff #{{ $event->actor_id }} · {{ $event->transition }}</p>
                @endforeach
            @endisset
            @if($canReview && in_array($section,['products','sellers']) && ($record->status === 'pending_review' || ($record->status === 'approved' && ($section === 'products' || $canSuspend))))
                <form class="grid max-w-lg gap-4" method="post" action="{{ route($section === 'products' ? 'admin.product.review' : 'admin.seller.review',$record) }}">
                    @csrf
                    <label>Decision
                        <select required class="block w-full rounded-lg border p-3" name="decision">
                            <option value="">Choose a decision</option>
                            @foreach($record->status === 'pending_review' ? ['approved','rejected'] : ($section === 'products' ? ['inactive','archived'] : ['suspended']) as $status)
                                <option value="{{ $status }}">{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Review reason<input name="reason" maxlength="500" @required($section === 'sellers')></label>
                    <button>Confirm decision for #{{ $record->id }}</button>
                </form>
            @endif
            </div>
        @if($section==='products') </dialog></td></tr> @else </details> @endif
    @empty
        @if($section==='products') <tr><td colspan="5"> @endif
        <p class="mb-6">No matching {{ $section }}.</p>
        @if($section==='products') </td></tr> @endif
    @endforelse
    @if($section==='products') </tbody></table></div> @endif
    @endif
    <x-admin-pages :records="$records" />
</x-admin-shell>
