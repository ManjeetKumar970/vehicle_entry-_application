<?php

namespace App\Http\Requests\Owners;

use Illuminate\Foundation\Http\FormRequest;

class StoreOwnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('vehicles.add') || $this->user()?->can('dos.add')) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'mobile' => ['nullable', 'digits:10'],
            'address' => ['nullable', 'string', 'max:255'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'mobile' => $this->input('mobile') ? trim((string) $this->input('mobile')) : null,
            'opening_balance' => $this->input('opening_balance', 0) ?: 0,
            'is_active' => $this->boolean('is_active', true),
        ]);
    }
}
