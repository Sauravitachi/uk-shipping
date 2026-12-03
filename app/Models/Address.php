<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AddressFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Address extends Model
{
    /** @use HasFactory<AddressFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'full_name',
        'phone',
        'line_1',
        'line_2',
        'city',
        'county',
        'postcode',
        'country_code',
    ];

    /**
     * Get the user that owns this address.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get shipments originating from this address.
     */
    public function outgoingShipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'from_address_id');
    }

    /**
     * Get shipments destined for this address.
     */
    public function incomingShipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'to_address_id');
    }
}
