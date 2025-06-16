<?php

namespace Database\Seeders;

use App\Models\State;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Schema::disableForeignKeyConstraints();


        $stateCount = State::count();
        if($stateCount == 0)
        {
            State::query()->truncate();
            $path   = database_path('seeders/sql/states.sql');
            $sql    = file_get_contents($path);
            DB::unprepared($sql);
            DB::unprepared("SELECT setval('states_id_seq', max(id)) FROM states");
        }

    }
}
