<?php

declare(strict_types=1);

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
        Schema::create('freight_quotes', function (Blueprint $table): void {
            $table->id();
            $table->uuid('quote_ref')->unique();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('service_type');
            $table->string('vehicle_type');
            $table->string('collection_postcode');
            $table->char('collection_country', 2)->default('GB');
            $table->string('delivery_postcode');
            $table->char('delivery_country', 2)->default('GB');
            $table->unsignedInteger('distance_miles')->nullable();
            $table->unsignedSmallInteger('pallets_count')->default(0);
            $table->decimal('weight_kg', 8, 2);
            $table->boolean('is_abnormal_load')->default(false);
            $table->boolean('is_adr')->default(false);
            $table->boolean('is_temp_controlled')->default(false);
            $table->timestamp('sla_respond_by')->index();
            $table->unsignedBigInteger('quoted_client_minor')->nullable();
            $table->char('currency', 3)->default('GBP');
            $table->string('status')->default('pending')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('freight_quotes');
    }
};
