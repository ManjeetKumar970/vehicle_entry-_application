<?php

namespace App\Http\Requests\Expenses;

use App\Enums\ExpenseMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('expenses.add') || $this->user()?->can('expenses.edit')) ?? false;
    }

    public function rules(): array
    {
        return [
            'expense_date' => ['required', 'date'],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('expense_categories', 'id')->where(function ($q) {
                    $q->where('is_active', true);
                }),
            ],
            'amount' => ['required', 'numeric', 'gt:0'],
            'mode' => ['required', Rule::enum(ExpenseMode::class)],
            'vendor' => ['nullable', 'string', 'max:150'],
            'spent_by' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
            'delivery_order_id' => ['nullable', 'integer', 'exists:delivery_orders,id'],
            'bill_no' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }
}
