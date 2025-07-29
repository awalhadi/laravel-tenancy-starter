<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use App\Utils\GlobalConstant;
use App\Models\System\PlanFeature;

class Plan extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'is_free' => 'boolean',
        'has_trial' => 'boolean',
    ];

    // ========== relations ==========>

    public function features()
    {
        return $this->hasMany(PlanFeature::class);
    }

    public function prices()
    {
        return $this->hasMany(PlanPrice::class);
    }
    // =========end relations ==========>

    // =================== scopes ===================>
    public function scopeActive($query)
    {
        return $query->where('status', GlobalConstant::STATUS_ACTIVE);
    }
    // =================== end scopes ===================>


}
