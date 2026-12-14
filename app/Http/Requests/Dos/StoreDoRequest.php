<?php

namespace App\Http\Requests\Dos;

use App\Enums\PaymentMode;
use App\Models\Setting;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('dos.add') ?? false;
    }

    public function rules(): array
    {
        $maxFutureDays = (int) Setting::getValue('future_do_days_limit', 1);
        $maxDate = now()->addDays($maxFutureDays)->toDateString();

        return [
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'owner_id' => [
                'nullable',
                'integer',
                Rule::exists('owners', 'id')->where(fn ($q) => $q->where('company_id', TenantContext::id())),
            ],
            'update_vehicle_owner' => ['sometimes', 'boolean'],
            'do_date' => ['required', 'date', 'before_or_equal:'.$maxDate],
            'do_time' => ['required', 'string', 'max:10'],
            'payment_mode' => ['required', Rule::enum(PaymentMode::class)],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'cash_amount' => ['nullable', 'numeric', 'min:0'],
            'online_amount' => ['nullable', 'numeric', 'min:0'],
            'online_reference' => ['nullable', 'string', 'max:100'],
            'received_amount' => ['nullable', 'numeric', 'min:0'],
            'override_reason' => ['nullable', 'string', 'max:255'],
            'driver_name' => ['nullable', 'string', 'max:120'],
            'mobile' => ['nullable', 'digits:10'],
            'loading_place' => ['nullable', 'string', 'max:150'],
            'party_name' => ['nullable', 'string', 'max:150'],
            'material' => ['nullable', 'string', 'max:100'],
            'quantity' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:30'],
            'note' => ['nullable', 'string', 'max:1000'],
            'idempotency_key' => ['nullable', 'string', 'max:80'],
        ];
    }
}
