<?php

namespace App\Http\Requests;

use App\Models\InsurancePolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInsurancePolicyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'policy_number' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9-]+$/',
                'unique:insurance_policies,policy_number',
            ],
            'holder_name' => ['required', 'string', 'min:2', 'max:150'],
            'type' => ['required', 'string', Rule::in(InsurancePolicy::TYPES)],
            'premium_amount' => ['required', 'numeric', 'min:1', 'max:9999999.99'],
            'status' => ['sometimes', 'string', Rule::in(InsurancePolicy::STATUSES)],
            'effective_date' => ['required', 'date'],
            'expiration_date' => ['required', 'date', 'after:effective_date'],
            'initial_claim_description' => ['required', 'string', 'min:5', 'max:1000'],
            'initial_claim_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'policy_number.regex' => 'El número de póliza solo puede contener mayúsculas, números y guiones (ej. POL-2026-001).',
            'policy_number.unique' => 'Ya existe una póliza registrada con ese número.',
            'expiration_date.after' => 'La fecha de vencimiento debe ser posterior a la fecha de inicio.',
            'initial_claim_description.required' => 'Debes incluir una nota de apertura o primer siniestro para emitir la póliza.',
        ];
    }
}
