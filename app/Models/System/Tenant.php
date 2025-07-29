<?php

namespace App\Models\System;

use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;
use Stancl\Tenancy\Database\Concerns\MaintenanceMode;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains, SoftDeletes, MaintenanceMode;

    const STATUS_RUNNING = 'Running';
    const STATUS_DISABLED = 'Disabled';


    public static function getCustomColumns(): array
    {
        return [
            'id',
            'company_name',
            'user_id',
            'deleted_at',
        ];
    }

    /**
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ============== relations ==================>
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscriptions::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscriptions::class)->active();
    }
    public function hasActiveSubscription(): bool
    {
        return $this->activeSubscription()->exists();
    }
    public function getCurrentPlan(): Plan
    {
        $subscription = $this->activeSubscription()->first();
        return $subscription ? $subscription->plan : null;
    }
    // ============== end relations ===============>


}
