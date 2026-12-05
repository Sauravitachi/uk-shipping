<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'is_admin' => false,
            'role' => UserRole::Client,
            'company_id' => null,
            'phone' => '+4477009'.fake()->numerify('#####'),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the user has administrator privileges.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_admin' => true,
            'role' => UserRole::Admin,
        ]);
    }

    /**
     * Indicate that the user is a freight dispatcher.
     */
    public function dispatcher(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Dispatcher,
        ]);
    }

    /**
     * Indicate that the user is a B2B account manager.
     */
    public function accountManager(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::AccountManager,
        ]);
    }
}
