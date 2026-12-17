<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insurance_policy_id')
                ->constrained('insurance_policies')
                ->cascadeOnDelete();
            $table->string('claim_number', 50)->unique();
            $table->text('description');
            $table->decimal('claimed_amount', 10, 2)->default(0);
            $table->string('status', 20)->default('open');
            $table->timestamp('reported_at');
            $table->timestamps();

            $table->index(['insurance_policy_id', 'status'], 'idx_claims_policy_status');
            $table->index('reported_at', 'idx_claims_reported_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('claims');
    }
};
