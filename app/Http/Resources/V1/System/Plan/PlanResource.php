<?php

namespace App\Http\Resources\V1\System\Plan;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlanResource extends JsonResource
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
            'label' => $this->label,
            'is_free' => $this->is_free,
            'has_trial' => $this->has_trial,
            'trial_days' => $this->trial_days,
            'description' => $this->description,
            'status' => $this->status,
        ];
        if($this->relationLoaded('prices')){
            $data['prices'] = PlanPriceResource::collection($this->prices);
        }
        if($this->relationLoaded('features')){
            $data['features'] = PlanFeatureResource::collection($this->features);
        }

        return $data;
    }
}
