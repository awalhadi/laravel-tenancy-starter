<?php

namespace App\Http\Resources\V1\System\Tenant;

use App\Http\Resources\V1\System\User\UserResource;
use App\Models\System\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class TenantResource extends JsonResource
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
            'id'           => $this->id,
            'user_id'       =>$this->user_id,
            'company_name' => $this->company_name,
            'is_disabled'  => $this->is_disabled ?? false,
            'country'      => $this->country == "Not Detected" ? "" : $this->country,
            'state'        => $this->state,
            'city'         => $this->city,
            'ip_address'   => $this->ip_address,
            'user_agent'   => $this->user_agent,

            'tenancy_db_name' => preg_replace('/^' . preg_quote(config('tenancy.database.prefix'), '/') . '/', '', $this->tenancy_db_name, 1),
            'status'       => $this->deleted_at ? Tenant::STATUS_DISABLED : Tenant::STATUS_RUNNING,
            'created_at'   => $this->created_at,
            'created_date'   => Carbon::parse($this->created_at)->format('Y-m-d h:ia'),
            'updated_at'   => $this->updated_at,
            'domains'      => $this->whenLoaded('domains'),
            'user'         => $this->whenLoaded('user', function () {
                return new UserResource($this->user);
            }),

        ];

        return  $data;

    }
}
