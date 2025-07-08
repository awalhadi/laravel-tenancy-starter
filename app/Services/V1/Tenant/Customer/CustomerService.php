<?php

namespace App\Services\V1\Tenant\Customer;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\V1\Tenant\User\UserInfoService;
use App\Utils\GlobalConstant;
use Illuminate\Http\Response;
use App\Services\V1\BaseService;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use App\Services\V1\Utils\FileUploadService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CustomerService extends BaseService
{
    private $fileUploadService, $userInfoService;

    public function __construct(User $model)
    {
        parent::__construct($model);

        $this->fileUploadService    = app(FileUploadService::class);
        $this->userInfoService      = app(UserInfoService::class);
    }

    public function getByColumnName(string $columnName, $value = null, $with = [])
    {
        try {
            return $this->model::where($columnName, $value)->with($with)->firstOrFail();
        } catch (\Exception $e) {
            $this->logErrorResponse($e);
        }
    }

    /**
     * @param array|string $with
     * @param string|null $status
     * @return LengthAwarePaginator
     */
    public function getPaginateData(array|string $with = [], string $status = null)
    {
        $search=Request('search');

        $query = $this->model::query()
            ->when(!empty($search),function($q) use ($search){
                $q->where(DB::raw('lower(first_name)'),'like','%'.strtolower($search).'%')
                    ->orWhere(DB::raw('lower(last_name)'),'like','%'.strtolower($search).'%')
                    ->orWhere(DB::raw('lower(email)'),'like','%'.strtolower($search).'%')
                    ->orWhere(DB::raw('lower(status)'),'like','%'.strtolower($search).'%')
                    ->orWhereRelation('roles',function($qu) use ($search){
                        $qu->where(DB::raw('lower(name)'),'like','%'.strtolower($search).'%');
                    });
            })
            ->whereNull('deleted_at')
            ->where('user_type', User::CUSTOMER)
            ->latest()
            ->with($with);

        //get default pagination from config if not provided
        $limit = request('per_page',ic_config('default_paginate'));

        //match works like switch case
        $query = match($status) {
            GlobalConstant::STATUS_ACTIVE => $query->active(),
            GlobalConstant::STATUS_INACTIVE => $query->inactive(),
            default => $query,
        };

        $limit = $limit ?? ic_config('default_paginate');

        return $query->paginate($limit);
    }

    public function getAll()
    {
        return $this->model::query()
            ->where('user_type', User::CUSTOMER)
            ->latest()->get();
    }

    public function getTrashCustomerList(array|string $with = [], string $status = null)
    {
        $search=Request('search');

        $query = $this->model::query()
            ->when(!empty($search),function($q) use ($search){
                $q->where(DB::raw('lower(first_name)'),'like','%'.strtolower($search).'%')
                    ->orWhere(DB::raw('lower(last_name)'),'like','%'.strtolower($search).'%')
                    ->orWhere(DB::raw('lower(email)'),'like','%'.strtolower($search).'%')
                    ->orWhere(DB::raw('lower(status)'),'like','%'.strtolower($search).'%')
                    ->orWhere('phone','like','%'.$search.'%');
            })
            ->onlyTrashed()
            ->latest('deleted_at')
            ->where('user_type', User::CUSTOMER)
            ->with($with);

        //get default pagination from config if not provided
        $limit = request('per_page',ic_config('default_paginate'));

        //match works like switch case
        $query = match($status) {
            GlobalConstant::STATUS_ACTIVE => $query->active(),
            GlobalConstant::STATUS_INACTIVE => $query->inactive(),
            default => $query,
        };

        return $query->paginate($limit);
    }

    public function getTotalCustomers()
    {
        return $this->model::where('user_type', User::CUSTOMER)->withTrashed()->pluck('id')->count();
    }

    /**
     * @param $data
     * @param $id
     * @return User|Model
     */
    public function storeOrUpdate($data, $id = null): User|Model
    {
        try {
//            DB::beginTransaction();

            // Upload avatar
            if(config('filesystems.default')=='s3') {
                $path = 'tenant/'. tenant()->id . '/' . User::TENANT_FILE_PATH;
            }else{
                $path = User::TENANT_FILE_PATH;
            }
            $requestAvatar = '';
            if (isset($data['avatar'])){
                $requestAvatar = $data['avatar'];

                // Upload avatar
                $fileName       = $this->fileUploadService->uploadFile($data['avatar'], $path);
                $data['avatar'] = $fileName;
            }

            if ($id) {
                // Find user
                $user = $this->model::with(['roles'])->where('user_type', User::CUSTOMER)->find($id);

                if(!$user) {
                    throw new \Exception('User not found', Response::HTTP_NOT_FOUND);
                }

                // unlink old file if exists
                if (isset($data['avatar']) && $user->avatar){
                    $this->fileUploadService->delete($path.'/'.$user->avatar);
                }

                // Update user
                $user->update($data);

                // If tenant admin, update data to central database

                if ($user->user_type == $this->model::ADMIN){
                    tenancy()->central(function ($tenant) use ($data, $requestAvatar) {
                        $tenantUser = $tenant->user;
                        $tenant->update([
                            'company_name'  => $data['company_name'],
                            'country'       => $data['country'],
                            'state'         => $data['state'],
                            'city'          => $data['city']
                        ]);

                        if ($tenantUser) {
                            if ($requestAvatar){
                                $data['avatar'] = $requestAvatar;
                            }
                            $systemUserService = app(\App\Services\V1\System\User\UserService::class);
                            $systemUserService->storeOrUpdate($data, $tenantUser->id);
                        }
                    });
                }
            } else {
                // Create user
                $data['user_type'] = User::CUSTOMER;
                $user = $this->model::create($data);

                // Send New User create
                if(checkToSendEmail('new_user')){

                    $login_link = 'https://' . tenant()->id . '.' . env('TENANT_APP_URL') . '/app/login';
                    $data['login_link'] = $login_link;

//                    $tenantEmailService=app(TenantEmailService::class);
//                    $tenantEmailService->createNewUser($data);
                }

            }

            $this->userInfoService->updateOrCreate($data, $user->id);
            // Sync roles
            if (isset($data['role'])){
                $role = Role::where('id', $data['role'])->first();
                $user->syncRoles($role);
            }
            //get user with password and remember_token
            $user = User::withTrashed()->where('id', $user->id)->first()
//                ->makeHidden(['verification_token', 'affiliate_user_id'])
                ->makeVisible(['password', 'remember_token']);

            //unset affiliate_user_id
            unset($user->affiliate_user_id);
            unset($user->verification_token);

//            DB::commit();
            return $user;
        } catch (\Exception $e) {
//            DB::rollBack();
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

            // Prevent deleting userself
            throw_if(auth()->id() == $id, new \Exception("You don't have the permission to delete yourself!", Response::HTTP_FORBIDDEN));

            // Delete user
            $user->delete();

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->logErrorResponse($e);
        }
    }

    public function forceDelete(int|string $ids)
    {
        try {
            DB::beginTransaction();
            if(config('filesystems.default')=='s3') {
                $path = 'tenant/'. tenant()->id . '/' . User::TENANT_FILE_PATH;
            }else{
                $path = User::TENANT_FILE_PATH;
            }
            // Get all trashed items
            $users = $this->model::query()
                ->onlyTrashed()
                ->whereIn('id', explode(',', $ids))
                ->get();

            foreach ($users as $user) {
                // Delete files if exists
                $this->fileUploadService->delete($path . '/' . $user->avatar);

                // Detach roles
                $user->roles()->detach();

                // Delete data permanently
                $user->forceDelete();
            }

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->logErrorResponse($e);
        }
    }

    /**
     * @return string
     */

    public function updateOtp($otp = null, $reset = false): string | null
    {
        $otp = $reset ? null : ($otp ?? rand(100000, 999999));

        // update otp for user
        $user = $this->model::where('email', request('email'))->first();
        $user->otp = $otp;
        $user->save();

        return $otp;
    }

    public function updateLastVisit()
    {
        tenancy()->central(function ($tenant) {
            $tenant->user->last_visit = now();
            $tenant->user->save();
        });
    }
}
