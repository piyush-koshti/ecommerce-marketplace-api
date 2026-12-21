<?php

namespace App\Http\Controllers\Api\V1\Shopping;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    private function purchase(int $user, Product $product): ?int
    {
        abort_unless($product->status === 'approved', 404);

        return DB::table('order_items as i')
            ->join('product_variants as v', 'v.id', '=', 'i.product_variant_id')
            ->join('seller_orders as s', 's.id', '=', 'i.seller_order_id')
            ->join('orders as o', 'o.id', '=', 's.order_id')
            ->join('shipment_items as si', 'si.order_item_id', '=', 'i.id')
            ->join('shipments as sh', 'sh.id', '=', 'si.shipment_id')
            ->whereColumn('sh.seller_order_id', 's.id')->where('sh.status', 'delivered')->where('si.quantity', '>', 0)
            ->where('o.user_id', $user)->where('v.product_id', $product->id)->where('s.status', 'delivered')
            ->orderByDesc('i.id')->value('i.id');
    }

    public function mine(Request $request, Product $product): JsonResponse
    {
        $user = $request->user()->id;

        return ApiResponse::success(['eligible' => $this->purchase($user, $product) !== null, 'review' => DB::table('product_reviews')
            ->where('user_id', $user)->where('product_id', $product->id)->first(['rating', 'body', 'status', 'reason'])])->header('Cache-Control', 'no-store');
    }

    public function save(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'body' => ['required', 'string', 'max:2000']]);
        $user = $request->user()->id;
        $item = $this->purchase($user, $product);
        abort_unless($item, 403, 'A delivered purchase is required.');
        $key = ['user_id' => $user, 'product_id' => $product->id];
        $values = $data + ['order_item_id' => $item, 'status' => 'pending', 'moderator_id' => null, 'reason' => null, 'updated_at' => now()];
        $creating = $request->isMethod('post');
        if ($creating) {
            abort_unless(DB::table('product_reviews')->insertOrIgnore($key + $values + ['created_at' => now()]), 409, 'Edit your existing review.');
        } else {
            abort_unless(DB::table('product_reviews')->where($key)->exists(), 404);
            DB::table('product_reviews')->where($key)->update($values);
        }

        return ApiResponse::success(['status' => 'pending'], $creating ? 201 : 200);
    }

    public function pending(): JsonResponse
    {
        return ApiResponse::success(DB::table('product_reviews as r')->join('products as p', 'r.product_id', '=', 'p.id')
            ->where('r.status', 'pending')->orderBy('r.id')->paginate(20, ['r.id', 'p.name', 'r.body', 'r.rating']));
    }

    public function moderate(Request $request, int $review): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected,hidden'], 'reason' => ['required_if:status,rejected,hidden', 'nullable', 'string', 'max:500']]);
        DB::transaction(function () use ($request, $review, $data): void {
            $row = DB::table('product_reviews')->lockForUpdate()->find($review);
            abort_unless($row && $row->user_id !== $request->user()->id, 409);
            $allowed = match ($row->status) {
                'pending', 'hidden' => ['approved', 'rejected'],
                'approved' => ['hidden'],
                default => [],
            };
            abort_unless(in_array($data['status'], $allowed, true), 409);
            if ($request->routeIs('admin.rating.review')) {
                abort_unless(hash_equals(self::revision($row), (string) $request->input('revision')), 409);
            }
            $seller = DB::table('order_items as i')->join('seller_orders as s', 's.id', '=', 'i.seller_order_id')
                ->where('i.id', $row->order_item_id)->value('s.seller_account_id');
            abort_if($request->user()->sellerAccounts()->whereKey($seller)->exists(), 403);
            $actor = $request->user()->id;
            DB::table('product_reviews')->where('id', $review)->update($data + ['reason' => null, 'moderator_id' => $actor, 'updated_at' => now()]);
            DB::table('catalogue_moderation_events')->insert($data + ['actor_id' => $actor, 'product_review_id' => $review, 'previous' => $row->status, 'created_at' => now()]);
        });

        return ApiResponse::success($data);
    }

    public static function revision(\stdClass $row): string
    {
        return hash('sha256', json_encode([$row->id, $row->body, $row->rating, $row->status, $row->updated_at], JSON_THROW_ON_ERROR));
    }
}
