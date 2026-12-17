<?php

namespace App\Http\Resources;

use App\Models\Claim;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Claim
 */
class ClaimResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'insurance_policy_id' => $this->insurance_policy_id,
            'claim_number' => $this->claim_number,
            'description' => $this->description,
            'claimed_amount' => (float) $this->claimed_amount,
            'status' => $this->status,
            'reported_at' => $this->reported_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
