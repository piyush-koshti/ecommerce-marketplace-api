@props(['product'])
@php
    $uploadBytes = ini_parse_quantity(ini_get('upload_max_filesize'));
    $postBytes = ini_parse_quantity(ini_get('post_max_size'));
@endphp
<h2 class="font-semibold">Saved images ({{ $product->media->count() }})</h2>
<p>Keep up to 10 JPEG, PNG or WebP images. Each file must be at most 5 MiB and 4096 pixels per side. Primary comes first, followed by display order.</p>
@if($uploadBytes < 5242880 || ($postBytes && $postBytes < 54525952) || ini_get('max_file_uploads') < 10)
    <p role="alert">Server limits apply. Per file {{ ini_get('upload_max_filesize') }}, full request {{ ini_get('post_max_size') }}, maximum {{ ini_get('max_file_uploads') }} files. Save smaller batches.</p>
@endif
@if($errors->any())
    <div role="alert" data-upload-errors class="text-red-800">Changes were not saved. Select your files again.
        @foreach($errors->getMessages() as $key=>$messages)
            @if(str_starts_with($key,'photos') || str_starts_with($key,'upload_count'))
                <p data-photo-error>{{ implode(' ', $messages) }}</p>
            @endif
        @endforeach
    </div>
@endif
<div class="my-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
    @foreach($product->media as $image)
        <article class="min-w-0 space-y-2 rounded-xl border border-slate-200 p-3">
            <img class="h-40 w-full rounded-lg bg-slate-50 object-contain" src="{{ route('admin.product.image',[$product,$image->id]) }}" alt="{{ $image->alt_text }}">
            <p class="break-all text-xs">{{ basename($image->path) }} &middot; {{ number_format($image->size_bytes/1024,1) }} KiB</p>
            <label>Alternative text<input name="caption[{{ $image->id }}]" value="{{ old('caption.'.$image->id,$image->alt_text) }}"></label>
            <label>Order<input type="number" min="0" max="999" name="position[{{ $image->id }}]" value="{{ old('position.'.$image->id,$loop->index) }}"></label>
            <label><input type="radio" name="primary" value="old{{ $image->id }}" @checked(old('primary','old'.$product->media->first()->id)==='old'.$image->id)> Primary</label>
            <label><input type="checkbox" name="remove[]" value="{{ $image->id }}" @checked(in_array($image->id,(array)old('remove',[])))> Remove on save</label>
        </article>
    @endforeach
</div>
<h2 class="font-semibold">Pending uploads</h2>
<p>To replace an image, mark it for removal and select its replacement before saving.</p>
<label>Upload images<input data-max-request="{{ $postBytes }}" data-file-limit="{{ min($uploadBytes ?: 5242880,5242880) }}" type="file" multiple accept="image/jpeg,image/png,image/webp" name="photos[]"></label>
<input type="hidden" name="upload_count" disabled>
<div data-previews class="my-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"></div>
