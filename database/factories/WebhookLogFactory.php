<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\WebhookLog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WebhookLog>
 */
class WebhookLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'provider' => fake()->randomElement(['stripe', 'royal_mail', 'dpd']),
            'event_id' => 'evt_'.Str::lower(Str::random(24)),
            'payload' => [
                'id' => fake()->uuid(),
                'type' => 'payment_intent.succeeded',
            ],
            'processed_at' => null,
        ];
    }

    /**
     * Indicate that the webhook log has already been processed.
     */
    public function processed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'processed_at' => now(),
        ]);
    }
}
