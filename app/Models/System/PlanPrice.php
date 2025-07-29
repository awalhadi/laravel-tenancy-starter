<?php

namespace App\Models\System;

use App\Traits\Models\PlanPriceTrait;
use Illuminate\Database\Eloquent\Model;

class PlanPrice extends Model
{
    use PlanPriceTrait;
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

    // ========== constants ==========>
    const DURATION_TYPE_DAYS = 'days';
    const DURATION_TYPE_MONTHS = 'months';
    const DURATION_TYPE_YEARS = 'years';
    // ========== end constants ==========>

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
    // ========== end relations ==========>


}
