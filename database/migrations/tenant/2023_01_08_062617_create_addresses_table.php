<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();

            //morphable relationship
            $table->morphs('addressable');

            $table->string('first_name', 30)->nullable();
            $table->string('last_name', 30)->nullable();
            $table->string('email', 70)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('address_1')->nullable();
            $table->string('address_2')->nullable();
            $table->string('country', 40)->nullable();
            $table->string('state', 40)->nullable();
            $table->string('city', 40)->nullable();
            $table->string('zip_code', 10)->nullable();
            $table->string('short_address')->nullable();
            $table->boolean('is_default')->default(false);
            $table->string('status', 20)->default('active'); // active, inactive, deleted
            $table->string('address_type', 20)->default('shipping'); // shipping, billing, both


            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('user_infos');
    }
};
