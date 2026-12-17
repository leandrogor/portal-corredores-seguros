<?php

namespace App\Http\Resources;

use App\Models\InsurancePolicy;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin InsurancePolicy
 */
class InsurancePolicyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'policy_number' => $this->policy_number,
            'holder_name' => $this->holder_name,
            'type' => $this->type,
            'premium_amount' => (float) $this->premium_amount,
            'status' => $this->status,
            'effective_date' => $this->effective_date?->format('Y-m-d'),
            'expiration_date' => $this->expiration_date?->format('Y-m-d'),
            'claims' => ClaimResource::collection($this->whenLoaded('claims')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
