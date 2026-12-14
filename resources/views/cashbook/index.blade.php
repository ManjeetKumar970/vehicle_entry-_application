<x-app-layout title="Daily Cash Book & Day Lock" headerTitle="Cash Book & Day Close / दैनिक रोकड़ बही">
    <div class="space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
            <form method="GET" action="{{ route('cashbook.index') }}" class="flex items-center gap-3">
                <input type="date" name="date" value="{{ $date }}" class="rounded-xl border-slate-300 text-sm" />
                <button type="submit" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-semibold">Show Cash Book</button>
            </form>

            @can('day.lock')
                @if (! $cashBook['is_locked'])
                    <form method="POST" action="{{ route('cashbook.lock') }}" class="flex items-center gap-2">
                        @csrf
                        <input type="hidden" name="lock_date" value="{{ $date }}" />
                        <input type="text" name="note" placeholder="Closing remark..." class="rounded-xl border-slate-300 text-sm" />
                        <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 text-white text-sm font-bold">🔒 Lock This Date</button>
                    </form>
                @else
                    <span class="px-4 py-2 rounded-xl bg-red-100 text-red-800 text-sm font-bold">🔒 Date Locked</span>
                @endif
            @endcan
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-xs text-slate-500 uppercase font-semibold">Opening Cash</div>
                <div class="mt-1 text-xl font-extrabold text-slate-900">{{ \App\Support\MoneyHelper::formatInr($cashBook['opening_cash']) }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-xs text-slate-500 uppercase font-semibold">(+) Cash DOs</div>
                <div class="mt-1 text-xl font-extrabold text-emerald-700">{{ \App\Support\MoneyHelper::formatInr($cashBook['cash_do_receipts']) }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-xs text-slate-500 uppercase font-semibold">(+) Cash Payments</div>
                <div class="mt-1 text-xl font-extrabold text-emerald-700">{{ \App\Support\MoneyHelper::formatInr($cashBook['cash_payments']) }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-xs text-slate-500 uppercase font-semibold">(-) Cash Expenses</div>
                <div class="mt-1 text-xl font-extrabold text-amber-700">{{ \App\Support\MoneyHelper::formatInr($cashBook['cash_expenses']) }}</div>
            </div>
            <div class="bg-navy-800 rounded-2xl p-4 text-white shadow-sm">
                <div class="text-xs text-blue-200 uppercase font-semibold">(=) Closing Cash</div>
                <div class="mt-1 text-xl font-extrabold">{{ \App\Support\MoneyHelper::formatInr($cashBook['closing_cash']) }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="bg-blue-50 rounded-2xl border border-blue-200 p-4 shadow-sm flex items-center justify-between">
                <div>
                    <div class="text-xs text-blue-800 uppercase font-semibold">Online / UPI on DOs (Bank — Not in Cash Drawer)</div>
                    <div class="mt-1 text-lg font-extrabold text-blue-900">{{ \App\Support\MoneyHelper::formatInr($cashBook['online_do_receipts'] ?? 0) }}</div>
                </div>
                <span class="text-2xl">📱</span>
            </div>
            <div class="bg-blue-50 rounded-2xl border border-blue-200 p-4 shadow-sm flex items-center justify-between">
                <div>
                    <div class="text-xs text-blue-800 uppercase font-semibold">Online / Bank Credit Payments (Not in Cash Drawer)</div>
                    <div class="mt-1 text-lg font-extrabold text-blue-900">{{ \App\Support\MoneyHelper::formatInr($cashBook['online_payments'] ?? 0) }}</div>
                </div>
                <span class="text-2xl">🏦</span>
            </div>
        </div>

        @can('day.lock')
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <h3 class="font-bold text-navy-800 mb-3">Locked Dates History</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr><th class="px-3 py-2 text-left">Locked Date</th><th class="px-3 py-2 text-left">Locked By</th><th class="px-3 py-2 text-left">Note</th><th class="px-3 py-2 text-right">Action</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse ($recentLocks as $lock)
                                <tr>
                                    <td class="px-3 py-2 font-bold">{{ $lock->lock_date->format('d-m-Y') }}</td>
                                    <td class="px-3 py-2">{{ $lock->locker?->username ?? '-' }} ({{ $lock->locked_at->format('d-m-Y H:i') }})</td>
                                    <td class="px-3 py-2">{{ $lock->note ?: '-' }}</td>
                                    <td class="px-3 py-2 text-right">
                                        <form method="POST" action="{{ route('cashbook.unlock', $lock) }}">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-3 py-1 rounded-lg bg-amber-100 text-amber-900 text-xs font-bold">Unlock</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-3 py-4 text-slate-500">No dates locked yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endcan
    </div>
</x-app-layout>
