<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'company_id',
        'phone',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'role' => UserRole::class,
        ];
    }

    /**
     * Determine whether this user is permitted to view Horizon queues.
     */
    public function canAccessHorizon(): bool
    {
        return (bool) $this->is_admin || in_array($this->role, [UserRole::Admin, UserRole::Dispatcher], true);
    }

    /**
     * Get the B2B company this user belongs to.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get B2B companies managed by this account manager.
     */
    public function managedCompanies(): HasMany
    {
        return $this->hasMany(Company::class, 'account_manager_id');
    }

    /**
     * Get B2B freight quotes requested by this user.
     */
    public function freightQuotes(): HasMany
    {
        return $this->hasMany(FreightQuote::class);
    }

    /**
     * Get addresses belonging to this user.
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    /**
     * Get shipments belonging to this user.
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }
}
