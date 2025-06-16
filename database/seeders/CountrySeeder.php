<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CountrySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Schema::disableForeignKeyConstraints();

        $countryCount=Country::count();

        if($countryCount==0)
        {
            Country::query()->truncate();
            $path   = database_path('seeders/sql/countries.sql');
            $sql    = file_get_contents($path);
            DB::unprepared($sql);
            DB::unprepared("SELECT setval('countries_id_seq', max(id)) FROM countries");
        }

    }
}
