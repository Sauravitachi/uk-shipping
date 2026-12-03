<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ShipmentStatus;
use Database\Factories\ShipmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Shipment extends Model
{
    /** @use HasFactory<ShipmentFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'order_ref',
        'idempotency_key',
        'from_address_id',
        'to_address_id',
        'carrier',
        'service_name',
        'rate_id',
        'weight_grams',
        'length_cm',
        'width_cm',
        'height_cm',
        'quoted_price_pence',
        'stripe_payment_intent_id',
        'tracking_number',
        'label_s3_path',
        'customs_description',
        'customs_value_pence',
        'status',
    ];

    /**
     * Use public UUID order reference for route model binding to prevent ID enumeration.
     */
    public function getRouteKeyName(): string
    {
        return 'order_ref';
    }

    /**
     * Boot model event hooks to ensure UUIDs and default status are always populated.
     */
    protected static function booted(): void
    {
        static::creating(function (self $shipment): void {
            if (empty($shipment->order_ref)) {
                $shipment->order_ref = (string) Str::uuid();
            }

            if (empty($shipment->idempotency_key)) {
                $shipment->idempotency_key = (string) Str::uuid();
            }

            $shipment->status ??= ShipmentStatus::Draft;
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight_grams' => 'integer',
            'length_cm' => 'integer',
            'width_cm' => 'integer',
            'height_cm' => 'integer',
            'quoted_price_pence' => 'integer',
            'customs_value_pence' => 'integer',
            'status' => ShipmentStatus::class,
        ];
    }

    /**
     * Get the user that owns this shipment.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the origin address for this shipment.
     */
    public function fromAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'from_address_id');
    }

    /**
     * Get the destination address for this shipment.
     */
    public function toAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'to_address_id');
    }

    /**
     * Get tracking events recorded for this shipment.
     */
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class);
    }

    /**
     * Get the most recent tracking event recorded for this shipment.
     */
    public function latestTrackingEvent(): HasOne
    {
        return $this->hasOne(TrackingEvent::class)->latestOfMany('occurred_at');
    }
}
