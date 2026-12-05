<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DocumentType;
use App\Models\FreightJob;
use App\Models\JobDocument;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<JobDocument>
 */
class JobDocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'freight_job_id' => FreightJob::factory(),
            'type' => DocumentType::EPod,
            's3_path' => 'documents/'.Str::uuid().'.pdf',
            'signed_by_name' => fake()->name(),
            'uploaded_by_type' => 'driver',
        ];
    }
}
