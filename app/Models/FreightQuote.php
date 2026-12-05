<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ServiceType;
use App\Enums\VehicleType;
use Database\Factories\FreightQuoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class FreightQuote extends Model
{
    /** @use HasFactory<FreightQuoteFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'quote_ref',
        'company_id',
        'user_id',
        'service_type',
        'vehicle_type',
        'collection_postcode',
        'collection_country',
        'delivery_postcode',
        'delivery_country',
        'distance_miles',
        'pallets_count',
        'weight_kg',
        'is_abnormal_load',
        'is_adr',
        'is_temp_controlled',
        'sla_respond_by',
        'quoted_client_minor',
        'currency',
        'status',
    ];

    public function getRouteKeyName(): string
    {
        return 'quote_ref';
    }

    protected static function booted(): void
    {
        static::creating(function (self $quote): void {
            if (empty($quote->quote_ref)) {
                $quote->quote_ref = (string) Str::uuid();
            }

            $quote->sla_respond_by ??= now()->addMinutes(15);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'service_type' => ServiceType::class,
            'vehicle_type' => VehicleType::class,
            'distance_miles' => 'integer',
            'pallets_count' => 'integer',
            'weight_kg' => 'decimal:2',
            'is_abnormal_load' => 'boolean',
            'is_adr' => 'boolean',
            'is_temp_controlled' => 'boolean',
            'sla_respond_by' => 'datetime',
            'quoted_client_minor' => 'integer',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function freightJob(): HasOne
    {
        return $this->hasOne(FreightJob::class);
    }
}
