<?php
namespace App\Traits\Models;

use App\Models\System\PlanPrice;

trait PlanPriceTrait
{
    // ========== methods ==========>
    public function calculateEndDate()
    {
        $has_trial = $this->plan->has_trial;
        $durationType = $this->duration_type;
        $durationInterval = $this->duration_interval;
        $startDate = now();
        if ($has_trial) {
            $startDate = $startDate->copy()->addDays($this->plan->trial_days);
        }
        if ($durationType === PlanPrice::DURATION_TYPE_DAYS) {
            return $startDate->addDays($durationInterval);
        } elseif ($durationType === PlanPrice::DURATION_TYPE_MONTHS) {
            return $startDate->addMonths($durationInterval);
        } elseif ($durationType === PlanPrice::DURATION_TYPE_YEARS) {
            return $startDate->addYears($durationInterval);
        }
    }
    // ========== end methods ==========>
}
