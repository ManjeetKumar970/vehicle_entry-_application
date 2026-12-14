<?php

namespace App\Http\Requests\Rates;

use Illuminate\Foundation\Http\FormRequest;

class StoreRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('rates.edit') ?? false;
    }

    public function rules(): array
    {
        return [
            'tyre' => ['required', 'integer', 'min:4', 'max:32'],
            'first_load_rate' => ['required', 'numeric', 'min:0'],
            'second_load_rate' => ['required', 'numeric', 'min:0'],
            'effective_from' => ['required', 'date'],
        ];
    }
}
