<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'full_name' => fake()->name(),
            'phone' => '+4477009'.fake()->numerify('#####'),
            'line_1' => fake()->buildingNumber().' '.fake()->streetName(),
            'line_2' => null,
            'city' => fake()->randomElement(['London', 'Manchester', 'Birmingham', 'Edinburgh', 'Leeds']),
            'county' => fake()->randomElement(['Greater London', 'Greater Manchester', 'West Midlands', null]),
            'postcode' => fake()->randomElement(['SW1A 1AA', 'EC1A 1BB', 'M1 1AE', 'B1 1AA', 'EH1 1YZ']),
            'country_code' => 'GB',
        ];
    }
}
