<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_broker_can_login_with_valid_credentials_and_receive_sanctum_token(): void
    {
        $broker = User::factory()->create([
            'email' => 'corredor@seguros.test',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'corredor@seguros.test',
            'password' => 'secret123',
        ]);

        $response
            ->assertOk()
            ->assertJsonStructure([
                'token',
                'broker' => ['id', 'name', 'email'],
            ])
            ->assertJsonPath('broker.id', $broker->id)
            ->assertJsonPath('broker.email', 'corredor@seguros.test');

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_login_rejects_invalid_credentials_with_422(): void
    {
        User::factory()->create([
            'email' => 'corredor@seguros.test',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'corredor@seguros.test',
            'password' => 'wrong-password',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_validates_required_fields_with_422(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'not-an-email',
            'password' => '',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_unauthenticated_requests_to_protected_routes_return_401(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
        $this->getJson('/api/policies')->assertUnauthorized();
    }

    public function test_me_and_logout_manage_sanctum_token_lifecycle(): void
    {
        $broker = User::factory()->create([
            'email' => 'ana@seguros.test',
            'password' => 'secret123',
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'ana@seguros.test',
            'password' => 'secret123',
        ])->assertOk();

        $token = (string) $loginResponse->json('token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('broker.id', $broker->id)
            ->assertJsonPath('broker.email', 'ana@seguros.test');

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Sesión cerrada correctamente.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
