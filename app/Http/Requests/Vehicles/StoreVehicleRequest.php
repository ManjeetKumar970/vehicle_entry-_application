<?php

namespace App\Http\Requests\Vehicles;

use App\Enums\VehicleStatus;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('vehicles.add') ?? false;
    }

    public function rules(): array
    {
        $companyId = TenantContext::id();
        $rules = [
            'number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('vehicles', 'number')->where(fn ($q) => $q->where('company_id', $companyId)),
            ],
            'allow_non_standard_number' => ['sometimes', 'boolean'],
            'tyre' => ['required', 'integer', 'min:4', 'max:32'],
            'type' => ['nullable', 'string', 'max:30'],
            'owner_id' => [
                'nullable',
                'integer',
                Rule::exists('owners', 'id')->where(fn ($q) => $q->where('company_id', $companyId)),
            ],
            'owner_name' => ['nullable', 'string', 'max:120'],
            'driver_name' => ['nullable', 'string', 'max:120'],
            'mobile' => ['nullable', 'digits:10'],
            'address' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::enum(VehicleStatus::class)],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'billing_mode' => ['required', 'in:standard,prepaid_trips'],
            'prepaid_trips_total' => ['nullable', 'integer', 'min:0'],
            'prepaid_contract_amount' => ['nullable', 'numeric', 'min:0'],
            'prepaid_contract_paid' => ['nullable', 'numeric', 'min:0'],
            'prepaid_valid_until' => ['nullable', 'date'],
            'prepaid_notes' => ['nullable', 'string', 'max:255'],
        ];

        if (! $this->boolean('allow_non_standard_number')) {
            $rules['number'][] = 'regex:/^[A-Z]{2}\d{1,2}[A-Z]{0,3}\d{4}$/';
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        $normalized = strtoupper(preg_replace('/[\s-]+/', '', (string) $this->input('number')));

        $this->merge([
            'number' => $normalized,
            'status' => $this->input('status', VehicleStatus::Active->value),
            'opening_balance' => $this->input('opening_balance', 0),
            'billing_mode' => $this->input('billing_mode', 'standard'),
            'prepaid_trips_total' => $this->input('prepaid_trips_total', 0),
        ]);
    }

    public function messages(): array
    {
        return [
            'number.regex' => 'गाड़ी नंबर मानक भारतीय प्रारूप (जैसे BR01AB1234) में नहीं है। यदि नंबर सही है तो "Override format warning" चुनें।',
        ];
    }
}
