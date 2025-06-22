<?php

namespace App\Services\V1\Tenant\Role;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Response;
use App\Services\V1\BaseService;
use Illuminate\Support\Facades\DB;

class RoleService extends BaseService
{
    public function __construct(Role $model)
    {
        parent::__construct($model);
    }

    /**
     * @param $data
     * @param $id
     * @return void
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
                    'name'          => $data['name'],
                    'description'   => $data['description']??null
                ]);
            } else {
                // Create
                $role = $this->model::create([
                    'name'          => $data['name'],
                    'description'   => $data['description']??null
                ]);

                // Create New Role Email Notification
                if(checkToSendEmail('create_new_role'))
                {
                    $systemAdmin = User::where('user_type','admin')->first();
                }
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

    public function getRoles()
    {
        $search = Request('search');
        $query  = $this->model->query();

        $query->when(!empty($search),function($q) use ($search){
            $q->where(DB::raw('lower(name)'),'like','%'.strtolower($search).'%')
                ->orWhere(DB::raw('lower(description)'),'like','%'.strtolower($search).'%');
        });

        $data   = $query->latest()->get();
        return $data;
    }
}
