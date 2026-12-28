@props(['product'])
<p>Up to 10 JPEG, PNG or WebP files, 5 MB each. The first image is primary. To replace, remove the old image and select its replacement.</p>
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @foreach($product->media as $image)
    <div><img class="h-36 object-contain" src="{{ route('admin.product.image',[$product,$image->id]) }}" alt="{{ $image->alt_text }}">
    <label>Alternative text<input name="caption[{{ $image->id }}]" value="{{ old('caption.'.$image->id,$image->alt_text) }}"></label>
    <label>Order<input type="number" min="0" max="999" name="position[{{ $image->id }}]" value="{{ old('position.'.$image->id,$loop->index) }}"></label>
    <label><input type="radio" name="primary" value="old{{ $image->id }}"> Make primary</label>
    <label><input type="checkbox" name="remove[]" value="{{ $image->id }}"> Remove</label></div>
    @endforeach
</div>
<label>Upload images<input type="file" multiple accept="image/jpeg,image/png,image/webp" name="photos[]"></label>
<div data-previews class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"></div>
