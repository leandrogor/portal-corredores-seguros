<?php

namespace App\Repositories;

use App\Models\Claim;
use App\Models\InsurancePolicy;
use App\Repositories\Contracts\PolicyRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentPolicyRepository implements PolicyRepositoryInterface
{
    /**
     * {@inheritDoc}
     *
     * Usa ::with('claims') para prevenir consultas N+1.
     */
    public function listForBroker(int $brokerId): Collection
    {
        return InsurancePolicy::with('claims')
            ->where('user_id', $brokerId)
            ->latest('id')
            ->get();
    }

    /**
     * {@inheritDoc}
     */
    public function createPolicy(array $attributes): InsurancePolicy
    {
        return InsurancePolicy::create($attributes);
    }

    /**
     * {@inheritDoc}
     */
    public function createClaim(InsurancePolicy $policy, array $attributes): Claim
    {
        return $policy->claims()->create($attributes);
    }

    /**
     * {@inheritDoc}
     */
    public function updatePolicy(InsurancePolicy $policy, array $attributes): InsurancePolicy
    {
        $policy->update($attributes);

        return $policy->fresh(['claims']) ?? $policy->load('claims');
    }

    /**
     * {@inheritDoc}
     */
    public function loadClaims(InsurancePolicy $policy): InsurancePolicy
    {
        return $policy->load('claims');
    }

    /**
     * {@inheritDoc}
     */
    public function deletePolicy(InsurancePolicy $policy): void
    {
        $policy->delete();
    }
}
