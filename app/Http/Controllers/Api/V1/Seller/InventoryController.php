<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\SellerAccount;
use App\Models\SellerOffer;
use App\Models\User;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function show(Request $request, SellerAccount $sellerAccount, SellerOffer $offer): JsonResponse
    {
        $this->authorizeOffer($request->user(), $sellerAccount, $offer);

        $item = $offer->inventory()->select('inventory_items.*')
            ->selectSub(DB::table('stock_reservations')->whereColumn('inventory_item_id', 'inventory_items.id')->where('status', 'reserved')->selectRaw('COALESCE(SUM(quantity),0)'), 'active_holds')
            ->selectSub(DB::table('stock_movements')->whereColumn('inventory_item_id', 'inventory_items.id')->latest('id')->limit(1)->select('quantity_after'), 'last_count')->firstOrFail();
        $item->setAttribute('review_required', (int) $item->active_holds !== $item->quantity_reserved || $item->quantity_on_hand < $item->quantity_reserved + $item->quantity_damaged || ($item->last_count === null ? $item->quantity_on_hand !== 0 : (int) $item->last_count !== $item->quantity_on_hand));
        $item->setAttribute('movements', $item->movements()->latest('id')->paginate(20, ['movement_type', 'quantity_before', 'quantity_after', 'reason', 'created_at']));

        return ApiResponse::success($item)->header('Cache-Control', 'private, no-store');
    }

    public function adjust(Request $request, SellerAccount $sellerAccount, SellerOffer $offer): JsonResponse
    {
        $this->authorizeOffer($request->user(), $sellerAccount, $offer);
        $data = $request->validate([
            'quantity_change' => ['required', 'integer', 'not_in:0', 'between:-1000000,1000000'],
            'reason' => ['required', 'string', 'max:500'],
            'reference_type' => ['nullable', 'string', 'max:100'],
            'reference_id' => ['nullable', 'string', 'max:100'],
        ]);

        $inventory = DB::transaction(function () use ($offer, $request, $data) {
            $item = InventoryItem::where('seller_offer_id', $offer->id)->lockForUpdate()->firstOrFail();
            $before = $item->quantity_on_hand;
            $beforeAvailable = $item->available_quantity;
            $after = $before + $data['quantity_change'];
            if ($after < ($item->quantity_reserved + $item->quantity_damaged)) {
                abort(422, 'Adjustment would reduce stock below reserved and damaged quantities.');
            }

            $item->update([
                'quantity_on_hand' => $after,
                'lock_version' => $item->lock_version + 1,
            ]);

            $item->movements()->create([
                'actor_id' => $request->user()->id,
                'movement_type' => $data['quantity_change'] > 0 ? 'stock_in' : 'stock_out',
                'reason' => $data['reason'],
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'quantity_change' => abs($data['quantity_change']),
                'quantity_before' => $before,
                'quantity_after' => $after,
            ]);

            $item->notifyThresholdCrossing($beforeAvailable, $item->low_stock_threshold);

            return $item;
        }, 3);

        return ApiResponse::success($inventory);
    }

    public function threshold(Request $request, SellerAccount $sellerAccount, SellerOffer $offer): JsonResponse
    {
        $this->authorizeOffer($request->user(), $sellerAccount, $offer);
        $data = $request->validate(['low_stock_threshold' => ['required', 'integer', 'min:0', 'max:1000000']]);
        $item = DB::transaction(function () use ($offer, $data): InventoryItem {
            $item = $offer->inventory()->lockForUpdate()->firstOrFail();
            $old = $item->low_stock_threshold;
            $item->update($data + ['lock_version' => $item->lock_version + 1]);
            $item->notifyThresholdCrossing($item->available_quantity, $old);

            return $item;
        }, 3);

        return ApiResponse::success($item->fresh());
    }

    private function authorizeOffer(User $user, SellerAccount $seller, SellerOffer $offer): void
    {
        abort_unless($seller->users()->whereKey($user->id)->wherePivot('status', 'active')->exists(), 404);
        abort_unless((int) $offer->seller_account_id === (int) $seller->id, 404);
        abort_unless($user->canForSeller($seller->id, 'inventory.view') || $user->canForSeller($seller->id, 'inventory.manage'), 403);
    }
}
