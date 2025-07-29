<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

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

    // ============ custom methods ============>
    public function getValueAsBoolean(): bool
    {
        return in_array(strtolower($this->value), ['true', '1', 'yes', 'on']);
    }

    public function getValueAsInteger(): int
    {
        return (int) $this->value;
    }

    public function getValueAsDate(): Carbon
    {
        return Carbon::parse($this->value);
    }
    // ============ end custom methods ============>

}
