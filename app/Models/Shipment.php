<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    protected $fillable = ['seller_order_id', 'carrier_name', 'tracking_number', 'status', 'shipped_at', 'delivered_at'];

    protected $appends = ['tracking_url'];

    public function getTrackingUrlAttribute(): ?string
    {
        $key = mb_strtolower(trim((string) $this->carrier_name));
        $template = config('marketplace.couriers', [])[$key] ?? null;
        if (! $this->tracking_number || ! is_string($template) || ! str_contains($template, '{tracking}') || ! preg_match('~^https://[a-zA-Z0-9.-]+/~D', $template)) {
            return null;
        }
        $url = str_replace('{tracking}', rawurlencode($this->tracking_number), $template);

        return filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }

    protected function casts(): array
    {
        return ['shipped_at' => 'datetime', 'delivered_at' => 'datetime'];
    }

    public function sellerOrder(): BelongsTo
    {
        return $this->belongsTo(SellerOrder::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }
}
