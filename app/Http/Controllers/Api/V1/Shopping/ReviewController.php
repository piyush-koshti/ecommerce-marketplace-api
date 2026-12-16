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
        $data = $request->validate(['status' => ['required', 'in:approved,rejected'], 'reason' => ['required_if:status,rejected', 'nullable', 'string', 'max:500']]);
        abort_unless(DB::table('product_reviews')->where('id', $review)->where('status', 'pending')->where('user_id', '!=', $request->user()->id)
            ->update($data + ['moderator_id' => $request->user()->id, 'updated_at' => now()]), 409);

        return ApiResponse::success($data);
    }
}
