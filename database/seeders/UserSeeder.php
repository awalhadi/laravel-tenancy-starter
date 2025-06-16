<?php

namespace Database\Seeders;

use App\Models\User;
use App\Utils\GlobalConstant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Schema::disableForeignKeyConstraints();
        User::updateOrCreate([
            'email'      => 'systemadmin@app.com',
        ],
            [
            'first_name' => 'System',
            'last_name'  => 'Admin',
            'password'   => bcrypt(12345678),
            'user_type'  => User::SYSTEM_ADMIN,
            'status'     => GlobalConstant::STATUS_ACTIVE,
        ]);
    }
}
