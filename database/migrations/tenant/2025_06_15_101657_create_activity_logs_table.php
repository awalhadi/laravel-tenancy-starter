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
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            $table->string('subject');
            $table->string('url');
            $table->string('method');
            $table->string('ip');
            $table->unsignedBigInteger('user_id')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users','id')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users','id')->onDelete('set null');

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
        Schema::dropIfExists('activity_logs');
    }
};
