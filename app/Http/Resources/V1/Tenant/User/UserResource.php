<?php

namespace App\Http\Resources\V1\Tenant\User;

use App\Http\Resources\V1\Tenant\Address\AddressResource;
use App\Http\Resources\V1\Tenant\Role\PermissionResource;
use App\Http\Resources\V1\Tenant\Role\RoleResource;
use App\Models\City;
use App\Models\Country;
use App\Models\State;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {

        $data = [
            'id'          => $this->id,
            'name'        => $this->first_name . ' ' . $this->last_name,
            'first_name'  => $this->first_name,
            'last_name'   => $this->last_name,
            'email'       => $this->email,
            'phone'       => $this->phone,
            'avatar'      => $this->avatar ? getTenantStorageFile(User::TENANT_FILE_PATH, $this->avatar) : getDefaultImage(),
            'status'      => $this->status,
            'is_first_login'=>$this->is_first_login,
            'user_type'   => $this->user_type??'kkk',

            'created_at'  => Carbon::parse($this->created_at)->format('Y-m-d H:i:s'),
            'updated_at'  => Carbon::parse($this->updated_at)->format('Y-m-d H:i:s'),

            'user_info'   => $this->whenLoaded('user_info', function () {
                return [
                    'id'          => $this->user_info->id,
                    'company'     => $this->user_info->company,
                    'gender'      => $this->user_info->gender,
                    'designation' => $this->user_info->designation,

                    'created_at'=>$this->user_info->created_at,
                    'updated_at'=>$this->user_info->updated_at
                ];
            }),
            'roles'       => RoleResource::collection($this->whenLoaded('roles')),
            'permissions' => count($this->getPermissionsViaRoles()) > 0 ? PermissionResource::collection($this->getPermissionsViaRoles()) : PermissionResource::collection($this->whenLoaded('permissions')),

            'addresses'     => AddressResource::collection($this->whenLoaded('addresses')),

        ];



        if ($this->user_type == 'admin') {
            $data['tenant'] = tenancy()->central(function($tenant) {

                $country_id = '';
                $state_id = '';
                $city_id = '';

                if(isset($tenant->country) && $tenant->country != "Not Detected") {
                    $country_id = Country::where('name', $tenant->country)->first()?->id;
                }

                if(isset($tenant->state)) {
                    $state_id = State::where('name', $tenant->state)->first()?->id;
                }

                if(isset($tenant->city)) {
                    $city_id = City::where('name', $tenant->city)->first()?->id;
                }

                return  [
                    'company_name' => $tenant->company_name,
                    'country' => $tenant->country == "Not Detected" ? "" : $tenant->country,
                    'country_id' => $country_id,
                    'state' => $tenant->state,
                    'state_id' => $state_id,
                    'city' => $tenant->city,
                    'city_id' => $city_id,
                ];
            });
         }

        return $data;
    }
}
