<?php

namespace App\Policies;

use App\Models\InsurancePolicy;
use App\Models\User;

class InsurancePolicyPolicy
{
    /**
     * Cualquier corredor autenticado puede listar sus propias pólizas.
     */
    public function viewAny(User $user): bool
    {
        return $user->exists;
    }

    /**
     * Prevención de IDOR: solo el corredor dueño puede ver el detalle de su póliza.
     */
    public function view(User $user, InsurancePolicy $policy): bool
    {
        return $policy->user_id === $user->id;
    }

    /**
     * Cualquier corredor autenticado puede emitir nuevas pólizas bajo su cartera.
     */
    public function create(User $user): bool
    {
        return $user->exists;
    }

    /**
     * Prevención de IDOR: solo el corredor dueño puede modificar su póliza.
     */
    public function update(User $user, InsurancePolicy $policy): bool
    {
        return $policy->user_id === $user->id;
    }

    /**
     * Prevención de IDOR: solo el corredor dueño puede eliminar su póliza.
     */
    public function delete(User $user, InsurancePolicy $policy): bool
    {
        return $policy->user_id === $user->id;
    }

    /**
     * Prevención de IDOR: solo el corredor dueño puede registrar siniestros en su póliza.
     */
    public function addClaim(User $user, InsurancePolicy $policy): bool
    {
        return $policy->user_id === $user->id;
    }
}
