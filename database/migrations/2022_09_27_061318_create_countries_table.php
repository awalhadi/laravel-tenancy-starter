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
        Schema::create('countries', function (Blueprint $table) {
            $table->id();

            //fields
            $table->string('name');
            $table->string('slug');
            $table->string('phone_code')->nullable();
            $table->string('status', 50)->default(GlobalConstant::STATUS_ACTIVE);

            $table->char('iso3',3)->nullable();
            $table->char('iso2',2)->nullable();
            $table->string('currency')->nullable();
            $table->string('currency_symbol')->nullable();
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
        Schema::dropIfExists('countries');
    }
};
