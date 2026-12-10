<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CheckoutRule extends Model
{
    protected $fillable = ['scope', 'type', 'code', 'coupon_code', 'settings'];

    protected function casts(): array
    {
        return ['scope' => 'integer', 'settings' => 'array'];
    }
}
