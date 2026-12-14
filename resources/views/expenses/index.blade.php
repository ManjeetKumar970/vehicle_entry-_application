<x-app-layout :title="__('app.expenses')" :headerTitle="__('app.expenses')">
    <div class="space-y-6">
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            {{-- Add Expense / Past Book Entry Form --}}
            @can('expenses.add')
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <h3 class="font-bold text-navy-800 mb-3">नया खर्च / पुराना खाता जोड़ें</h3>
                    <form method="POST" action="{{ route('expenses.store') }}" enctype="multipart/form-data" class="space-y-3 text-sm">
                        @csrf
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold mb-1">Date *</label>
                                <input type="date" name="expense_date" value="{{ old('expense_date', now()->toDateString()) }}" required class="w-full rounded-xl border-slate-300 text-sm" />
                                <x-input-error :messages="$errors->get('expense_date')" class="mt-1" />
                            </div>
                            <div>
                                <label class="block font-semibold mb-1">Amount (₹) *</label>
                                <input type="number" step="0.01" name="amount" value="{{ old('amount') }}" required class="w-full rounded-xl border-slate-300 text-sm font-bold" />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold mb-1">Category *</label>
                                <select name="category_id" required class="w-full rounded-xl border-slate-300 text-sm">
                                    @foreach ($activeCategories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold mb-1">Mode *</label>
                                <select name="mode" required class="w-full rounded-xl border-slate-300 text-sm">
                                    <option value="cash">Cash</option>
                                    <option value="upi">UPI</option>
                                    <option value="bank">Bank</option>
                                    <option value="credit">Credit (उधार)</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold mb-1">Vendor / Paid To</label>
                                <input type="text" name="vendor" value="{{ old('vendor') }}" class="w-full rounded-xl border-slate-300 text-sm" />
                            </div>
                            <div>
                                <label class="block font-semibold mb-1">Spent By</label>
                                <input type="text" name="spent_by" value="{{ old('spent_by') }}" class="w-full rounded-xl border-slate-300 text-sm" />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold mb-1">Linked Vehicle</label>
                                <select name="vehicle_id" class="w-full rounded-xl border-slate-300 text-sm">
                                    <option value="">None</option>
                                    @foreach ($vehicles as $v)
                                        <option value="{{ $v->id }}">{{ $v->code }} ({{ $v->number }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold mb-1">Bill / Receipt No</label>
                                <input type="text" name="bill_no" value="{{ old('bill_no') }}" class="w-full rounded-xl border-slate-300 text-sm" />
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold mb-1">Description / Purpose</label>
                            <input type="text" name="description" value="{{ old('description') }}" class="w-full rounded-xl border-slate-300 text-sm" placeholder="e.g. Old register entry / Diesel" />
                        </div>

                        <div>
                            <label class="block font-semibold mb-1">Bill Photo / PDF (≤ 5MB)</label>
                            <input type="file" name="attachment" class="text-xs w-full" />
                        </div>

                        <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold shadow">
                            Save Expense
                        </button>
                    </form>

                    {{-- Quick Category Manager --}}
                    <div class="mt-6 pt-4 border-t border-slate-200">
                        <h4 class="text-xs font-bold uppercase text-slate-600 mb-2">Manage Categories (श्रेणियां)</h4>
                        <form method="POST" action="{{ route('expense-categories.store') }}" class="flex gap-2 mb-3">
                            @csrf
                            <input type="text" name="name" required placeholder="New category..." class="flex-1 rounded-xl border-slate-300 text-xs" />
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-navy-800 text-white text-xs font-bold">Add</button>
                        </form>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($categories as $cat)
                                <form method="POST" action="{{ route('expense-categories.toggle', $cat) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="px-2 py-1 rounded-lg text-[11px] font-semibold {{ $cat->is_active ? 'bg-slate-100 text-slate-800' : 'bg-red-100 text-red-700 line-through' }}">
                                        {{ $cat->name }}
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endcan

            {{-- Expense List --}}
            <div class="xl:col-span-2 space-y-4">
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
                    <form method="GET" action="{{ route('expenses.index') }}" class="flex flex-wrap items-center gap-2">
                        <input type="text" name="search" value="{{ $search }}" placeholder="Search vendor/desc..." class="rounded-xl border-slate-300 text-sm w-44" />
                        <select name="category_id" class="rounded-xl border-slate-300 text-sm">
                            <option value="">All Categories</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" {{ (string) $categoryId === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        <input type="date" name="date_from" value="{{ $dateFrom }}" class="rounded-xl border-slate-300 text-sm" />
                        <input type="date" name="date_to" value="{{ $dateTo }}" class="rounded-xl border-slate-300 text-sm" />
                        <button type="submit" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-semibold">{{ __('app.filter') }}</button>
                    </form>
                    <div class="text-sm font-bold text-amber-800">Total: {{ \App\Support\MoneyHelper::formatInr($totalAmount) }}</div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-navy-800 text-white">
                                <tr>
                                    <th class="px-4 py-3 text-left">Exp No / Date</th>
                                    <th class="px-4 py-3 text-left">Category / Mode</th>
                                    <th class="px-4 py-3 text-left">Details</th>
                                    <th class="px-4 py-3 text-right">Amount</th>
                                    <th class="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @forelse ($expenseList as $exp)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-3">
                                            <div class="font-bold text-navy-800">{{ $exp->expense_no }}</div>
                                            <div class="text-xs text-slate-500">{{ $exp->expense_date->format('d-m-Y') }}</div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="font-semibold">{{ $exp->category?->name }}</div>
                                            <div class="text-xs uppercase text-slate-500">{{ $exp->mode->value }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-600">
                                            <div>{{ $exp->description ?: '-' }}</div>
                                            <div>Vendor: {{ $exp->vendor ?: '-' }} | By: {{ $exp->spent_by ?: '-' }}</div>
                                            @if ($exp->attachment_path)
                                                <a href="{{ route('expenses.attachment', $exp) }}" class="text-blue-600 font-semibold hover:underline">📎 View Bill</a>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right font-bold text-amber-800">{{ \App\Support\MoneyHelper::formatInr($exp->amount) }}</td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                            @can('update', $exp)
                                                <a href="{{ route('expenses.edit', $exp) }}" class="px-2.5 py-1.5 rounded-lg bg-amber-100 text-amber-900 text-xs font-semibold">Edit</a>
                                            @endcan
                                            @can('delete', $exp)
                                                <form method="POST" action="{{ route('expenses.destroy', $exp) }}" class="inline" onsubmit="return confirm('Archive this expense?');">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-red-100 text-red-800 text-xs font-semibold">Delete</button>
                                                </form>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No expenses found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="px-4 py-3 border-t border-slate-200">{{ $expenseList->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
