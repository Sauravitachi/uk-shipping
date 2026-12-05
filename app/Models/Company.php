<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentTerms;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'uuid',
        'name',
        'account_manager_id',
        'eori_number',
        'vat_number',
        'payment_terms',
        'credit_limit_minor',
        'currency',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $company): void {
            if (empty($company->uuid)) {
                $company->uuid = (string) Str::uuid();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_terms' => PaymentTerms::class,
            'credit_limit_minor' => 'integer',
        ];
    }

    public function accountManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_manager_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function freightQuotes(): HasMany
    {
        return $this->hasMany(FreightQuote::class);
    }

    public function freightJobs(): HasMany
    {
        return $this->hasMany(FreightJob::class);
    }
}
