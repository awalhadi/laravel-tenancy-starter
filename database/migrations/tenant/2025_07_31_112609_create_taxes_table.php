<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use App\Models\Tenant\Tax;
use App\Utils\GlobalConstant;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('taxes', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            // $table->string('slug')->nullable();
            $table->string('type')->default(Tax::TYPE_TAX)->nullable()->comment('tax, vat, gst, etc.');
            $table->decimal('rate', 10, 2)->default(0)->nullable();
            $table->string('rate_type')->default(Tax::RATE_PERCENTAGE)->nullable()->comment('percentage, fixed');
            $table->date('expired_at')->nullable();
            $table->string('status')->default(GlobalConstant::STATUS_ACTIVE)->comment('active, inactive, draft');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('taxes');
    }
};
