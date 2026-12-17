<?php

namespace Database\Seeders;

use App\Models\Claim;
use App\Models\InsurancePolicy;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $brokerAna = User::updateOrCreate(
            ['email' => 'ana.corredora@seguros.test'],
            [
                'name' => 'Ana García (Corredora Senior)',
                'password' => 'password123',
            ],
        );

        $brokerCarlos = User::updateOrCreate(
            ['email' => 'carlos.corredor@seguros.test'],
            [
                'name' => 'Carlos Méndez (Corredor Comercial)',
                'password' => 'password123',
            ],
        );

        $policyAuto = InsurancePolicy::updateOrCreate(
            ['policy_number' => 'POL-2026-0001'],
            [
                'user_id' => $brokerAna->id,
                'holder_name' => 'Laura Fernández',
                'type' => 'auto',
                'premium_amount' => 640.50,
                'status' => 'active',
                'effective_date' => '2026-01-15',
                'expiration_date' => '2027-01-15',
            ],
        );

        Claim::updateOrCreate(
            ['claim_number' => 'CLM-2026-0001'],
            [
                'insurance_policy_id' => $policyAuto->id,
                'description' => 'Nota de apertura: inspección vehicular sin daños previos.',
                'claimed_amount' => 0.00,
                'status' => 'approved',
                'reported_at' => now()->subDays(12),
            ],
        );

        Claim::updateOrCreate(
            ['claim_number' => 'CLM-2026-0002'],
            [
                'insurance_policy_id' => $policyAuto->id,
                'description' => 'Rotura de parabrisas delantero por impacto de piedra en autopista.',
                'claimed_amount' => 420.00,
                'status' => 'in_review',
                'reported_at' => now()->subDays(2),
            ],
        );

        $policyHome = InsurancePolicy::updateOrCreate(
            ['policy_number' => 'POL-2026-0002'],
            [
                'user_id' => $brokerAna->id,
                'holder_name' => 'Martín Rivas',
                'type' => 'home',
                'premium_amount' => 490.00,
                'status' => 'active',
                'effective_date' => '2026-03-01',
                'expiration_date' => '2027-03-01',
            ],
        );

        Claim::updateOrCreate(
            ['claim_number' => 'CLM-2026-0003'],
            [
                'insurance_policy_id' => $policyHome->id,
                'description' => 'Nota de apertura: cobertura integral de vivienda verificada.',
                'claimed_amount' => 0.00,
                'status' => 'open',
                'reported_at' => now()->subDays(5),
            ],
        );

        $policyBusiness = InsurancePolicy::updateOrCreate(
            ['policy_number' => 'POL-2026-9001'],
            [
                'user_id' => $brokerCarlos->id,
                'holder_name' => 'Logística Norte S.A.',
                'type' => 'business',
                'premium_amount' => 2850.00,
                'status' => 'active',
                'effective_date' => '2026-02-10',
                'expiration_date' => '2027-02-10',
            ],
        );

        Claim::updateOrCreate(
            ['claim_number' => 'CLM-2026-9001'],
            [
                'insurance_policy_id' => $policyBusiness->id,
                'description' => 'Nota de apertura: póliza de responsabilidad civil comercial emitida.',
                'claimed_amount' => 0.00,
                'status' => 'open',
                'reported_at' => now()->subDays(7),
            ],
        );
    }
}
