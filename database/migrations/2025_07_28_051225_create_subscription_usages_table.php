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
        Schema::create('subscription_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->onDelete('cascade');
            $table->foreignId('subscription_id')->onDelete('cascade');
            $table->foreignId('plan_feature_id')->nullable()->onDelete('set null');
            // $table->string('feature_name');
            // $table->string('feature_type')->default('limit')->comment('text, number, boolean, limit, date');
            $table->string('used')->nullable();
            $table->string('limit')->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_usages');
    }
};
