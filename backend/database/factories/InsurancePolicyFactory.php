<?php

namespace Database\Factories;

use App\Models\InsurancePolicy;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InsurancePolicy>
 */
class InsurancePolicyFactory extends Factory
{
    protected $model = InsurancePolicy::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $effectiveDate = fake()->dateTimeBetween('-3 months', '+1 month');
        $expirationDate = (clone $effectiveDate)->modify('+1 year');

        return [
            'user_id' => User::factory(),
            'policy_number' => 'POL-'.fake()->unique()->numerify('2026-####'),
            'holder_name' => fake()->name(),
            'type' => fake()->randomElement(InsurancePolicy::TYPES),
            'premium_amount' => fake()->randomFloat(2, 180, 3500),
            'status' => 'active',
            'effective_date' => $effectiveDate->format('Y-m-d'),
            'expiration_date' => $expirationDate->format('Y-m-d'),
        ];
    }
}
