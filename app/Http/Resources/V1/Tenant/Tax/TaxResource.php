<?php

namespace App\Http\Resources\V1\Tenant\Tax;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaxResource extends JsonResource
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
            'name' => $this->name,
            'type' => $this->type,
            'rate' => $this->rate,
            'expired_at' => $this->expired_at,
            'status' => $this->status,
        ];
    }
}
