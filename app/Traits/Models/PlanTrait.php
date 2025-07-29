<?php
namespace App\Traits\Models;

use Carbon\Carbon;

trait PlanTrait
{
    // =================== custom methods ===================>
    public function hasFeature(string $featureName): bool
    {
        return $this->features()->where('name', $featureName)->exists();
    }

    // get trial end date
    public function getTrialEndDateFromNow()
    {
        if ($this->has_trial) {
            return now()->addDays($this->trial_days);
        } else {
            return null;
        }
    }
    // =================== end custom methods ===================>
}
