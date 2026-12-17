<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Claim extends Model
{
    use HasFactory;

    public const STATUSES = ['open', 'in_review', 'approved', 'rejected'];

    /**
     * Atributos asignables explícitamente (prevención de Mass Assignment).
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'insurance_policy_id',
        'claim_number',
        'description',
        'claimed_amount',
        'status',
        'reported_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'claimed_amount' => 'decimal:2',
            'reported_at' => 'datetime',
        ];
    }

    /**
     * Póliza a la que pertenece el siniestro.
     *
     * @return BelongsTo<InsurancePolicy, Claim>
     */
    public function insurancePolicy(): BelongsTo
    {
        return $this->belongsTo(InsurancePolicy::class, 'insurance_policy_id');
    }
}
