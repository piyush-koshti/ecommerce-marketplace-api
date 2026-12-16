<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\SellerAccount;
use App\Models\User;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductMediaController extends Controller
{
    public function preview(Request $request, SellerAccount $sellerAccount, Product $product, ProductMedia $media): StreamedResponse
    {
        $this->authorizeProduct($request->user(), $sellerAccount, $product);
        abort_unless(collect(['products.view', 'products.create', 'products.update'])->contains(fn (string $permission): bool => $request->user()->canForSeller($sellerAccount->id, $permission)), 403);
        abort_unless((int) $media->product_id === (int) $product->id && $media->disk === 'public' && in_array($media->mime_type, ['image/webp', 'image/jpeg', 'image/png'], true), 404);

        return Storage::disk('public')->response($media->path, null, ['Content-Type' => $media->mime_type, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function store(Request $request, SellerAccount $sellerAccount, Product $product): JsonResponse
    {
        $this->authorizeProduct($request->user(), $sellerAccount, $product);
        abort_if(in_array($product->status, ['approved', 'pending_review'], true), 409);
        $data = $request->validate([
            'file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=4096,max_height=4096'],
            'alt_text' => ['nullable', 'string', 'max:250'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $file = $data['file'];
        abort_unless(extension_loaded('gd') && function_exists('imagewebp'), 503, 'WebP processing unavailable.');
        $image = imagecreatefromstring($file->get());
        abort_unless($image, 422, 'Unable to decode image.');
        $width = imagesx($image);
        $height = imagesy($image);
        $ratio = min(1, 1800 / max($width, $height));
        $scaled = imagecreatetruecolor(max(1, (int) round($width * $ratio)), max(1, (int) round($height * $ratio)));
        imagealphablending($scaled, false);
        imagesavealpha($scaled, true);
        imagecopyresampled($scaled, $image, 0, 0, 0, 0, imagesx($scaled), imagesy($scaled), $width, $height);
        ob_start();
        try {
            $ok = imagewebp($scaled, null, 84);
            $bytes = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        abort_unless($ok && $bytes, 422);
        $path = 'products/'.$product->id.'/'.Str::uuid().'.webp';
        abort_unless(Storage::disk('public')->put($path, $bytes), 503);
        try {
            $media = DB::transaction(function () use ($product, $path, $data, $bytes): ProductMedia {
                $product = Product::lockForUpdate()->findOrFail($product->id);
                abort_unless(in_array($product->status, ['draft', 'rejected'], true), 409);

                return $product->media()->create([
                    'disk' => 'public', 'path' => $path, 'mime_type' => 'image/webp', 'size_bytes' => strlen($bytes),
                    'alt_text' => $data['alt_text'] ?? null, 'sort_order' => $data['sort_order'] ?? ((int) $product->media()->max('sort_order') + 1),
                ]);

            }, 3);
        } catch (\Throwable $error) {
            Storage::disk('public')->delete($path);
            throw $error;
        }

        return ApiResponse::success($media, 201);
    }

    public function sort(Request $request, SellerAccount $sellerAccount, Product $product): JsonResponse
    {
        $this->authorizeProduct($request->user(), $sellerAccount, $product);
        $ids = $request->validate(['ids' => ['required', 'array', 'list', 'max:100'], 'ids.*' => ['integer', 'distinct']])['ids'];
        DB::transaction(function () use ($product, $ids): void {
            $locked = Product::lockForUpdate()->findOrFail($product->id);
            abort_unless(in_array($locked->status, ['draft', 'rejected'], true), 409);
            $media = $locked->media()->lockForUpdate()->get()->keyBy('id');
            abort_unless(count($ids) === $media->count() && ! array_diff($ids, $media->modelKeys()), 422, 'Supply every image exactly once.');
            foreach ($ids as $position => $id) {
                $media[$id]->update(['sort_order' => $position]);
            }
        }, 3);

        return ApiResponse::success($product->media()->get());
    }

    public function destroy(Request $request, SellerAccount $sellerAccount, Product $product, ProductMedia $media): JsonResponse
    {
        $this->authorizeProduct($request->user(), $sellerAccount, $product);
        abort_unless((int) $media->product_id === (int) $product->id, 404);
        abort_if(in_array($product->status, ['approved', 'pending_review'], true), 409);
        DB::transaction(function () use ($product, $media): void {
            $locked = Product::lockForUpdate()->findOrFail($product->id);
            abort_unless(in_array($locked->status, ['draft', 'rejected'], true), 409);
            $picture = $locked->media()->findOrFail($media->id);
            $picture->delete();
            DB::afterCommit(fn () => Storage::disk($picture->disk)->delete($picture->path));
        }, 3);

        return ApiResponse::success(['message' => 'Product media deleted.']);
    }

    private function authorizeProduct(User $user, SellerAccount $seller, Product $product): void
    {
        abort_unless($seller->users()->whereKey($user->id)->wherePivot('status', 'active')->exists(), 404);
        abort_unless($seller->status === 'approved' && $user->hasVerifiedEmail(), 403);
        abort_unless((int) $product->created_by_seller_account_id === (int) $seller->id, 404);
    }
}
