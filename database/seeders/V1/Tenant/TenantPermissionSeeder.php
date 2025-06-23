<?php

namespace Database\Seeders\V1\Tenant;

use App\Models\Permission;
use App\Models\User;
use App\Services\V1\System\Role\PermissionService;
use App\Services\V1\System\User\UserService;
use App\Services\V1\Tenant\Role\PermissionService as TenantPermissionService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TenantPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $tenant_permissions = app(PermissionService::class)->getTenantPermissions('childs');
        $userTenants        = app(UserService::class)->getAllTenants();

        foreach ($userTenants as $key=>$user){
//            try {
                if(isset($user->tenant))
                {
                    tenancy()->initialize($user->tenant);
                    try {

                        foreach ($tenant_permissions as $tenant_permission) {

                            $parent = Permission::updateOrCreate([
                                'name'                  => $tenant_permission->name,
                                'guard_name'            => 'web'
                            ]);

                            foreach ($tenant_permission->childs as $child) {
                                    Permission::updateOrCreate([
                                        'name'          => $child->name,
                                        'guard_name'    => 'web'
                                    ], [
                                        'parent_id'     => $parent->id,
                                        'name'          => $child->name
                                    ]);
                            }
                        }
                    } catch (\Exception $e) {
                        logger($e);
                    }

                    // Assign permissions to admin
                    $permissions    = Permission::get();
                    $adminUser      = User::where('user_type','admin')->first();

                    if(!$adminUser){
                        continue;
                    }

                    // Remove Existing permission
                    $adminUser->syncPermissions([]);
                    $adminUser->givePermissionTo($permissions);

                    tenancy()->end();

                }
//            }catch (\Exception $e)
//            {
//                throw $e;
//            }
        }
    }
}
