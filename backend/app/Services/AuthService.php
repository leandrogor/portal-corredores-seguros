<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    /**
     * Autentica al corredor y emite un token personal de Sanctum.
     *
     * @return array{token: string, broker: User}
     */
    public function login(string $email, string $password): array
    {
        $user = $this->userRepository->findByEmail($email);

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Las credenciales proporcionadas no son válidas.'],
            ]);
        }

        $token = $user->createToken('broker-portal')->plainTextToken;

        return [
            'token' => $token,
            'broker' => $user,
        ];
    }

    /**
     * Revoca el token de acceso actual del corredor autenticado.
     */
    public function logout(?User $user): void
    {
        $user?->currentAccessToken()?->delete();
    }
}
