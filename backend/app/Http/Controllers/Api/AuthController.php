<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\BrokerResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        $result = $this->authService->login(
            (string) $credentials['email'],
            (string) $credentials['password'],
        );

        return response()->json([
            'token' => $result['token'],
            'broker' => BrokerResource::make($result['broker'])->resolve($request),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'broker' => BrokerResource::make($request->user())->resolve($request),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }
}
