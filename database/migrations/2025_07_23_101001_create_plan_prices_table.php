<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('plan_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id');
            $table->string('duration_type')->comment('monthly, yearly, lifetime')->default('monthly');
            $table->integer('duration_value')->nullable()->default(1)->comment('1, 3, 6, 12');
            $table->decimal('regular_price', 10, 2);
            $table->decimal('old_price', 10, 2)->nullable();
            $table->string('currency')->nullable()->default('USD');
            $table->string('status')->default('active')->comment('active, inactive');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plan_prices');
    }
};
