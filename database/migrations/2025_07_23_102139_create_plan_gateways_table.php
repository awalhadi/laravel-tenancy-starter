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
        Schema::create('plan_gateways', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->nullable();
            $table->foreignId('plan_price_id')->onDelete('cascade');
            $table->string('payment_gateway')->default('stripe')->comment('stripe, paddle');
            $table->string('gateway_product_id')->nullable();
            $table->string('gateway_price_id')->nullable();
            $table->json('metadata')->nullable();
            $table->string('status')->default('active')->comment('active, inactive');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plan_gateways');
    }
};
