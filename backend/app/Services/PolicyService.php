<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\InsurancePolicy;
use App\Models\User;
use App\Repositories\Contracts\PolicyRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PolicyService
{
    /**
     * Inyección de Dependencias por constructor usando contrato (DIP).
     */
    public function __construct(
        private readonly PolicyRepositoryInterface $policyRepository,
    ) {}

    /**
     * Devuelve todas las pólizas del corredor autenticado con sus claims precargados.
     *
     * @return Collection<int, InsurancePolicy>
     */
    public function listBrokerPolicies(User $broker): Collection
    {
        return $this->policyRepository->listForBroker($broker->id);
    }

    /**
     * Devuelve el detalle de una póliza con sus siniestros precargados.
     */
    public function getPolicyWithClaims(InsurancePolicy $policy): InsurancePolicy
    {
        return $this->policyRepository->loadClaims($policy);
    }

    /**
     * Crea la póliza junto con su primer siniestro / nota de apertura
     * dentro de una transacción ACID para garantizar consistencia atómica.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function createPolicyWithInitialClaim(User $broker, array $validatedData): InsurancePolicy
    {
        return DB::transaction(function () use ($broker, $validatedData): InsurancePolicy {
            $policy = $this->policyRepository->createPolicy([
                'user_id' => $broker->id,
                'policy_number' => strtoupper(trim((string) $validatedData['policy_number'])),
                'holder_name' => trim((string) $validatedData['holder_name']),
                'type' => $validatedData['type'],
                'premium_amount' => $validatedData['premium_amount'],
                'status' => $validatedData['status'] ?? 'active',
                'effective_date' => $validatedData['effective_date'],
                'expiration_date' => $validatedData['expiration_date'],
            ]);

            $this->policyRepository->createClaim($policy, [
                'claim_number' => $this->generateClaimNumber($policy),
                'description' => trim((string) $validatedData['initial_claim_description']),
                'claimed_amount' => $validatedData['initial_claim_amount'] ?? 0,
                'status' => 'open',
                'reported_at' => now(),
            ]);

            return $this->policyRepository->loadClaims($policy);
        });
    }

    /**
     * Actualiza los datos de una póliza perteneciente al corredor.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function updatePolicy(InsurancePolicy $policy, array $validatedData): InsurancePolicy
    {
        return DB::transaction(function () use ($policy, $validatedData): InsurancePolicy {
            if (isset($validatedData['policy_number'])) {
                $validatedData['policy_number'] = strtoupper(trim((string) $validatedData['policy_number']));
            }

            if (isset($validatedData['holder_name'])) {
                $validatedData['holder_name'] = trim((string) $validatedData['holder_name']);
            }

            return $this->policyRepository->updatePolicy($policy, $validatedData);
        });
    }

    /**
     * Elimina una póliza (y en cascada sus siniestros).
     */
    public function deletePolicy(InsurancePolicy $policy): void
    {
        DB::transaction(function () use ($policy): void {
            $this->policyRepository->deletePolicy($policy);
        });
    }

    /**
     * Registra un siniestro adicional sobre una póliza existente.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function registerClaim(InsurancePolicy $policy, array $validatedData): Claim
    {
        return DB::transaction(function () use ($policy, $validatedData): Claim {
            return $this->policyRepository->createClaim($policy, [
                'claim_number' => $this->generateClaimNumber($policy),
                'description' => trim((string) $validatedData['description']),
                'claimed_amount' => $validatedData['claimed_amount'],
                'status' => $validatedData['status'] ?? 'open',
                'reported_at' => now(),
            ]);
        });
    }

    private function generateClaimNumber(InsurancePolicy $policy): string
    {
        return sprintf(
            'CLM-%d-%s',
            $policy->id,
            Str::upper(Str::random(6))
        );
    }
}
