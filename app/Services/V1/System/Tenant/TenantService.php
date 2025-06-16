<?php

namespace App\Services\V1\System\Tenant;

use App\Jobs\V1\RabbitmqJobs\Tenant\S3FileSize\MoveFilesOnTenantDomainChangeJob;
use App\Jobs\V1\RabbitmqJobs\Tenant\S3FileSize\S3FilesDeleteJob;
use App\Models\V1\System\Setting;
use App\Services\V1\Tenant\Settings\TenantSettingsService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Request;
use Carbon\Carbon;
use App\Models\V1\User;
use Laravel\Passport\Client;
use App\Models\V1\Permission;
use App\Models\V1\System\Tenant;
use App\Services\V1\BaseService;
use App\Models\V1\System\Language;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Services\V1\System\Role\PermissionService;
use App\Services\V1\System\Settings\Language\LanguageService;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedById;
use App\Services\V1\RabbitmqJobDispatcher\SystemJobDispatcherService;
use App\Services\V1\System\User\UserService as SystemUserService;
use App\Services\V1\Tenant\Role\PermissionService as TenantPermissionService;
use App\Services\V1\Tenant\User\UserService as TenantUserService;

class TenantService extends BaseService
{
    public function __construct(
        Tenant $model,
        private SystemJobDispatcherService $systemJobDispatcherService,
        private SystemUserService $systemUserService,
        private TenantUserService $tenantUserService,
    ) {
        parent::__construct($model);
    }

    /**
     * @param array|string $with
     * @param string|null $status
     * @return LengthAwarePaginator
     */
    public function getPaginate(array|string $with = []): LengthAwarePaginator
    {
        $trash = request('trashed') && request('trashed') == 'true' ? true : false;
        $query = $this->model::query()
            ->when(auth()->user()->user_type == User::TENANT_ADMIN, function ($q) {
                return $q->where('user_id', auth()->id());
            })
            ->when($trash, function ($q) {
                return $q->whereJsonContains('data', [
                    'is_disabled' => true,
                ]);
            })
            ->when(!$trash, function ($q) {
                // false or null
                return $q->whereJsonDoesntContain('data', [
                    'is_disabled' => true,
                ]);
            })
            ->when(request('country') && request('country') != '', function ($q) {
                return $q->whereJsonContains('data', [
                    'country' => request('country'),
                ]);
            })
            ->when(request('subscriptionEnd') && request('subscriptionEnd') == 'true', function ($q) {
                return $q->whereHas('currentPlan', function ($query) {
                    $todayDate = Carbon::now()->format('Y-m-d');
                    $addFiveDat = Carbon::now()->addDay(5)->format('Y-m-d');
                    $query->whereBetween('end_at', [$todayDate, $addFiveDat]);
                });
            })
            ->when(request('type') && request('type') != '', function ($q) {
                return $q->whereHas('currentPlan', function ($query) {
                    $type = request('type') == 'ltd' ? ['ltd'] : ['monthly','yearly'];
                    $query->whereIn('interval', $type);
                });
            })
            ->when($search = strtolower(trim(request()->search)), function ($qu) use ($search) {
                return $qu->where(function ($q) use ($search) {
                    return $q->where('id', 'like', "%{$search}%")
                        ->orWhereRelation('user', function ($q) use ($search) {
                            return $q->whereRaw("LOWER(first_name || ' ' || last_name) LIKE ?", ['%' . $search . '%'])
                                ->orWhereRaw('LOWER("email") like ?', [$search . '%']);
                        })
                        ->orWhereRelation('domains', 'domain', 'like', "%{$search}%");
                });
            })
            ->with($with)
            ->when((request('sort_by_storage') && !empty(request('sort_by_storage'))), function ($q) {
                $order = request('sort_by_storage') ?? 'asc';
                // json data from data column key storage_use
                return $q->orderByRaw('CAST(data->>\'storage_use\' AS DECIMAL) ' . $order);
            })->when((empty(request('sort_by_storage')) || request('sort_by_storage') == ''), function ($q) {
                return $q->orderBy('created_at', 'desc');
            })->when(request('source') && request('source') != '', function ($q) {
                // appSumoCodes relation exists on user
                $source = request('source');

                if ($source == 'app_sumo')
                    return $q->whereHas('user.appSumoCodes');
                else if ($source == 'web')
                    return $q->whereDoesntHave('user.appSumoCodes');
            });

        //get default pagination from config if not provided
        $limit = request('per_page', ic_config('default_paginate'));




        return $query->paginate($limit);
    }

    /**
     * @param string $tenant_name
     * @param string $company_name
     * @param User $user
     * @return Tenant
     * @throws TenantCouldNotBeIdentifiedById
     */
    public function storeTenantAndDomain(string $tenant_name, string $company_name, User $user): Tenant
    {
        try {
            // Create tenant
            $db_name = str_replace('-', '_', $tenant_name);
            $tenant = $this->model::create([
                'id'           => $tenant_name,
                'company_name' => $company_name,
                'user_id'      => $user->id,
                'tenancy_db_name' => config('tenancy.database.prefix')."$db_name",
                'is_disabled'  => false,
                'country' => request('country') ?? 'Not Detected',
                'city' => request('city') ?? '',
                'state' => request('state') ?? '',
                'ip_address' => request('ip_address') ?? '',
                'user_agent' => request('user_agent') ?? ''
            ]);

            try {
                DB::beginTransaction();
                // Create subdomain
                $central_domain = config('tenancy.central_domains')[0];
                $domain = $tenant_name . '.' . $central_domain;
                $tenant->domains()->create([
                    'domain' => $domain,
                ]);

                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

            // Create tenant admin and Copy central data to tenant database
            $oath_clients = Client::all()->each(fn ($oath_client) => $oath_client->makeVisible(['secret']));
            $tenant_permissions = app(PermissionService::class)->getTenantPermissions('childs');

            $languages = app(LanguageService::class)->get();

            $_tenant = $tenant->toArray();
            $_tenant['tenancy_db_name'] = config('tenancy.database.product_service_prefix')."$db_name";

            //get user with password and remember_token
            $user = User::withTrashed()->where('id', $user->id)->first()
//                ->makeHidden(['verification_token', 'affiliate_user_id'])
                ->makeVisible(['password', 'remember_token']);

            //unset affiliate_user_id
            unset($user->affiliate_user_id);
            unset($user->verification_token);

            // Dispatch job to other microservice
            $this->systemJobDispatcherService->tenantCreatedJob(
                $user->toArray(),
                $_tenant,
                $oath_clients->toArray(),
                $tenant_permissions->toArray()
            );

            tenancy()->initialize($tenant);
            try {
                DB::beginTransaction();
                // Create tenant admin
                // Todo: Move to service
                $tenantAdmin = $user->replicate()->toArray();
                $tenantAdmin['password'] = $user->password;
                $tenantAdmin['user_type'] = User::ADMIN;

                $user = User::create($tenantAdmin); //Todo: move to service

                //  Create Settings
                Setting::create([
                    'key' => 'general-settings',
                    'value' => [
                        'title' => $company_name
                    ]
                ]);

                // setting the tenant dashboard sections &  widgets for the first time
                $tenant_setting_service = app(TenantSettingsService::class);

                $tenant_setting_service->setDashboardWigets();


                // Todo: give permission when subscribe
                // Create tenant permissions
                try {
                    app(TenantPermissionService::class)->createAllNewPermissions($tenant_permissions);
                } catch (\Exception $e) {
                    logger($e);
                }


                // Assign permissions to admin
                //                $permissions = Permission::pluck('id');
                $permissions = Permission::all();
                $user->givePermissionTo($permissions);

                // Create passport clients
                foreach ($oath_clients as $oath_client) {
                    $secret = $oath_client->secret;
                    $oath_client = $oath_client->toArray();
                    $oath_client['secret'] = $secret;
                    Client::create($oath_client);
                }





                // Store languages
                Language::insert($languages->toArray());

                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
            tenancy()->end();

            return $tenant;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function storeOrUpdate($data, $id = null)
    {
        try {
            if ($id) {
                $tenant = $this->get($id, ['user', 'domains']);
                $request_domain = str_replace('.' . env('APP_DOMAIN'), '', $data['domain']);

                // Check the domain is already exists
                if ($id != $data['domain'] && $this->model::find($request_domain)) {
                    throw new \Exception(trans('Domain already exists'), 422);
                }

                if ($tenant) {
                    $user = $tenant->user;

                    // Update user data
                    $this->systemUserService->storeOrUpdate($data, $user->id);

                    // Update to tenant database
                    tenancy()->initialize($tenant);
                    $tenant_user = $this->tenantUserService->getByColumnName('email', $user->email);
                    $this->tenantUserService->storeOrUpdate($data, $tenant_user->id);
                    tenancy()->end();

                    // Update tenant id and domain to tenant database
                    if ($id != $request_domain) {

                        $tenant->id = $request_domain;
                        $tenant->company_name = $data['company_name'];
                        $tenant->save();

                        $sub_domains = $tenant->domains;
                        foreach ($sub_domains as $sub_domain) {
                            if (str_contains($sub_domain->domain, env('APP_DOMAIN'))) {
                                $sub_domain->domain = $request_domain . '.' . env('APP_DOMAIN');
                                $sub_domain->tenant_id = $tenant->id;
                                $sub_domain->save();
                            }
                        }

                        try {
                            // Update tenant id and domain to product database
                            // Dispatch job to other microservice
                            $this->systemJobDispatcherService->tenantUpdateJob($id, $tenant->id, $data['company_name']);

                            //job for move files from old tenant to new tenant
                            dispatch(new MoveFilesOnTenantDomainChangeJob([
                                'id'        => $id,
                                'tenant'    => $tenant
                            ]));


                        } catch (\Exception $e) {
                            logger($e);
                        }
                    } else {

                        $tenant->company_name = $data['company_name'];
                        $tenant->save();
                    }

                    $tenant->update([
                        'country' => $data['country'] ?? 'Not Detected',
                        'city' => $data['city'] ?? '',
                        'state' => $data['state'] ?? '',
                    ]);

                    // Update
                    return $tenant;
                }
            } else {
                // Create
                return $this->model::create($data);
            }
        } catch (\Exception $e) {
            $this->logErrorResponse($e);
        }
    }

    /**
     * @param $tenant_name
     * @return bool
     */
    public function isExists($tenant_name): bool
    {
        return $this->model::where('id', $tenant_name)->exists();
    }

    public function getByTenantName($tenant_name): bool
    {
        $tenant =  Tenant::where('id', $tenant_name)->withTrashed()->first();

        if ($tenant) {
            return true;
        } else {
            return false;
        }
    }

    public function disable($id)
    {
        try {
            $tenant = tap($this->model::findOrFail($id)); //->update(['deleted_at' => now()]);

            $tenant->update(['is_disabled' => true]);

            // Dispatch job to other microservice
            $this->systemJobDispatcherService->tenantDisableAndRestore($id);

            return $tenant;
        } catch (\Exception $e) {
            $this->logErrorResponse($e);
        }
    }

    public function restore($id)
    {
        try {
            $tenant = $this->model::where('id', $id)->firstOrFail();

            // Restore
            $this->model::where('id', $id)->firstOrFail()->update(['is_disabled' => false]);

            // Dispatch job to other microservice
            $this->systemJobDispatcherService->tenantDisableAndRestore($id, false);

            return $tenant->refresh();
        } catch (\Exception $e) {
            $this->logErrorResponse($e);
        }
    }

    public function forceDelete($id)
    {
        $tenant = tap($this->model::findOrFail($id))->update(['deleted_at' => now()]);

//        $tenant = $this->model::onlyTrashed()->where('id', $id)->firstOrFail();

        $this->dropDatabase($tenant->id, $id);

        // Delete files form storage
//        $this->deleteFiles($tenant->id);
        //delete job
        dispatch(new S3FilesDeleteJob([
            'tenant' => $tenant->id
        ]));

        $user = $tenant->user;

        // Delete
        try {
            $tenant->forceDelete();
        } catch (\Exception $e) {
            info($e);
        }

        $user->forceDelete();
    }

//    private function deleteFiles($tenant)
//    {
//        // Delete files form storage
//        $directoryPath = storage_path('tenant' . $tenant);
//        if(config('filesystems.default') == 's3'){
//            Storage::disk('s3')->deleteDirectory('tenant/' . $tenant);
//        }
//        // Delete the directory
//        if (File::isDirectory($directoryPath)) {
//            File::deleteDirectory($directoryPath);
//            //delete from s3
//
//            return 'Directory deleted successfully.';
//        } else {
//            return 'Directory does not exist.';
//        }
//    }

    private function dropDatabase($tenant, $id)
    {
        // replace '-' with '_' cause database name contains '_' not '-'
        $database = str_replace('-', '_', $tenant);
        $database = config('tenancy.database.prefix') . $database . config('tenancy.database.suffix');
        // use double quotes to allow the use of - in the database name
        DB::statement("SELECT *
            FROM pg_stat_activity
            WHERE datname = '$database';");
        DB::statement("SELECT	pg_terminate_backend (pid)
            FROM	pg_stat_activity
            WHERE	pg_stat_activity.datname = '$database';");

        DB::statement("DROP DATABASE IF EXISTS $database");

        // Dispatch job to other microservice
        $this->systemJobDispatcherService->tenantDeleteJob($id);
    }

    public function getWithTrashed($tenant_id)
    {
        return $this->model::withTrashed()->where('id', $tenant_id)->firstOrFail();
    }
}
