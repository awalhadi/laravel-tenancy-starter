<?php

namespace App\Services\V1\System\Role;

use App\Models\Permission;
use App\Models\Role;
use App\Services\V1\BaseService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Request;

class RoleService extends BaseService
{
    public function __construct(Role $model)
    {
        parent::__construct($model);
    }

    public function getAllRoles($searchKey)
    {

        return $this->model::when(!empty($searchKey),function($query) use ($searchKey) {
            $query->whereRaw('LOWER("name") like ?', ['%'.strtolower($searchKey).'%']);
        })->get();

    }

    /**
     * @param $data
     * @param null $id
     * @return Role
     * @throws \Throwable
     */
    public function storeOrUpdate($data, $id = null): Role
    {
        try {
            DB::beginTransaction();

            if ($id) {
                // Find Role
                $role = $this->model::findOrFail($id);

                // If role is assigned with auth user
                throw_if(auth()->user()->roles()->where('id', $role->id)->exists(), new \Exception('Your own role cannot be updated.', Response::HTTP_FORBIDDEN));

                // Role update
                $role->update([
                    'name' => $data['name']
                ]);
            } else {
                // Create
                $role = $this->model::create([
                    'name' => $data['name']
                ]);
            }

            // Assign permission
            $permissions = Permission::whereIn('id', $data['permissions'])->get();
            $role->syncPermissions($permissions);

            DB::commit();
            return $role;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * @param $id
     * @return bool
     * @throws \Throwable
     */
    public function delete($id): bool
    {
        try {
            $role = $this->model::findOrfail($id);

            // If role is assigned with auth user
            throw_if(auth()->user()->roles()->where('id', $role->id)->exists(), new \Exception('Your own role cannot be deleted.', Response::HTTP_FORBIDDEN));

            // Delete
            return $role->delete();
        } catch (\Exception $e) {
            $this->logErrorResponse($e);
        }
    }
}
