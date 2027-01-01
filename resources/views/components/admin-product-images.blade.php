@props(['product'])
@inject('mediaPolicy', 'App\Support\CatalogueMedia')
<h2 class="font-semibold">Saved images ({{ $product->media->count() }})</h2>
<p>Keep up to 10 JPEG, PNG or WebP images. Each file must be at most {{ $mediaPolicy->mib }} MiB and 4096 pixels per side. Primary comes first. If you remove it, the lowest remaining order becomes primary. You can save without images.</p>
@if($mediaPolicy->limited)
    <p role="alert">Server limits apply. Per file {{ ini_get('upload_max_filesize') }}, full request {{ ini_get('post_max_size') }}, maximum {{ ini_get('max_file_uploads') }} files. Save smaller batches.</p>
@endif
@if($errors->any())
    <div role="alert" data-upload-errors class="text-red-800">Changes were not saved. Select your files again.
        @foreach($errors->getMessages() as $key=>$messages)
            @if(in_array(explode('.', $key)[0], ['photos','upload_count','caption','position','alt','primary','remove','pending_order'], true))
                <p data-photo-error>{{ implode(' ', $messages) }}</p>
            @endif
        @endforeach
    </div>
@endif
<div class="my-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
    @foreach($product->media as $image)
        <x-admin-product-image-card :image="$image" :index="$loop->index" />
    @endforeach
</div>
<h2 class="font-semibold">Pending uploads</h2>
<p>To replace an image, mark it for removal and select its replacement before saving.</p>
<label>Upload images<input data-max-files="{{ min(10,$mediaPolicy->files) }}" data-max-request="{{ $mediaPolicy->postBytes }}" data-file-limit="{{ $mediaPolicy->fileBytes }}" type="file" multiple accept="image/jpeg,image/png,image/webp" name="photos[]"></label>
<input type="hidden" name="upload_count" disabled>
<template data-image-card><x-admin-product-image-card /></template>
<div data-previews class="my-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"></div>
