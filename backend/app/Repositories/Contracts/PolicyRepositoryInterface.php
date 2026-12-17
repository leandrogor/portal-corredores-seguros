<?php

namespace App\Repositories\Contracts;

use App\Models\Claim;
use App\Models\InsurancePolicy;
use Illuminate\Database\Eloquent\Collection;

interface PolicyRepositoryInterface
{
    /**
     * Lista todas las pólizas de un corredor con sus siniestros (Eager Loading).
     *
     * @return Collection<int, InsurancePolicy>
     */
    public function listForBroker(int $brokerId): Collection;

    /**
     * Crea una nueva póliza de seguro.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createPolicy(array $attributes): InsurancePolicy;

    /**
     * Registra un siniestro o nota inicial asociado a una póliza.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createClaim(InsurancePolicy $policy, array $attributes): Claim;

    /**
     * Actualiza una póliza existente.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updatePolicy(InsurancePolicy $policy, array $attributes): InsurancePolicy;

    /**
     * Precarga los siniestros asociados a una póliza (Eager Loading).
     */
    public function loadClaims(InsurancePolicy $policy): InsurancePolicy;

    /**
     * Elimina una póliza existente.
     */
    public function deletePolicy(InsurancePolicy $policy): void;
}
