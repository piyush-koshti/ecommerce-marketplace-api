<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductModerationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['category:id,name', 'brand:id,name', 'variants', 'media:id,product_id,alt_text,sort_order'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->query('status')))
            ->latest();

        return ApiResponse::success($query->paginate(25));
    }

    public function preview(Product $product, int $image): StreamedResponse
    {
        $media = $product->media()->where('disk', 'public')->whereIn('mime_type', ['image/webp', 'image/png', 'image/jpeg'])->findOrFail($image);

        abort_unless($media->hasPreview(), 404);

        return Storage::disk('public')->response($media->path, null, ['Content-Type' => $media->mime_type, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function approve(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->status === 'pending_review', 409, 'Only submitted products can be approved.');
        $updated = Product::whereKey($product->id)->where('status', 'pending_review')->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'moderation_note' => null,
        ]);

        abort_unless($updated === 1, 409, 'Product has already been reviewed.');

        return ApiResponse::success($product->fresh());
    }

    public function reject(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->status === 'pending_review', 409, 'Only submitted products can be rejected.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        $updated = Product::whereKey($product->id)->where('status', 'pending_review')->update(['status' => 'rejected', 'moderation_note' => $data['reason']]);

        abort_unless($updated === 1, 409, 'Product has already been reviewed.');

        return ApiResponse::success($product->fresh());
    }

    public function setStatus(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['inactive', 'archived'])],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);
        $updated = Product::whereKey($product->id)->where('status', $product->status)->update([
            'status' => $data['status'],
            'moderation_note' => $data['reason'] ?? null,
        ]);

        abort_unless($updated === 1, 409, 'Product has already been reviewed.');

        return ApiResponse::success($product->fresh());
    }
}
