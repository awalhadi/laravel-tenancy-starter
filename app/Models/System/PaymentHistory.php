<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;
use App\Models\System\Subscriptions;

class PaymentHistory extends Model
{
    protected $guarded = ['id'];

    // ========== constants ==========>
    const STATUS_PAID = 'paid';
    const STATUS_PENDING = 'pending';
    const STATUS_FAILED = 'failed';
    // ========== end constants ==========>

    // ========== relations ==========>
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscriptions::class, 'subscription_id');
    }
    // ========== end relations ==========>
}
