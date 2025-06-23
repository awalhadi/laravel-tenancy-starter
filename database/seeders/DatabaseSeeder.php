<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Database\Seeders\V1\System\PermissionSeeder;
use Database\Seeders\V1\System\RoleSeeder;
use Database\Seeders\V1\Tenant\TenantPermissionSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {

        if (tenant('id')) { //Seeders for Tenant
            //            CountrySeeder::class,
        } else { //Seeders for System
            $this->call([
//                UserSeeder::class,
                PermissionSeeder::class,
                // When Permission Update then enable this
                TenantPermissionSeeder::class,

                RoleSeeder::class,
//                CountrySeeder::class,
//                StateSeeder::class,
//                CitySeeder::class,
            ]);
        }
    }
}
