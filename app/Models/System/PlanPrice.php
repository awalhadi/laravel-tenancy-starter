<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;

class PlanPrice extends Model
{
    // ========== fillable ==========>
    protected $fillable = [
        'plan_id',
        'regular_price',
        'old_price',
        'currency',
        'duration_type',
        'duration_interval',
        'status',
        'order',
    ];

    // ========== cast ==========>
        protected $casts = [
            'status' => 'string',
            'regular_price' => 'double',
            'old_price' => 'double',
            'duration_interval' => 'integer',
            'duration_type' => 'string',
            'currency' => 'string',
        ];

    // ========== relations ==========>

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }
}
