<?php

namespace Database\Seeders\V1\System;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $user = User::where('user_type', 'system_admin')->first();

        $role = Role::query()->firstOrCreate([
            'name' => 'Super Admin',
        ]);

        $permissions = Permission::where('permission_for', Permission::PERMISSION_FOR_SYSTEM)->get();

        $role->syncPermissions($permissions);
//        $role->givePermissionTo($permissions);

        $user->syncRoles($role);
//        $user->givePermissionTo($permissions);
    }
}
