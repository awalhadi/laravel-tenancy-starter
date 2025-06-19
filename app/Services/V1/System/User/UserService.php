<?php

namespace App\Services\V1\System\User;

use App\Models\Role;
use App\Models\User;
use App\Services\V1\BaseService;
use App\Services\V1\Utils\FileUploadService;
use App\Utils\GlobalConstant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class UserService extends BaseService
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    public function getAllUsers($user_type = null)
    {
        return $this->model::query()
            ->when($user_type, function ($q) use ($user_type) {
                return $q->where('user_type', $user_type);
            })->get();
    }

    /**
     * @param array|string $with
     * @param string|null $status
     * @return LengthAwarePaginator
     */
    public function getPaginateData(array|string $with = [], string $status = null, string $searchKey = null)
    {
        $query = $this->model::query()
            ->where('user_type', $this->model::SYSTEM_USER)
            ->when(!empty($searchKey), function ($qu) use ($searchKey) {
                return $qu->where(function ($q) use ($searchKey) {
                    return $q->whereRaw('LOWER("first_name") like ?', ['%' . strtolower($searchKey) . '%'])
                        ->orWhereRaw('LOWER("last_name") like ?', ['%' . strtolower($searchKey) . '%'])
                        ->orWhereRaw('LOWER("email") like ?', ['%' . strtolower($searchKey) . '%'])
                        ->orWhereRaw('LOWER("status") like ?', ['%' . strtolower($searchKey) . '%'])
                        ->orWhereHas('roles', function ($qu) use ($searchKey) {
                            $qu->whereRaw('LOWER("name") like ?', ['%' . strtolower($searchKey) . '%']);
                        });
                });
            })
            ->with($with)
            ->latest();

        //get default pagination from config if not provided
        $limit = request('per_page', ic_config('default_paginate'));

        //match works like switch case
        $query = match ($status) {
            GlobalConstant::STATUS_ACTIVE => $query->active(),
            GlobalConstant::STATUS_INACTIVE => $query->inactive(),
            default => $query,
        };

        return $query->paginate($limit);
    }

    /**
     * @param $data
     * @param $id
     * @return User|Model
     */
    public function storeOrUpdate($data, $id = null): User|Model
    {
        try {
            DB::beginTransaction();

            // Upload avatar
            $fileUploadService = app(FileUploadService::class);
            if (isset($data['avatar'])) {
                // Upload avatar
                $fileName = $fileUploadService->uploadFile($data['avatar'], User::SYSTEM_FILE_PATH);
                $data['avatar'] = $fileName;
            }

            if ($id) {
                // Find user
                $user = $this->model::findOrFail($id);
                if($user->user_type==$this->model::SYSTEM_ADMIN)
                {
                    $data['user_type']=$this->model::SYSTEM_ADMIN;
                }
                // unlink old file if exists
                if (isset($data['avatar']) && $user->avatar) {
                    $fileUploadService->delete(User::SYSTEM_FILE_PATH .'/'. $user->avatar);
                }

                // Update user
                $user->update($data);
            } else {
                // Create user
                $user = $this->model::create($data);
            }

            // Assign or Update role
            if (isset($data['role'])) {
                $role = Role::findOrFail($data['role']);
                $user->syncRoles($role);
            }

            DB::commit();
            return $user;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->logErrorResponse($e);
        }
    }

    /**
     * @param $id
     * @return bool|void
     * @throws \Throwable
     */
    public function delete($id): bool
    {
        try {
            DB::beginTransaction();
            $user = $this->model::findOrfail($id);

            // User try to update other profile
            throw_if(auth()->id() == $id, new \Exception("You don't have the permission to delete yourself!", Response::HTTP_FORBIDDEN));

            // Detach role
            $user->roles()->detach();

            // Delete user
            $user->forceDelete();

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->logErrorResponse($e);
        }
    }

    public function updateOtp($reset = false): string|null
    {
        $otp = $reset ? null : rand(100000, 999999);

        // update otp for user
        $user = auth()->user();
        $user->otp = $otp;
        $user->save();

        //initialize tenant
        $tenant = auth()->user()->tenant;
        if ($tenant && !$reset) {
            tenancy()->initialize($tenant);

            $auth_service = new \App\Services\V1\Tenant\User\UserService(new User());
            $auth_service->updateOtp($otp, $reset);
            tenancy()->end();
        }

        return $otp;

    }

    public function getAllTenants()
    {
        $tenantAdmin=$this->model::withTrashed()->where('user_type',$this->model::TENANT_ADMIN)->with(['tenant'])->get();
        return $tenantAdmin;
    }
}
