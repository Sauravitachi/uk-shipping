<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CustomsStatus;
use App\Enums\JobStatus;
use App\Models\Company;
use App\Models\FreightJob;
use App\Models\FreightQuote;
use App\Models\Haulier;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FreightJob>
 */
class FreightJobFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'job_ref' => (string) Str::uuid(),
            'freight_quote_id' => FreightQuote::factory(),
            'company_id' => Company::factory(),
            'haulier_id' => Haulier::factory(),
            'po_number' => 'PO-'.fake()->numerify('######'),
            'collection_address' => [
                'contact_name' => 'Warwick Plant Gate 2',
                'line_1' => 'Unit 4, Warwick Technology Park',
                'city' => 'Warwick',
                'postcode' => 'CV34 6UW',
                'country' => 'GB',
            ],
            'delivery_address' => [
                'contact_name' => 'Trafford Park Receiving',
                'line_1' => '55 Piccadilly',
                'city' => 'Manchester',
                'postcode' => 'M1 1AE',
                'country' => 'GB',
            ],
            'collection_window_start' => now()->addHour(),
            'collection_window_end' => now()->addHours(2),
            'client_price_minor' => 35000,
            'haulier_cost_minor' => 24000,
            'currency' => 'GBP',
            'requires_customs' => false,
            'customs_status' => CustomsStatus::NotRequired,
            'driver_token' => Str::random(64),
            'status' => JobStatus::PendingDispatch,
        ];
    }
}
