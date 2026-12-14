<x-app-layout title="Edit Expense" headerTitle="Edit Expense: {{ $expense->expense_no }}">
    <div class="max-w-2xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <form method="POST" action="{{ route('expenses.update', $expense) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold mb-1">Date *</label>
                    <input type="date" name="expense_date" value="{{ old('expense_date', $expense->expense_date->toDateString()) }}" required class="w-full rounded-xl border-slate-300" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Amount (₹) *</label>
                    <input type="number" step="0.01" name="amount" value="{{ old('amount', $expense->amount) }}" required class="w-full rounded-xl border-slate-300 font-bold" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Category *</label>
                    <select name="category_id" required class="w-full rounded-xl border-slate-300">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (int) old('category_id', $expense->category_id) === $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Mode *</label>
                    <select name="mode" required class="w-full rounded-xl border-slate-300">
                        @foreach (['cash', 'upi', 'bank', 'credit'] as $m)
                            <option value="{{ $m }}" {{ old('mode', $expense->mode->value) === $m ? 'selected' : '' }}>{{ strtoupper($m) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Vendor</label>
                    <input type="text" name="vendor" value="{{ old('vendor', $expense->vendor) }}" class="w-full rounded-xl border-slate-300" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Spent By</label>
                    <input type="text" name="spent_by" value="{{ old('spent_by', $expense->spent_by) }}" class="w-full rounded-xl border-slate-300" />
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold mb-1">Description</label>
                    <input type="text" name="description" value="{{ old('description', $expense->description) }}" class="w-full rounded-xl border-slate-300" />
                </div>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('expenses.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">{{ __('app.cancel') }}</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-bold shadow">Update Expense</button>
            </div>
        </form>
    </div>
</x-app-layout>
