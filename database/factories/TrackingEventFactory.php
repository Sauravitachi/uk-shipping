<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrackingEvent>
 */
class TrackingEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shipment_id' => Shipment::factory(),
            'status' => ShipmentStatus::InTransit->value,
            'location' => fake()->randomElement(['London Central Hub', 'Midlands Super Hub', 'Manchester Mail Centre', null]),
            'raw_payload' => [
                'event' => 'in_transit',
                'hub' => 'UK-HUB-01',
            ],
            'occurred_at' => now(),
        ];
    }
}
