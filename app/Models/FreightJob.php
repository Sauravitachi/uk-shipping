<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CustomsStatus;
use App\Enums\JobStatus;
use Database\Factories\FreightJobFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class FreightJob extends Model
{
    /** @use HasFactory<FreightJobFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'job_ref',
        'freight_quote_id',
        'company_id',
        'haulier_id',
        'po_number',
        'collection_address',
        'delivery_address',
        'collection_window_start',
        'collection_window_end',
        'client_price_minor',
        'haulier_cost_minor',
        'currency',
        'requires_customs',
        'customs_status',
        'driver_token',
        'status',
    ];

    public function getRouteKeyName(): string
    {
        return 'job_ref';
    }

    protected static function booted(): void
    {
        static::creating(function (self $job): void {
            if (empty($job->job_ref)) {
                $job->job_ref = (string) Str::uuid();
            }

            if (empty($job->driver_token)) {
                $job->driver_token = Str::random(64);
            }

            $job->customs_status ??= CustomsStatus::NotRequired;
            $job->status ??= JobStatus::PendingDispatch;
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'collection_address' => 'array',
            'delivery_address' => 'array',
            'collection_window_start' => 'datetime',
            'collection_window_end' => 'datetime',
            'client_price_minor' => 'integer',
            'haulier_cost_minor' => 'integer',
            'requires_customs' => 'boolean',
            'customs_status' => CustomsStatus::class,
            'status' => JobStatus::class,
        ];
    }

    /**
     * Compute gross dispatch margin in minor currency units without floats.
     */
    public function profitMinor(): int
    {
        return (int) $this->client_price_minor - (int) $this->haulier_cost_minor;
    }

    public function freightQuote(): BelongsTo
    {
        return $this->belongsTo(FreightQuote::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function haulier(): BelongsTo
    {
        return $this->belongsTo(Haulier::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(JobTrackingEvent::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(JobDocument::class);
    }
}
