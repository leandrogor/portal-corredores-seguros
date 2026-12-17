<?php

namespace App\Repositories\Contracts;

use App\Models\User;

interface UserRepositoryInterface
{
    /**
     * Busca un corredor por su correo electrónico.
     */
    public function findByEmail(string $email): ?User;
}
