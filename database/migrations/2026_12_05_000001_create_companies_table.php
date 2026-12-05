<?php

declare(strict_types=1);

use App\Enums\PaymentTerms;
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
        Schema::create('companies', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->foreignId('account_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('eori_number')->nullable();
            $table->string('vat_number')->nullable();
            $table->string('payment_terms')->default(PaymentTerms::Prepaid->value);
            $table->unsignedBigInteger('credit_limit_minor')->default(0);
            $table->char('currency', 3)->default('GBP');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
