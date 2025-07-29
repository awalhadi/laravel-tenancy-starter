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
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->onDelete('cascade');
            $table->foreignId('plan_id')->onDelete('cascade');
            $table->foreignId('plan_price_id')->nullable()->onDelete('set null');
            $table->foreignId('plan_gateway_id')->nullable()->onDelete('set null');
            $table->string('status')->default('active')->comment('active, inactive, canceled');
            $table->datetime('started_at');
            $table->datetime('ends_at')->nullable();
            $table->datetime('trial_ends_at')->nullable();
            $table->datetime('canceled_at')->nullable();
            $table->datetime('renewal_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
