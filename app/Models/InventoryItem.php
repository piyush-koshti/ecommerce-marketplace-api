<?php

namespace App\Models;

use App\Notifications\LowStockNotification;
use App\Services\OrderNotices;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
