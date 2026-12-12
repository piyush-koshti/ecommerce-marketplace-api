<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentIntent extends Model
{
    protected $fillable = ['order_id', 'provider', 'provider_reference', 'status', 'amount', 'currency', 'provider_payload', 'checkout_session_id', 'cart_id', 'environment', 'method', 'attempt_id', 'amount_minor', 'provider_payment_id', 'failure_code', 'failure_description', 'authorized_at', 'captured_at', 'failed_at', 'reconciled_at'];

    protected function casts(): array
    {
        return ['provider_payload' => 'array', 'amount_minor' => 'integer', 'authorized_at' => 'datetime', 'captured_at' => 'datetime', 'failed_at' => 'datetime', 'reconciled_at' => 'datetime'];
    }

    public function checkout(): BelongsTo
    {
        return $this->belongsTo(CheckoutSession::class, 'checkout_session_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }
}
