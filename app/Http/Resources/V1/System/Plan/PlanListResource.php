<?php

namespace App\Http\Resources\V1\System\Plan;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlanListResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'name' => $this->name,
            'status' => $this->status,
            'has_trial' => $this->has_trial,
            'trial_days' => $this->trial_days,
        ];
        return $data;
    }
}
