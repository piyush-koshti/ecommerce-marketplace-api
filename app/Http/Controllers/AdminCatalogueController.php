<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductMedia;
use App\Services\CatalogueImage;
use App\Services\CatalogueSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminCatalogueController extends Controller
{
    public function image(string $path): StreamedResponse
    {
        $disk = Storage::disk('public');
        $visible = match (explode('/', $path)[1]) {
            'categories' => Category::where('image_path', $path)->when(! auth()->user()?->hasAdminPermission('categories.update'), fn ($query) => $query->where('is_active', true))->exists(),
            'brands' => Brand::where('image_path', $path)->when(! auth()->user()?->hasAdminPermission('brands.update'), fn ($query) => $query->where('is_active', true))->exists(),
            default => ProductMedia::where('disk', 'public')->where('path', $path)->whereHas('product', fn ($q) => $q->where('status', 'approved'))->exists(),
        };
        abort_unless($visible && $disk->exists($path) && in_array($disk->mimeType($path), ['image/png', 'image/jpeg', 'image/webp'], true), 404);

        return $disk->response($path, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function form(?Product $product = null): View
    {
        return view('admin.product-form', ['product' => $product?->load('variants.offers', 'media', 'category.attributes') ?? new Product,
            'categories' => Category::orderBy('name')->get(), 'brands' => Brand::orderBy('name')->get()]);
    }

    public function save(Request $request, CatalogueSubmission $submission, ?Product $product = null): RedirectResponse
    {
        $fields = $request->validate([
            'name' => 'required|string|max:220', 'slug' => ['required', 'alpha_dash', 'max:240', Rule::unique('products', 'slug')->ignore($product?->id)],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')->where('is_active', true)],
            'description' => 'nullable|string|max:50000', 'tax_classification_code' => 'nullable|string|max:80',
            'meta_title' => 'nullable|string|max:160', 'meta_description' => 'nullable|string|max:320',
        ]);
        $names = [];
        foreach (Arr::wrap($request->file('photos')) as $index => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $names['photos.'.$index] = $file->getClientOriginalName();
            if (! $file->isValid()) {
                $reason = match ($file->getError()) {
                    UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE => 'The server upload limit is '.ini_get('upload_max_filesize').'.',
                    UPLOAD_ERR_PARTIAL => 'Upload interrupted.',
                    UPLOAD_ERR_NO_TMP_DIR,UPLOAD_ERR_CANT_WRITE => 'Server temporary storage unavailable.',
                    default => 'Upload failed (code '.$file->getError().').',
                };
                throw ValidationException::withMessages(['photos.'.$index => $file->getClientOriginalName().' - '.$reason]);
            }
        }
        $data = $request->validate(['photos' => 'array|list|max:10', 'photos.*' => 'required|file|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=4096,max_height=4096',
            'alt' => 'array|max:10', 'alt.*' => 'nullable|string|max:250', 'remove' => 'array|max:10', 'remove.*' => 'integer|distinct',
            'position' => 'array|max:10', 'position.*' => 'integer|min:0|max:999', 'caption' => 'array|max:10', 'caption.*' => 'nullable|string|max:250',
            'variant_name' => 'nullable|string|max:180', 'barcode' => 'nullable|string|max:100', 'attributes_json' => 'nullable|json|max:12000',
            'pending_order' => 'array|max:10', 'pending_order.*' => 'integer|min:0|max:999',
            'upload_count' => 'nullable|integer|min:0|max:10', 'primary' => 'nullable|string|max:30', 'submit_review' => 'sometimes|boolean'], [], $names);
        if ($request->filled('upload_count') && $request->integer('upload_count') !== count($data['photos'] ?? [])) {
            throw ValidationException::withMessages(['photos' => 'The server did not receive all selected files. Select them again.']);
        }
        $paths = [];
        try {
            DB::transaction(function () use ($request, $product, $fields, $data, $submission, &$paths): void {
                $item = $product ? Product::lockForUpdate()->findOrFail($product->id) : new Product(['created_by' => $request->user()->id, 'status' => 'draft']);
                $previousSlug = $item->exists && $item->status === 'approved' && $item->slug !== $fields['slug'] ? $item->slug : null;
                $item->forceFill($fields);
                $item->save();
                if (! $product) {
                    $values = json_decode($data['attributes_json'] ?? '{}', true);
                    if (! is_array($values) || count($values) > 60 || collect($values)->contains(fn ($value) => ! is_string($value) || mb_strlen($value) > 255)) {
                        throw ValidationException::withMessages(['attributes_json' => 'Enter a JSON object with text values.']);
                    }
                    $item->variants()->create(['name' => $data['variant_name'] ?? 'Standard', 'barcode' => $data['barcode'] ?? null, 'attribute_values' => $values, 'is_active' => true]);
                }
                $submission->checkCombinations($item);
                $media = $item->media()->lockForUpdate()->get()->keyBy('id');
                $remove = $data['remove'] ?? [];
                foreach ([$remove, array_keys($data['position'] ?? []), array_keys($data['caption'] ?? [])] as $ids) {
                    abort_if(array_diff($ids, $media->keys()->all()), 403);
                }
                if ($media->count() - count($remove) + count($data['photos'] ?? []) > 10) {
                    throw ValidationException::withMessages(['photos' => 'Keep at most ten images.']);
                }
                $ordered = [];
                foreach ($media as $id => $picture) {
                    if (in_array($id, $remove)) {
                        abort_unless($picture->disk === 'public' && preg_match('~^products/'.$item->id.'/[a-zA-Z0-9-]+\.(webp|jpg|jpeg|png)$~D', $picture->path), 403);
                        $picture->delete();
                        DB::afterCommit(fn () => Storage::disk('public')->delete($picture->path));

                        continue;
                    }
                    if (array_key_exists($id, $data['caption'] ?? [])) {
                        $picture->alt_text = $data['caption'][$id];
                    }
                    $ordered['old'.$id] = [$picture, (int) ($data['position'][$id] ?? $picture->sort_order)];
                }
                foreach ($data['photos'] ?? [] as $index => $file) {
                    $bytes = app(CatalogueImage::class)->encode($file);
                    $paths[] = $path = 'products/'.$item->id.'/'.Str::uuid().'.webp';
                    abort_unless(Storage::disk('public')->put($path, $bytes), 503);
                    $ordered['new'.$index] = [$item->media()->make(['path' => $path, 'disk' => 'public', 'mime_type' => 'image/webp', 'size_bytes' => strlen($bytes), 'alt_text' => $data['alt'][$index] ?? null]), (int) ($data['pending_order'][$index] ?? (1000 + count($ordered)))];
                }
                $primary = $data['primary'] ?? null;
                if (isset($ordered[$primary])) {
                    $ordered[$primary][1] = -1;
                }
                uasort($ordered, fn (array $a, array $b): int => $a[1] <=> $b[1]);
                foreach (array_values($ordered) as $rank => [$picture]) {
                    $picture->sort_order = $rank;
                    $picture->save();
                }
                if ($request->boolean('submit_review')) {
                    abort_if($item->created_by_seller_account_id !== null, 403);
                    $submission->submit($item);
                }
                DB::table('marketplace_audits')->insert(['actor_id' => $request->user()->id, 'action' => $product ? 'admin.product.update' : 'admin.product.create', 'method' => 'POST', 'entities' => json_encode(array_filter(['product_id' => $item->id, 'previous_slug' => $previousSlug]), JSON_THROW_ON_ERROR), 'response_status' => 302, 'created_at' => now()]);
            });
        } catch (\Throwable $error) {
            foreach ($paths as $path) {
                if (! ProductMedia::where('path', $path)->exists()) {
                    Storage::disk('public')->delete($path);
                }
            }
            throw $error;
        }

        return to_route('admin.products')->with('status', 'Product saved.'.(empty($data['photos']) ? '' : ' Images uploaded: '.count($data['photos']).'.'));
    }
}
