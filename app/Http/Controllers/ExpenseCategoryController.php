<?php

namespace App\Http\Controllers;

use App\Models\ExpenseCategory;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseCategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('expenses.add') || $request->user()->can('expenses.edit'), 403);

        $companyId = TenantContext::id();
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('expense_categories', 'name')->where(fn ($q) => $q->where('company_id', $companyId)),
            ],
        ]);

        ExpenseCategory::create([
            'name' => trim($validated['name']),
            'is_active' => true,
        ]);

        return back()->with('success', "Category '{$validated['name']}' added.");
    }

    public function toggle(Request $request, ExpenseCategory $category): RedirectResponse
    {
        abort_unless($request->user()->can('expenses.edit'), 403);

        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('success', "Category '{$category->name}' updated.");
    }
}
