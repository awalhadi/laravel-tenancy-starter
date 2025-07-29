<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class SubscriptionUsage extends Model
{
    protected $guarded = ['id'];

    // ============== relations ===============>
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscriptions::class);
    }
    // ============== end relations ===============>
}
