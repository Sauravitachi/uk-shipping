<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\JobStatus;
use App\Models\FreightJob;
use App\Models\JobTrackingEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobTrackingEvent>
 */
class JobTrackingEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'freight_job_id' => FreightJob::factory(),
            'status' => JobStatus::InTransit,
            'location_name' => 'M6 Toll Services, Midlands',
            'latitude' => '52.6601200',
            'longitude' => '-1.8945100',
            'notes' => 'Driver cleared M42 interchange on schedule.',
            'occurred_at' => now(),
        ];
    }
}
