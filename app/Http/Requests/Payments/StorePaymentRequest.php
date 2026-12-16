<?php

namespace App\Http\Requests\Payments;

use App\Enums\CollectionMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'owner_id' => ['nullable', 'required_without:vehicle_id', 'integer', 'exists:owners,id'],
            'vehicle_id' => ['nullable', 'required_without:owner_id', 'integer', 'exists:vehicles,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'mode' => ['required', Rule::enum(CollectionMode::class)],
            'reference' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:1000'],
            'manual_allocations' => ['nullable', 'array'],
            'manual_allocations.*' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * Ensure total settled amount (paid + discount) is strictly positive.
     *
     * @return list<\Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $amount = (float) ($this->input('amount') ?? 0);
                $discount = (float) ($this->input('discount_amount') ?? 0);

                if (($amount + $discount) <= 0) {
                    $validator->errors()->add('amount', 'Enter a positive payment amount or discount.');
                }
            },
        ];
    }
}
