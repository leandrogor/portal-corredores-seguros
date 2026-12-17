<?php

namespace App\Http\Requests;

use App\Models\InsurancePolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInsurancePolicyRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var InsurancePolicy|null $policy */
        $policy = $this->route('policy');

        return $policy !== null && $this->user()?->can('update', $policy) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var InsurancePolicy|null $policy */
        $policy = $this->route('policy');

        $effectiveDateRules = ['sometimes', 'date'];
        if (! $this->filled('expiration_date') && $policy?->expiration_date !== null) {
            $effectiveDateRules[] = 'before:'.$policy->expiration_date->format('Y-m-d');
        }

        return [
            'policy_number' => [
                'sometimes',
                'string',
                'max:50',
                'regex:/^[A-Z0-9-]+$/',
                Rule::unique('insurance_policies', 'policy_number')->ignore($policy?->id),
            ],
            'holder_name' => ['sometimes', 'string', 'min:2', 'max:150'],
            'type' => ['sometimes', 'string', Rule::in(InsurancePolicy::TYPES)],
            'premium_amount' => ['sometimes', 'numeric', 'min:1', 'max:9999999.99'],
            'status' => ['sometimes', 'string', Rule::in(InsurancePolicy::STATUSES)],
            'effective_date' => $effectiveDateRules,
            'expiration_date' => [
                'sometimes',
                'date',
                'after:'.($this->filled('effective_date') ? 'effective_date' : ($policy?->effective_date?->format('Y-m-d') ?? 'today')),
            ],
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
            'effective_date.before' => 'La fecha de inicio debe ser anterior a la fecha de vencimiento.',
            'expiration_date.after' => 'La fecha de vencimiento debe ser posterior a la fecha de inicio.',
        ];
    }
}
