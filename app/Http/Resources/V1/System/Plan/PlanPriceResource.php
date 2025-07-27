<?php

namespace App\Http\Resources\V1\System\Plan;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlanPriceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'regular_price' => $this->regular_price,
            'old_price' => $this->old_price,
            'currency' => $this->currency,
            'duration_type' => $this->duration_type,
            'duration_interval' => $this->duration_interval,
        ];
    }
}
