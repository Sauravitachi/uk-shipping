<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PaymentTerms;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'name' => fake()->company().' Ltd',
            'account_manager_id' => User::factory()->accountManager(),
            'eori_number' => 'GB'.fake()->numerify('############'),
            'vat_number' => 'GB'.fake()->numerify('#########'),
            'payment_terms' => PaymentTerms::Net30,
            'credit_limit_minor' => 2500000,
            'currency' => 'GBP',
        ];
    }
}
