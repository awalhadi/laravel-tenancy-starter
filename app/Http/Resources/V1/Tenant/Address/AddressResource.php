<?php

namespace App\Http\Resources\V1\Tenant\Address;

use App\Http\Resources\V1\Tenant\Role\PermissionResource;
use Illuminate\Http\Resources\Json\JsonResource;

class AddressResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'id'                        => $this->id,
            'addressable_id'            => $this->addressable_id,
            'addressable_type'          => $this->addressable_type,
            'first_name'                => $this->first_name,
            'last_name'                 => $this->last_name,
            'email'                     => $this->email,
            'phone'                     => $this->phone,
            'address_1'                 => $this->address_1,
            'address_2'                 => $this->address_2,
            'country'                   => $this->country,
            'state'                     => $this->state,
            'city'                      => $this->city,
            'zip_code'                  => $this->zip_code,
            'short_address'             => $this->short_address,
            'is_default'                => $this->is_default,
            'status'                    => $this->status,
            'address_type'              => $this->address_type,
            'created_at'                => $this->created_at,
            'updated_at'                => $this->updated_at,

        ];
    }
}
