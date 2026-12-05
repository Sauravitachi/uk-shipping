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
        Schema::create('job_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('freight_job_id')->constrained('freight_jobs')->cascadeOnDelete();
            $table->string('type');
            $table->string('s3_path');
            $table->string('signed_by_name')->nullable();
            $table->string('uploaded_by_type');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_documents');
    }
};
