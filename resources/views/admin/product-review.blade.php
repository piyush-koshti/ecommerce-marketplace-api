<x-admin-shell :title="'Product Review · '.$record->name.' #'.$record->id">
    @php $displayUnits = app(\App\Services\StorefrontContent::class)->settings(); @endphp
    <x-admin-badge :state="$record->status" />
    <div class="admin-tools">
        <a href="{{ route('admin.products') }}">Back to Products</a>
        @if($canReview && auth()->user()->hasAdminPermission('products.update'))
            <a href="{{ route('admin.product.edit',$record) }}">Edit Product</a>
        @endif
        @if($record->status==='approved')<a href="{{ route('storefront.product',$record->slug) }}">View Product</a>@endif
    </div>
    <div data-review-page data-initial="{{ old('offer_context') ? 'offers' : ($errors->has('meta_*') ? 'seo' : ($errors->has('featured_*') ? 'merchandising' : ($errors->any() ? 'approval' : 'overview'))) }}">
        <div class="admin-tools">
            @foreach(['overview'=>'Overview','offers'=>'Variants and Seller Offers','images'=>'Images','seo'=>'SEO','merchandising'=>'Merchandising','approval'=>'Approval and History'] as $key=>$label)
                <button type="button" aria-controls="{{ $key }}">{{ $label }}</button>
            @endforeach
        </div>
        <section id="overview">
            <h2 class="text-xl font-semibold">{{ $record->name }}</h2>
                <p>{{ $record->category?->name }} · {{ $record->brand?->name }} · {{ $record->slug }}</p>
                <p>{{ $record->description }}</p>
                <p>{{ $record->moderation_note }}</p>
            @foreach($record->media->take(3) as $image)
                @if($image->hasPreview())
                    <img class="inline size-32 object-contain" src="{{ route('admin.product.image',[$record,$image->id]) }}" alt="{{ $image->alt_text ?: $record->name }}">
                @else
                    <span class="inline-block rounded-lg bg-slate-100 p-2 text-xs text-slate-600">Preview unavailable</span>
                @endif
            @endforeach
        </section>
        <section id="offers">
            <x-admin-table label="Variants and seller offers" :headings="['Variant','Seller offers and inventory']">
                @forelse($record->variants as $variant)
                    <tr><td>
                    <h2 id="variant-{{ $variant->id }}" class="font-semibold">{{ $variant->name }} (#{{ $variant->id }})</h2>
                    @if($measurements = \App\Support\ProductMeasurements::describe($variant,$displayUnits))
                        <p>{{ $measurements }}</p>
                    @endif
                    <p>{{ $variant->is_active ? 'Active' : 'Inactive' }} / Barcode {{ $variant->barcode ?? 'unassigned' }}</p>
                    @foreach($variant->attribute_values ?? [] as $option=>$value)
                        <p>{{ $option }} / {{ is_scalar($value) ? $value : json_encode($value) }}</p>
                    @endforeach
                    </td><td>
                    @forelse($variant->offers as $offer)
                        <div class="border-b border-slate-200 py-3 last:border-0">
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
                                <input type="hidden" name="offer_context" value="{{ $offer->id }}">
                                <input type="hidden" name="status" value="{{ $offer->status === 'active' ? 'suspended' : 'inactive' }}">
                                <label>Reason for offer #{{ $offer->id }}<input name="reason" value="{{ old('offer_context')==$offer->id ? old('reason') : '' }}"  required maxlength="500"></label>
                                <button>{{ $offer->status === 'active' ? 'Suspend offer' : 'Release to seller as inactive' }}</button>
                            </form>
                        @endif
                        </div>
                    @empty
                        No offers.
                    @endforelse
                    </td></tr>
                @empty
                    <tr><td colspan="2">No variants.</td></tr>
                @endforelse
            </x-admin-table>
        </section>
        <section id="images">
            @forelse($record->media as $image)
                <a href="{{ route('admin.product.image',[$record,$image->id]) }}">
                    <img class="h-56 object-contain" src="{{ route('admin.product.image',[$record,$image->id]) }}" alt="{{ $image->alt_text ?: $record->name }}">
                    {{ $loop->first ? 'Primary' : 'Additional' }} image {{ $loop->iteration }} &middot; {{ $image->alt_text }} &middot; {{ $image->mime_type }} &middot; {{ number_format($image->size_bytes/1024,1) }} KiB
                </a>
            @empty No product images. @endforelse
        </section>
        <section id="seo">
            @if($record->status==='approved' && $canReview)
                    <form class="grid max-w-lg gap-3" method="post" action="{{ route('admin.product.metadata',$record) }}">
                        @csrf
                        <label>Search title<input name="meta_title" maxlength="160" value="{{ old('meta_title',$record->meta_title) }}"></label>
                        <label>Search description<input name="meta_description" maxlength="320" value="{{ old('meta_description',$record->meta_description) }}"></label>
                        <button>Save product metadata</button>
                    </form>
            @else
                <p>Search title &middot; {{ $record->meta_title }}</p><p>Search description &middot; {{ $record->meta_description }}</p>
            @endif
        </section>
        <section id="merchandising">
            @if($record->status==='approved' && $canReview)
                <x-admin-placement :record="$record" :action="route('admin.product.feature',$record)" />
            @else Homepage scheduling requires an approved product and approval access. @endif
        </section>
        <section id="approval">
            @include('admin.review-decision')
            @forelse($history as $event)
                <p>{{ $event->created_at }} &middot; Staff #{{ $event->actor_id }} &middot; {{ $event->transition }}</p>
            @empty No recorded decisions. @endforelse
        </section>
    </div>
</x-admin-shell>
