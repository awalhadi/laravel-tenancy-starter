<?php

namespace App\Http\Resources\V1\System\User;

use App\Http\Resources\V1\System\Role\PermissionResource;
use App\Http\Resources\V1\System\Role\RoleResource;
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
    
        return [
            'id'          => $this->id,
            'first_name'  => $this->first_name,
            'last_name'   => $this->last_name,
            'email'       => $this->email,
            'phone'       => $this->phone,
            'avatar'      => $this->avatar ? getSharedFileForTenant(User::SYSTEM_FILE_PATH, $this->avatar) : getDefaultImage(),
            'status'      => $this->status,
            'user_type'   => $this->user_type,
            'created_at'  => $this->created_at,
            'updated_at'  => $this->updated_at,
            'first_login'  => $this->first_login ? Carbon::parse($this->first_login)->format('Y-m-d h:ia') : '-',
            'last_login'  => $this->last_login ? Carbon::parse($this->last_login)->format('Y-m-d h:ia') : '-',
            'last_visit'  => $this->last_visit ? Carbon::parse($this->last_visit)->format('Y-m-d h:ia') : '-',
            'is_email_verified' => $this->email_verified_at ? true : false,
            'roles'       => RoleResource::collection($this->whenLoaded('roles')),
            'permissions' => count($this->getPermissionsViaRoles()) > 0 ? PermissionResource::collection($this->getPermissionsViaRoles()) : PermissionResource::collection($this->whenLoaded('permissions')),
            'force_plan'  => $this->whenLoaded('force_plan'),
            'company'     =>$this->whenLoaded('tenant')
        ];
    }
}
