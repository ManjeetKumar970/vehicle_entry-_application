<?php

namespace App\Http\Requests\Payments;

use App\Enums\CollectionMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('payments.add') || $this->user()?->can('payments.edit')) ?? false;
    }

    public function rules(): array
    {
        return [
            'pay_date' => ['required', 'date'],
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'mode' => ['required', Rule::enum(CollectionMode::class)],
            'reference' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:1000'],
            'manual_allocations' => ['nullable', 'array'],
            'manual_allocations.*' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
