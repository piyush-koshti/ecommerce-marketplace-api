<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = ['order_number', 'user_id', 'checkout_session_id', 'status', 'payment_status', 'payment_method', 'currency', 'subtotal', 'discount_total', 'shipping_total', 'tax_total', 'grand_total', 'shipping_address_snapshot', 'billing_address_snapshot', 'pricing_snapshot', 'guest_email', 'placed_at'];

    protected function casts(): array
    {
        return ['shipping_address_snapshot' => 'array', 'billing_address_snapshot' => 'array', 'pricing_snapshot' => 'array', 'placed_at' => 'datetime'];
    }

    public function includedGst(): ?string
    {
        $additional = $this->pricing_snapshot['exclusive_tax_total'] ?? null;
        if (! is_numeric($additional) || ! is_numeric($this->tax_total) || $additional > $this->tax_total || $additional < 0) {
            return null;
        }

        return number_format((float) $this->tax_total - (float) $additional, 2, '.', '');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function checkout(): BelongsTo
    {
        return $this->belongsTo(CheckoutSession::class, 'checkout_session_id');
    }

    public function sellerOrders(): HasMany
    {
        return $this->hasMany(SellerOrder::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class);
    }

    public function paymentIntents(): HasMany
    {
        return $this->hasMany(PaymentIntent::class);
    }
}
