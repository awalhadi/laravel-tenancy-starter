<?php

namespace App\Services\V1\System\Role;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Collection;

class PermissionService
{
    public function __construct(Permission $model)
    {
        $this->model = $model;
    }

    /**
     * @return Collection
     */
    public function getPermissions(): Collection
    {
        return $this->model::where('permission_for', $this->model::PERMISSION_FOR_SYSTEM)->get();
    }

    public function getAllPermissions()
    {
        $allParents=$this->model::where(['permission_for'=> $this->model::PERMISSION_FOR_SYSTEM,'parent_id'=>null])->get(['id','name']);
        $allPermission=[];
        foreach($allParents as $key =>$parent)
        {
            $allChildren=$allParents=$this->model::where(['permission_for'=> $this->model::PERMISSION_FOR_SYSTEM,'parent_id'=>$parent->id])->get(['id','parent_id','name']);

            if($allChildren)
            {
                $parent['child']=$allChildren;
            }else{
                $parent['child']=[];
            }
            array_push($allPermission,$parent);
        }
        return $allPermission;
    }

    /**
     * @param array|string $with
     * @return Collection
     */
    public function getTenantPermissions(array|string $with = []): Collection
    {
        return $this->model::where('permission_for', $this->model::PERMISSION_FOR_TENANT)
            ->where('guard_name', $this->model::PERMISSION_FOR_TENANT)
            ->whereNull('parent_id')
            ->with($with)
            ->get();
    }
}
