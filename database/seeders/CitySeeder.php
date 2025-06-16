<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Schema::disableForeignKeyConstraints();

        $cityCount=City::count();
        if($cityCount==0)
        {
            City::query()->truncate();
            $path   = database_path('seeders/sql/cities.sql');
            $sql    = file_get_contents($path);
            DB::unprepared($sql);
            DB::unprepared("SELECT setval('cities_id_seq', max(id)) FROM cities");
        }


    }
}
