<?php

namespace Tests\Feature;

use App\Exceptions\ClaimPersistenceException;
use App\Models\Claim;
use App\Models\InsurancePolicy;
use App\Models\User;
use App\Repositories\Contracts\PolicyRepositoryInterface;
use App\Repositories\EloquentPolicyRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InsurancePolicyApiTest extends TestCase
{
    use RefreshDatabase;

    private const POLICIES_ENDPOINT = '/api/policies';

    private const SAMPLE_HOLDER = 'Sofía Morales';

    private const INITIAL_CLAIM_NOTE = 'Nota de apertura: vehículo inspeccionado sin siniestros previos.';

    public function test_broker_can_create_policy_with_initial_claim_atomically_and_receives_201(): void
    {
        $broker = User::factory()->create();
        Sanctum::actingAs($broker);

        $payload = [
            'policy_number' => 'POL-2026-1001',
            'holder_name' => self::SAMPLE_HOLDER,
            'type' => 'auto',
            'premium_amount' => 750.25,
            'status' => 'active',
            'effective_date' => '2026-04-01',
            'expiration_date' => '2027-04-01',
            'initial_claim_description' => self::INITIAL_CLAIM_NOTE,
            'initial_claim_amount' => 0,
        ];

        $response = $this->postJson(self::POLICIES_ENDPOINT, $payload);

        $response
            ->assertCreated()
            ->assertJsonPath('data.policy_number', 'POL-2026-1001')
            ->assertJsonPath('data.holder_name', self::SAMPLE_HOLDER)
            ->assertJsonPath('data.user_id', $broker->id)
            ->assertJsonCount(1, 'data.claims')
            ->assertJsonPath('data.claims.0.description', self::INITIAL_CLAIM_NOTE);

        $this->assertDatabaseHas('insurance_policies', [
            'user_id' => $broker->id,
            'policy_number' => 'POL-2026-1001',
            'holder_name' => self::SAMPLE_HOLDER,
            'type' => 'auto',
        ]);

        $this->assertDatabaseHas('claims', [
            'description' => self::INITIAL_CLAIM_NOTE,
            'status' => 'open',
        ]);
    }

    public function test_policy_creation_returns_422_on_validation_errors(): void
    {
        $broker = User::factory()->create();
        Sanctum::actingAs($broker);

        $invalidPayload = [
            'policy_number' => 'poliza invalida con espacios',
            'holder_name' => 'A',
            'type' => 'spaceship',
            'premium_amount' => -50,
            'effective_date' => '2026-10-01',
            'expiration_date' => '2026-09-01',
            'initial_claim_description' => 'abc',
        ];

        $response = $this->postJson(self::POLICIES_ENDPOINT, $invalidPayload);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'policy_number',
                'holder_name',
                'type',
                'premium_amount',
                'expiration_date',
                'initial_claim_description',
            ]);

        $this->assertDatabaseCount('insurance_policies', 0);
        $this->assertDatabaseCount('claims', 0);
    }

    public function test_broker_cannot_access_or_modify_another_brokers_policy_preventing_idor_with_403(): void
    {
        $ownerBroker = User::factory()->create();
        $attackerBroker = User::factory()->create();

        $ownersPolicy = InsurancePolicy::factory()
            ->for($ownerBroker)
            ->create(['holder_name' => 'Cliente Protegido']);

        Sanctum::actingAs($attackerBroker);

        $policyUrl = self::POLICIES_ENDPOINT."/{$ownersPolicy->id}";

        // Intento de lectura por IDOR (GET)
        $this->getJson($policyUrl)->assertForbidden();

        // Intento de modificación por IDOR (PATCH)
        $this->patchJson($policyUrl, [
            'holder_name' => 'Cliente Secuestrado',
        ])->assertForbidden();

        // Intento de eliminación por IDOR (DELETE)
        $this->deleteJson($policyUrl)->assertForbidden();

        // Intento de inyectar un siniestro en una póliza ajena por IDOR (POST)
        $this->postJson("{$policyUrl}/claims", [
            'description' => 'Intento no autorizado de registrar siniestro.',
            'claimed_amount' => 999.99,
        ])->assertForbidden();

        $this->assertDatabaseHas('insurance_policies', [
            'id' => $ownersPolicy->id,
            'holder_name' => 'Cliente Protegido',
        ]);
        $this->assertDatabaseCount('claims', 0);
    }

    public function test_listing_policies_uses_eager_loading_and_scopes_to_authenticated_broker(): void
    {
        $broker = User::factory()->create();
        $otherBroker = User::factory()->create();

        $policies = InsurancePolicy::factory()->count(3)->for($broker)->create();
        foreach ($policies as $policy) {
            Claim::factory()->count(2)->for($policy)->create();
        }

        // Póliza de otro corredor que no debe aparecer en el listado
        InsurancePolicy::factory()->for($otherBroker)->create();

        Sanctum::actingAs($broker);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->getJson(self::POLICIES_ENDPOINT);

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonCount(2, 'data.0.claims');

        // Exactamente 2 queries SQL: 1 para insurance_policies + 1 para claims (WHERE IN) -> sin N+1
        $this->assertCount(2, $queries);
    }

    public function test_policy_creation_rolls_back_transaction_if_initial_claim_creation_fails(): void
    {
        $broker = User::factory()->create();
        Sanctum::actingAs($broker);

        // Sustituimos el repositorio vía DI para simular un fallo en la segunda escritura
        $this->app->bind(PolicyRepositoryInterface::class, function () {
            return new class extends EloquentPolicyRepository
            {
                public function createClaim(InsurancePolicy $policy, array $attributes): Claim
                {
                    throw new ClaimPersistenceException('Fallo simulado al registrar la nota/siniestro inicial.');
                }
            };
        });

        $payload = [
            'policy_number' => 'POL-2026-ROLLBACK',
            'holder_name' => 'Cliente Transacción',
            'type' => 'home',
            'premium_amount' => 500,
            'effective_date' => '2026-05-01',
            'expiration_date' => '2027-05-01',
            'initial_claim_description' => 'Esta escritura fallará y debe revertir la póliza.',
            'initial_claim_amount' => 0,
        ];

        $response = $this->postJson(self::POLICIES_ENDPOINT, $payload);

        $response
            ->assertStatus(500)
            ->assertJsonPath('message', 'No se pudo completar la operación. La transacción fue revertida.')
            ->assertJsonMissingPath('trace');

        // ACID: ni la póliza ni el siniestro deben persistir tras el rollback
        $this->assertDatabaseCount('insurance_policies', 0);
        $this->assertDatabaseCount('claims', 0);
    }

    public function test_broker_can_view_update_add_claim_and_delete_own_policy(): void
    {
        $broker = User::factory()->create();
        $policy = InsurancePolicy::factory()->for($broker)->create([
            'policy_number' => 'POL-2026-2001',
            'holder_name' => 'Cliente Inicial',
            'effective_date' => '2026-01-01',
            'expiration_date' => '2027-01-01',
        ]);
        Claim::factory()->for($policy)->create();

        Sanctum::actingAs($broker);

        $policyUrl = self::POLICIES_ENDPOINT."/{$policy->id}";

        $this->getJson($policyUrl)
            ->assertOk()
            ->assertJsonPath('data.policy_number', 'POL-2026-2001')
            ->assertJsonCount(1, 'data.claims');

        $this->patchJson($policyUrl, [
            'holder_name' => '  Cliente Actualizado  ',
            'status' => 'pending',
        ])
            ->assertOk()
            ->assertJsonPath('data.holder_name', 'Cliente Actualizado')
            ->assertJsonPath('data.status', 'pending');

        $this->postJson("{$policyUrl}/claims", [
            'description' => 'Daño por granizo en carrocería delantera.',
            'claimed_amount' => 350.50,
        ])
            ->assertCreated()
            ->assertJsonPath('data.description', 'Daño por granizo en carrocería delantera.')
            ->assertJsonPath('data.claimed_amount', 350.5);

        $this->deleteJson($policyUrl)->assertNoContent();

        $this->assertDatabaseMissing('insurance_policies', ['id' => $policy->id]);
        $this->assertDatabaseCount('claims', 0);
    }

    public function test_policy_update_and_claim_creation_return_422_on_invalid_payloads(): void
    {
        $broker = User::factory()->create();
        $policy = InsurancePolicy::factory()->for($broker)->create([
            'effective_date' => '2026-01-01',
            'expiration_date' => '2027-01-01',
        ]);

        Sanctum::actingAs($broker);

        $policyUrl = self::POLICIES_ENDPOINT."/{$policy->id}";

        $this->patchJson($policyUrl, [
            'effective_date' => '2027-06-01',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['effective_date']);

        $this->postJson("{$policyUrl}/claims", [
            'description' => 'abc',
            'claimed_amount' => -10,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['description', 'claimed_amount']);
    }

    public function test_policy_creation_ignores_client_supplied_user_id_and_rejects_duplicate_policy_number(): void
    {
        $broker = User::factory()->create();
        $otherBroker = User::factory()->create();

        InsurancePolicy::factory()->for($otherBroker)->create([
            'policy_number' => 'POL-2026-DUP',
        ]);

        Sanctum::actingAs($broker);

        $this->postJson(self::POLICIES_ENDPOINT, [
            'user_id' => $otherBroker->id,
            'policy_number' => 'POL-2026-OWN',
            'holder_name' => self::SAMPLE_HOLDER,
            'type' => 'auto',
            'premium_amount' => 400,
            'effective_date' => '2026-04-01',
            'expiration_date' => '2027-04-01',
            'initial_claim_description' => self::INITIAL_CLAIM_NOTE,
        ])
            ->assertCreated()
            ->assertJsonPath('data.user_id', $broker->id);

        $this->postJson(self::POLICIES_ENDPOINT, [
            'policy_number' => 'POL-2026-DUP',
            'holder_name' => self::SAMPLE_HOLDER,
            'type' => 'auto',
            'premium_amount' => 400,
            'effective_date' => '2026-04-01',
            'expiration_date' => '2027-04-01',
            'initial_claim_description' => self::INITIAL_CLAIM_NOTE,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['policy_number']);
    }
}
