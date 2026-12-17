<?php

namespace App\Http\Requests;

use App\Models\Claim;
use App\Models\InsurancePolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var InsurancePolicy|null $policy */
        $policy = $this->route('policy');

        return $policy !== null && $this->user()?->can('addClaim', $policy) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'min:5', 'max:1000'],
            'claimed_amount' => ['required', 'numeric', 'min:0', 'max:9999999.99'],
            'status' => ['sometimes', 'string', Rule::in(Claim::STATUSES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'description.required' => 'La descripción del siniestro es obligatoria.',
            'description.min' => 'La descripción del siniestro debe tener al menos 5 caracteres.',
            'claimed_amount.min' => 'El importe reclamado no puede ser negativo.',
        ];
    }
}
