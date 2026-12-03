<?php

declare(strict_types=1);

use App\Enums\ShipmentStatus;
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
        Schema::create('shipments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('order_ref')->unique();
            $table->uuid('idempotency_key')->unique();
            $table->foreignId('from_address_id')->constrained('addresses')->restrictOnDelete();
            $table->foreignId('to_address_id')->constrained('addresses')->restrictOnDelete();
            $table->string('carrier')->nullable();
            $table->string('service_name')->nullable();
            $table->unsignedInteger('weight_grams');
            $table->unsignedSmallInteger('length_cm');
            $table->unsignedSmallInteger('width_cm');
            $table->unsignedSmallInteger('height_cm');
            $table->unsignedBigInteger('quoted_price_pence')->nullable();
            $table->string('tracking_number')->nullable()->index();
            $table->string('label_s3_path')->nullable();
            $table->string('status')->default(ShipmentStatus::Draft->value)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
