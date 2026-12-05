<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ServiceType;
use App\Enums\VehicleType;
use App\Models\Company;
use App\Models\FreightQuote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FreightQuote>
 */
class FreightQuoteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'quote_ref' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'user_id' => User::factory(),
            'service_type' => ServiceType::TimeCriticalRoad,
            'vehicle_type' => VehicleType::Sprinter,
            'collection_postcode' => 'CV34 6UW',
            'collection_country' => 'GB',
            'delivery_postcode' => 'M1 1AE',
            'delivery_country' => 'GB',
            'distance_miles' => 98,
            'pallets_count' => 2,
            'weight_kg' => '450.00',
            'is_abnormal_load' => false,
            'is_adr' => false,
            'is_temp_controlled' => false,
            'sla_respond_by' => now()->addMinutes(15),
            'quoted_client_minor' => 28500,
            'currency' => 'GBP',
            'status' => 'pending',
        ];
    }
}
