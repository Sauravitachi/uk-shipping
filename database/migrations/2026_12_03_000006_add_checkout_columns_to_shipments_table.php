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
        Schema::table('shipments', function (Blueprint $table): void {
            $table->string('rate_id')->nullable()->after('service_name');
            $table->string('stripe_payment_intent_id')->nullable()->index()->after('quoted_price_pence');
            $table->string('customs_description')->nullable()->after('label_s3_path');
            $table->unsignedBigInteger('customs_value_pence')->nullable()->after('customs_description');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->dropColumn([
                'rate_id',
                'stripe_payment_intent_id',
                'customs_description',
                'customs_value_pence',
            ]);
        });
    }
};
