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
        Schema::create('insurance_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('policy_number', 50)->unique();
            $table->string('holder_name', 150);
            $table->string('type', 30);
            $table->decimal('premium_amount', 10, 2);
            $table->string('status', 20)->default('active');
            $table->date('effective_date');
            $table->date('expiration_date');
            $table->timestamps();

            $table->index(['user_id', 'status'], 'idx_policies_user_status');
            $table->index('expiration_date', 'idx_policies_expiration_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('insurance_policies');
    }
};
