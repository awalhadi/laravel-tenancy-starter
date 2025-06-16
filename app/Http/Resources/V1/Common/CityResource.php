<?php

namespace App\Http\Resources\V1\Common;

use Illuminate\Http\Resources\Json\JsonResource;

class CityResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'id'        => $this->id,
            'name'      => $this->name,
            'country'   => new CountryResource($this->whenLoaded('country')),
            'state'     => new StateResource($this->whenLoaded('state')),
            'status'    => $this->status,
            'latitude'  => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }
}
