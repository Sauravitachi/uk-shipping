<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ShipmentStatus;
use App\Models\Address;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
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
            'order_ref' => (string) Str::uuid(),
            'idempotency_key' => (string) Str::uuid(),
            'from_address_id' => Address::factory(),
            'to_address_id' => Address::factory(),
            'carrier' => null,
            'service_name' => null,
            'weight_grams' => fake()->numberBetween(100, 30000),
            'length_cm' => fake()->numberBetween(10, 80),
            'width_cm' => fake()->numberBetween(10, 60),
            'height_cm' => fake()->numberBetween(5, 50),
            'quoted_price_pence' => fake()->numberBetween(399, 4999),
            'tracking_number' => null,
            'label_s3_path' => null,
            'status' => ShipmentStatus::Draft,
        ];
    }

    /**
     * Indicate that the shipment has been paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ShipmentStatus::Paid,
            'carrier' => 'royal_mail',
            'service_name' => 'Tracked 24',
        ]);
    }

    /**
     * Indicate that the shipment has a generated label.
     */
    public function labelGenerated(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ShipmentStatus::LabelGenerated,
            'carrier' => 'royal_mail',
            'service_name' => 'Tracked 24',
            'tracking_number' => 'RM'.fake()->numerify('#########').'GB',
            'label_s3_path' => 'labels/'.Str::uuid().'.pdf',
        ]);
    }
}
