<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InsurancePolicy extends Model
{
    use HasFactory;

    public const TYPES = ['auto', 'home', 'life', 'health', 'business'];

    public const STATUSES = ['active', 'pending', 'cancelled', 'expired'];

    /**
     * Atributos asignables explícitamente (prevención de Mass Assignment).
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'policy_number',
        'holder_name',
        'type',
        'premium_amount',
        'status',
        'effective_date',
        'expiration_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'premium_amount' => 'decimal:2',
            'effective_date' => 'date:Y-m-d',
            'expiration_date' => 'date:Y-m-d',
        ];
    }

    /**
     * Corredor propietario de la póliza.
     *
     * @return BelongsTo<User, InsurancePolicy>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Una póliza puede tener múltiples siniestros o notas de apertura.
     *
     * @return HasMany<Claim>
     */
    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class, 'insurance_policy_id')->latest('reported_at');
    }
}
