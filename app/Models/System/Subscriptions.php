<?php

namespace App\Models\System;

use App\Utils\GlobalConstant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Subscriptions extends Model
{
    use SoftDeletes;
    protected $guarded = ['id'];

    protected $casts = [
        'started_at' => 'datetime',
        'ends_at' => 'datetime',
        'trial_ends_at' => 'datetime',
        'canceled_at' => 'datetime',
        'renewal_date' => 'datetime',
    ];

    // ============== constants =================>
    const STATUS_ACTIVE = 'active';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_EXPIRED = 'expired';
    const STATUS_ON_TRIAL = 'on_trial';
    // ============== end constants ===============>

    // ============== relations =================>
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function planPrice(): BelongsTo
    {
        return $this->belongsTo(PlanPrice::class, 'plan_price_id');
    }

    public function gateway(): BelongsTo
    {
        return $this->belongsTo(PlanGateway::class, 'plan_gateway_id');
    }

    public function paymentHistories(): HasMany
    {
        return $this->hasMany(PaymentHistory::class, 'subscription_id');
    }

    // ============== end relations ===============>

    // ============== scopes =================>
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->where('canceled_at', null)
            ->where('ends_at', '>', now())
            ->orWhere('trial_ends_at', '>', now());
    }
    public function scopeExpired($query)
    {
        return $query->where('ends_at', '<=', now());
    }

    public function scopeOnTrial($query)
    {
        return $query->whereNotNull('trial_ends_at')
                    ->where('trial_ends_at', '>', now());
    }
    // ============== end scopes ===============>

    // ============== methods =================>
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE &&
            $this->ends_at > now() &&
            $this->canceled_at === null &&
            (!$this->trial_ends_at || $this->trial_ends_at > now());
    }

    public function isOnTrial(): bool
    {
        return $this->trial_ends_at &&
            $this->trial_ends_at > now();
    }

    public function isExpired(): bool
    {
        return $this->ends_at < now() && $this->trial_ends_at < now();
    }

    public function isCanceled(): bool
    {
        return $this->canceled_at && $this->canceled_at > now();
    }

    public function canUseFeature(string $featureName, int $requestedUsage = 1): bool
    {
        $feature = $this->plan->features()->where('name', $featureName)->first();
        if (!$feature) {
            return false;
        }

        if ($feature->type === 'boolean') {
            return $feature->getValueAsBoolean();
        }elseif ($feature->type === 'limit') {
            $currentUsage = $this->getCurrentUsage($featureName);
            $limit = $feature->getValueAsInteger();
            if($requestedUsage){
                return ($currentUsage + $requestedUsage) <= $limit;
            }
            return $currentUsage <= $limit;
        }elseif ($feature->type === 'date') {
            $currentUsage = Carbon::parse($this->getCurrentUsage($featureName));
            $limit = $feature->getValueAsDate();
            if($requestedUsage){
                // get days as requested usage for date feature
                $nextUsage = $currentUsage->copy()->addDays($requestedUsage);
                return $nextUsage->lte($limit);
            }
            return $currentUsage->lte($limit);
        }

        return true;
    }

    // getCurrentUsage
    public function getCurrentUsage(string $featureName): int
    {
        $feature = $this->plan->features()->where('name', $featureName)->first();
        if (!$feature) {
            return 0;
        }

        $usage = $this->usage()
            ->where('plan_feature_id', $feature->id)
            ->where('period_start', '<=', now())
            ->where('period_end', '>=', now())
            ->first();
        return $usage ? $usage->used : 0;
    }


    public function incrementUsage(string $featureName, int $amount = 1): void
    {
        $feature = $this->plan->features()->where('name', $featureName)->first();

        $currentUsage = $this->getCurrentUsage($featureName);
        $newUsage = $currentUsage;
        if($feature->type === 'limit'){
            $newUsage = $currentUsage + $amount;
        }elseif($feature->type === 'date'){
            $newUsage = Carbon::parse($currentUsage)->addDays($amount);
        }

        $this->usage()->updateOrCreate([
            'plan_feature_id' => $feature->id,
        ], [
            'used' => $newUsage,
        ]);
    }

    // ============== end methods ===============>
}
