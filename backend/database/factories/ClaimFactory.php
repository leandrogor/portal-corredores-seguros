<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\InsurancePolicy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Claim>
 */
class ClaimFactory extends Factory
{
    protected $model = Claim::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'insurance_policy_id' => InsurancePolicy::factory(),
            'claim_number' => 'CLM-'.fake()->unique()->numerify('2026-####'),
            'description' => fake()->sentence(10),
            'claimed_amount' => fake()->randomFloat(2, 0, 2500),
            'status' => fake()->randomElement(Claim::STATUSES),
            'reported_at' => now(),
        ];
    }
}
