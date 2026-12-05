<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\JobStatus;
use Database\Factories\JobTrackingEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobTrackingEvent extends Model
{
    /** @use HasFactory<JobTrackingEventFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'freight_job_id',
        'status',
        'location_name',
        'latitude',
        'longitude',
        'notes',
        'occurred_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => JobStatus::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'occurred_at' => 'datetime',
        ];
    }

    public function freightJob(): BelongsTo
    {
        return $this->belongsTo(FreightJob::class);
    }
}
