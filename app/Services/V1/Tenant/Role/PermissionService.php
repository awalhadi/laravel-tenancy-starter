<?php

namespace App\Services\V1\Tenant\Role;

use App\Models\Permission;
use App\Services\V1\BaseService;
use App\Services\V1\Tenant\Role\PermissionService as TenantPermissionService;

class PermissionService extends BaseService
{
    public function __construct(Permission $model)
    {
        $this->model = $model;
    }

    public function get($id = null, $with = [])
    {
        // try {
        //     if ($id) {
        //         return $this->model::with($with)->findOrFail($id);
        //     } else {
        //         return $this->model::with($with)->get();
        //     }
        // } catch (\Exception $e) {
        //     $this->logErrorResponse($e);
        // }
        $allParents=$this->model::where(['parent_id'=>null])->get(['id','name']);
        $allPermission=[];
        foreach($allParents as $key =>$parent)
        {
            $allChildren=$allParents=$this->model::where(['parent_id'=>$parent->id])->get(['id','parent_id','name']);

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

    public function createAllNewPermissions($tenant_permissions)
    {
        foreach ($tenant_permissions as $tenant_permission) {
            $parent = $this->model::updateOrCreate([
                'name' => $tenant_permission->name
            ],[
                'name' => $tenant_permission->name,
                'guard_name' => 'web'
            ]);

            foreach ($tenant_permission->childs as $child) {
                $this->model::updateOrCreate([
                        'parent_id' => $parent->id,
                        'name'      => $child->name
                ],[
                        'parent_id' => $parent->id,
                        'name'      => $child->name,
                        'guard_name' => 'web'
                ]);
            }
        }
    }
}
