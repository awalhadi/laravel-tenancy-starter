<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;

class PlanFeature extends Model
{
    // ========== fillable ==========>
    protected $fillable = [
        'plan_id',
        'name',
        'value',
        'description',
        'type',
        'status',
        'order',
    ];

    // ========== cast ==========>
    protected $casts = [
        'status' => 'string',
        'type' => 'string',
    ];

    // ========== relations ==========>
    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }
    // =========end relations ==========>
}
