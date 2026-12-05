<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\HaulierFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Haulier extends Model
{
    /** @use HasFactory<HaulierFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'uuid',
        'company_name',
        'contact_name',
        'phone',
        'email',
        'vehicle_types',
        'is_adr_certified',
        'is_temp_controlled',
        'is_active',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $haulier): void {
            if (empty($haulier->uuid)) {
                $haulier->uuid = (string) Str::uuid();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vehicle_types' => 'array',
            'is_adr_certified' => 'boolean',
            'is_temp_controlled' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function freightJobs(): HasMany
    {
        return $this->hasMany(FreightJob::class);
    }
}
