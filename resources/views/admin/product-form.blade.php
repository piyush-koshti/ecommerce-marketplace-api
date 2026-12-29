<x-admin-shell :title="$product->exists ? 'Edit Product' : 'Add Product'">
    <x-slot:actions>
        <x-admin-form-actions :cancel="route('admin.products')">Save</x-admin-form-actions>
    </x-slot:actions>
    <form id="management-form" method="post" enctype="multipart/form-data" data-catalogue class="rounded-xl bg-white p-5" action="{{ $product->exists ? route('admin.product.update',$product) : route('admin.product.store') }}">
        @csrf
        <nav class="flex gap-2 overflow-x-auto border-b p-3" aria-label="Product sections">
            @foreach(['General','Data','Links','Attributes','Variants and seller offers','Images','SEO','Review and merchandising'] as $tab)
                <button type="button" class="shrink-0 aria-pressed:ring-2 aria-pressed:ring-orange-500" data-tab>{{ $tab }}</button>
            @endforeach
        </nav>
        <div class="my-5 space-y-4">
            <section><label>Name<input required name="name" value="{{ old('name',$product->name) }}"></label>
            <label>Description<textarea name="description">{{ old('description',$product->description) }}</textarea></label></section>
            <section><label>Slug<input required name="slug" value="{{ old('slug',$product->slug) }}"></label>
            <label>Tax classification code<input name="tax_classification_code" value="{{ old('tax_classification_code',$product->tax_classification_code) }}"></label></section>
            <section>
            @foreach(['category_id'=>$categories,'brand_id'=>$brands] as $key=>$options)
            <label>{{ $key==='category_id'?'Category':'Brand' }}<select name="{{ $key }}" @required($key==='category_id')><option value="">Choose</option>
            @foreach($options as $option)<option value="{{ $option->id }}" @selected(old($key,$product->$key)==$option->id)>{{ $option->name }}</option>@endforeach
            </select></label>
            @endforeach
            </section>
            <section>
            @if(!$product->exists)
            <label>Variant attributes by category slug (JSON object)<textarea name="attributes_json">{{ old('attributes_json') }}</textarea></label>
            @else
            @foreach($product->variants as $variant)<p>{{ $variant->name }} {{ json_encode($variant->attribute_values) }}</p>@endforeach
            @endif
            </section>
            <section>
            @if(!$product->exists)
            <label>Variant name<input name="variant_name" placeholder="Standard" value="{{ old('variant_name') }}"></label>
            <label>Barcode<input name="barcode" value="{{ old('barcode') }}"></label>
            @else
            <x-admin-offers :product="$product" />
            @endif
            </section>
            <section><x-admin-product-images :product="$product" /></section>
            <section><label>Meta title<input name="meta_title" value="{{ old('meta_title',$product->meta_title) }}"></label>
            <label>Meta description<textarea name="meta_description">{{ old('meta_description',$product->meta_description) }}</textarea></label></section>
            <section><p>{{ $product->status ?? 'draft' }} {{ $product->moderation_note }}</p>
            @if(!$product->created_by_seller_account_id && in_array($product->status,[null,'draft','rejected'],true))
            <label><input type="checkbox" name="submit_review" value="1" @checked(old("submit_review"))> Submit for review</label>
            @endif
            @if($product->exists)<a class="underline" href="{{ route('admin.product.show-review',$product) }}">Review, homepage placement and offers</a>@endif
            </section>
        </div>

    </form>
</x-admin-shell>
