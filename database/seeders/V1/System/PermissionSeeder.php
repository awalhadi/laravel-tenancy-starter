<?php

namespace Database\Seeders\V1\System;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {

//          Permission::query()->truncate();

        // Permissions for tenants
        $tenantPermissionGroups = [
            "Dashboard Sections" => [
                'Show Store Overview',
                'Show Widget Section',
                'Show Sale Report',
                'Show Expense Report',
                'Show Latest Invoice',
                'Show Top Sale Product',
                'Show Latest Product',
                'Show Order Status Report',
                'Low Stock Product',
            ],

            "Notification" => [
                'Show Notification',
                'Delete Notification',
                'Seen Notification'
            ],
            "Role Management" => [
                'Add Role',
                'Edit Role',
                'List Role',
                'Delete Role'
            ],
            "User Management" => [
                'Add User',
                'Edit User',
                'Show User',
                'List User',
                'Delete User',
                'Trashed User',
                'Restore User',
                'Force Delete User',
            ],
            "Customer Management" => [
                'Add Customer',
                'Edit Customer',
                'Show Customer',
                'List Customer',
                'Delete Customer',
                'Trashed Customer',
                'Restore Customer',
                'Force Delete Customer',
            ],

            "Settings" => [
                'Update Settings',
                'Vat and Tax',
                'Email',
                'Email Notification Settings',
                'Activity Log Report',
                'Activity Log Delete',
                'Two-Factor Authentication',
                'Payment Gateway Settings',
                'Miscellaneous',
            ],

        ];

        foreach ($tenantPermissionGroups as $key => $tenantPermissions) {

            $getParentTenant = Permission::updateOrCreate([
                    'name'              => $key
            ], [
                    'permission_for'    => Permission::PERMISSION_FOR_TENANT,
                    'guard_name'        => Permission::PERMISSION_FOR_TENANT,
                    'name'              => $key,
            ]);

            foreach ($tenantPermissions as $tenantPermission){

                Permission::updateOrCreate([
                    'parent_id'         => $getParentTenant->id,
                    'name'              => $tenantPermission
                ],[
                    'permission_for'    => Permission::PERMISSION_FOR_TENANT,
                    'guard_name'        => Permission::PERMISSION_FOR_TENANT,
                    'parent_id'         => $getParentTenant->id,
                ]);
            }
        }

        // Permissions for system
        $systemPermissionsGroups = [
             [
                 'parent_name' => 'Dashboard',
                 'permissions' => [
                     'Total User',
                     'Total Tenant',
                     'Active Plan',
                     'Types of Tenant',
                 ]
             ],
            [
                'parent_name' => 'Roles',
                'permissions' => [
                    'Add Role',
                    'Edit Role',
                    'List Role',
                    'Delete Role'
                ]
            ],
            [
                'parent_name' => 'Users',
                'permissions' => [
                    'Add User',
                    'Edit User',
                    'List User',
                    'Delete User'
                ]
            ],
            [
                'parent_name' => 'Tenants',
                'permissions' => [
                    'List Tenant',
                    'Add Tenant',
                    'Edit Tenant',
                    'Disable Tenant',
                    'Restore Tenant',
                    'Access Tenant',
                    'Permanent Delete Tenant',
                    'Verify Tenant'
                ]
            ],
            [
                'parent_name' => 'Country',
                'permissions' => [
                    'Add Country',
                    'Edit Country',
                    'List Country',
                    'Delete Country'
                ]
            ],
            [
                'parent_name' => 'State',
                'permissions' => [
                    'Add State',
                    'Edit State',
                    'List State',
                    'Delete State'
                ]
            ],
            [
                'parent_name' => 'city',
                'permissions' => [
                    'Add city',
                    'Edit city',
                    'List city',
                    'Delete city'
                ]
            ],

            [
                'parent_name' => 'Setting',
                'permissions' => [
                    'General Setting',
                    'Email Setting',
                    'Payment Method Setting',
                    'Currency Setting',
                    'Payment Gateway Setting',
                ]
            ],
            [
                'parent_name' => 'Activity Log',
                'permissions' => [
                    'List Activity Log',
                    'Delete Activity Log'
                ]
            ],
        ];

        foreach ($systemPermissionsGroups as $permissionsGroup) {
            $getPermissionParent=Permission::where(['name'=>$permissionsGroup['parent_name'],'parent_id'=>null,'permission_for'=>Permission::PERMISSION_FOR_SYSTEM])->first();

            if($getPermissionParent)
            {
                $getPermissionParent->update([
                    'permission_for' => Permission::PERMISSION_FOR_SYSTEM,
                    'name'           => $permissionsGroup['parent_name']
                ]);
            }else{
                $getPermissionParent = Permission::query()->create([
                    'permission_for' => Permission::PERMISSION_FOR_SYSTEM,
                    'name'           => $permissionsGroup['parent_name']
                ]);
            }


            foreach ($permissionsGroup['permissions'] as $permission) {
                $getTenantPermissionChild = Permission::where(['parent_id'=>$getPermissionParent->id,'name'=>$permission,'permission_for'=>Permission::PERMISSION_FOR_SYSTEM])->first();


                if($getTenantPermissionChild)
                {
                    $getTenantPermissionChild->update([
                        'permission_for' => Permission::PERMISSION_FOR_SYSTEM,
                        'parent_id'      => $getPermissionParent->id,
                        'name'           => $permission,
                    ]);
                }else{
                    Permission::query()->create([
                        'permission_for' => Permission::PERMISSION_FOR_SYSTEM,
                        'parent_id'      => $getPermissionParent->id,
                        'name'           => $permission,
                    ]);
                }

            }
        }


        // give all permissions to landlord admin
        $permissions    = Permission::where('guard_name', 'web')->get();

//        dd($permissions);
        $adminUser      = User::where('user_type',User::SYSTEM_ADMIN)->first();

        if($adminUser){
            // Remove Existing permission
            $adminUser->syncPermissions([]);

            $adminUser->givePermissionTo($permissions);
        }

    }
}
