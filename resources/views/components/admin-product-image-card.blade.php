@props(['image' => null, 'index' => null])
<article class="min-w-0 space-y-3 rounded-xl border border-slate-200 bg-white p-3 shadow-sm has-checked:border-slate-400 has-[[type=checkbox]:checked]:bg-rose-50">
    <div class="grid h-40 place-items-center rounded-lg bg-slate-50 text-center text-sm text-slate-600">
        @if(!$image || $image->hasPreview())
            <img class="h-40 w-full object-contain" @if($image) src="{{ route('admin.product.image', [$image->product_id, $image->id]) }}" @endif alt="{{ $image?->alt_text ?: 'Product image' }}">
        @else
            <div>
                <svg aria-hidden="true" class="mx-auto mb-2 size-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="9" cy="9" r="2"/><path d="m4 18 5-5 3 3 4-5 5 6"/></svg>
                Preview unavailable<br><small>Missing or unsupported image</small>
            </div>
        @endif
    </div>
    <p class="break-all text-xs text-slate-600">@if($image)Saved &middot; {{ basename($image->path) }} &middot; {{ number_format($image->size_bytes/1024,1) }} KiB @endif</p>
    <label>Alternative text<input maxlength="250" name="{{ $image ? 'caption['.$image->id.']' : 'alt[]' }}" value="{{ $image ? old('caption.'.$image->id, $image->alt_text) : '' }}"></label>
    <label title="Lower numbers appear first after the primary image">Order<input type="number" required min="0" max="999" name="{{ $image ? 'position['.$image->id.']' : 'pending_order[]' }}" value="{{ $image ? old('position.'.$image->id, $index) : '' }}"></label>
    <label title="Show this image first in the gallery"><input type="radio" name="primary" value="old{{ $image?->id }}" @checked($image && old('primary', $index === 0 ? 'old'.$image->id : null) === 'old'.$image->id)>
        <span aria-hidden="true">&#9734;</span> Primary</label>
    @if($image)
        <label class="text-rose-800" title="Uncheck to keep this image"><input type="checkbox" name="remove[]" value="{{ $image->id }}" @checked(in_array($image->id, (array) old('remove', [])))>
            <svg aria-hidden="true" class="inline size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7m4-7v7"/></svg> Remove on save</label>
    @endif
</article>
