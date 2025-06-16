<?php

use App\Utils\GlobalConstant;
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
        Schema::create('states', function (Blueprint $table) {
            $table->id();
            //foreign keys
            $table->foreignId('country_id')->nullable()->constrained('countries')->onDelete('set null');

            //fields
            $table->string('name');
            $table->string('status', 50)->default(GlobalConstant::STATUS_ACTIVE);
            $table->decimal('latitude',15,6)->nullable();
            $table->decimal('longitude',15,6)->nullable();

            //common foreign keys
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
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
        Schema::dropIfExists('states');
    }
};
