<?php

namespace App\Models;

use App\Notifications\LowStockNotification;
use App\Services\OrderNotices;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class InventoryItem extends Model
{
    protected $fillable = [
        'seller_offer_id', 'quantity_on_hand', 'quantity_reserved', 'quantity_damaged',
        'quantity_returned', 'quantity_in_transit', 'low_stock_threshold', 'lock_version',
    ];

    protected function casts(): array
    {
        return [
            'quantity_on_hand' => 'integer', 'quantity_reserved' => 'integer',
            'quantity_damaged' => 'integer', 'quantity_returned' => 'integer',
            'quantity_in_transit' => 'integer', 'low_stock_threshold' => 'integer',
            'lock_version' => 'integer',
        ];
    }

    /** @param array{quantity_change:int|string,reason:string,reference_type?:?string,reference_id?:?string} $data */
    public static function adjustStock(SellerOffer $offer, User $actor, array $data, ?int $version = null): self
    {
        return DB::transaction(function () use ($offer, $actor, $data, $version): self {
            $item = InventoryItem::where('seller_offer_id', $offer->id)->lockForUpdate()->firstOrFail();
            if ($version !== null) {
                abort_unless($item->lock_version === $version, 409, 'Inventory changed. Review the current count.');
                abort_if($item->movements()->where('reference_type', 'admin_correction')->where('reference_id', $data['reference_id'])->lockForUpdate()->first(), 409, 'Correction already recorded.');
                $reserved = DB::table('stock_reservations')->where('inventory_item_id', $item->id)->where('status', 'reserved')->lockForUpdate()->get(['quantity'])->sum('quantity');
                abort_unless($reserved === $item->quantity_reserved, 409, 'Reconcile reservations before correcting stock.');
            }
            $before = $item->quantity_on_hand;
            $beforeAvailable = $item->available_quantity;
            $after = $before + $data['quantity_change'];
            if ($after > 4294967295 || $after < ($item->quantity_reserved + $item->quantity_damaged)) {
                abort(422, 'Adjustment is outside stock limits or would consume reserved or damaged units.');
            }

            $item->update([
                'quantity_on_hand' => $after,
                'lock_version' => $item->lock_version + 1,
            ]);

            $item->movements()->create([
                'actor_id' => $actor->id,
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
    }

    public function notifyThresholdCrossing(int $previous, int $previousLimit): void
    {
        $available = $this->available_quantity;
        if ($available > $this->low_stock_threshold || ($available === 0 ? $previous === 0 : $previous <= $previousLimit)) {
            return;
        }
        $offer = $this->offer;
        $seller = $offer->sellerAccount;
        if ($seller->status !== 'approved') {
            return;
        }
        $notices = app(OrderNotices::class);
        foreach ($seller->users()->wherePivot('status', 'active')->get() as $member) {
            if (! $member->hasVerifiedEmail() || ($member->pivot->membership_role !== 'owner' && ! $member->canForSeller($seller->id, 'inventory.view') && ! $member->canForSeller($seller->id, 'inventory.manage'))) {
                continue;
            }
            if ($notices->preferences($member->id)['in_app']) {
                $member->notify(new LowStockNotification($this->id, $offer->seller_sku, $available, $this->low_stock_threshold));
            }
            $notices->queue($member->id, "stock-$this->id-$this->lock_version", 'stock', [':sku' => $offer->seller_sku, ':status' => $available === 0 ? 'out of stock' : "low stock ($available remaining)"], externalOnly: true);
        }
    }

    public function scopeWithReconciliation(Builder $query): void
    {
        $query->selectSub(DB::table('stock_reservations')->whereColumn('inventory_item_id', 'inventory_items.id')->where('status', 'reserved')->selectRaw('COALESCE(SUM(quantity),0)'), 'active_holds')
            ->selectSub(DB::table('stock_movements')->whereColumn('inventory_item_id', 'inventory_items.id')->latest('id')->limit(1)->select('quantity_after'), 'last_count');
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(SellerOffer::class, 'seller_offer_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function getAvailableQuantityAttribute(): int
    {
        return max(0, $this->quantity_on_hand - $this->quantity_reserved - $this->quantity_damaged);
    }
}
