<?php

declare(strict_types=1);

use App\Enums\CustomsStatus;
use App\Enums\JobStatus;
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
        Schema::create('freight_jobs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('job_ref')->unique();
            $table->foreignId('freight_quote_id')->nullable()->constrained('freight_quotes')->nullOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('haulier_id')->nullable()->constrained('hauliers')->nullOnDelete();
            $table->string('po_number')->nullable()->index();
            $table->json('collection_address');
            $table->json('delivery_address');
            $table->timestamp('collection_window_start')->nullable();
            $table->timestamp('collection_window_end')->nullable();
            $table->unsignedBigInteger('client_price_minor');
            $table->unsignedBigInteger('haulier_cost_minor')->default(0);
            $table->char('currency', 3)->default('GBP');
            $table->boolean('requires_customs')->default(false);
            $table->string('customs_status')->default(CustomsStatus::NotRequired->value);
            $table->string('driver_token', 64)->unique();
            $table->string('status')->default(JobStatus::PendingDispatch->value)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('freight_jobs');
    }
};
