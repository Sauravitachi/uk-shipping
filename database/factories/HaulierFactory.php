<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\VehicleType;
use App\Models\Haulier;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Haulier>
 */
class HaulierFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_name' => fake()->company().' Haulage Ltd',
            'contact_name' => fake()->name(),
            'phone' => '+4477009'.fake()->numerify('#####'),
            'email' => fake()->unique()->companyEmail(),
            'vehicle_types' => [
                VehicleType::Sprinter->value,
                VehicleType::Luton->value,
                VehicleType::Truck18T->value,
            ],
            'is_adr_certified' => false,
            'is_temp_controlled' => false,
            'is_active' => true,
        ];
    }
}
