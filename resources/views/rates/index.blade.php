<x-app-layout :title="__('app.rates')" :headerTitle="__('app.rates')">
    <div class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Current Rates Grid --}}
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <h3 class="font-bold text-navy-800">वर्तमान दर सूची (Current Rates)</h3>
                    @can('rates.edit')
                        <form method="POST" action="{{ route('rates.reset') }}" onsubmit="return confirm('Reset all tyre rates to original defaults effective today?');">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 text-xs font-bold">
                                Reset to Defaults
                            </button>
                        </form>
                    @endcan
                </div>
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-navy-800 text-white">
                        <tr>
                            <th class="px-4 py-3 text-left">Tyre (चक्का)</th>
                            <th class="px-4 py-3 text-right">1st Load Rate</th>
                            <th class="px-4 py-3 text-right">2nd+ Load Rate</th>
                            <th class="px-4 py-3 text-left">Effective From</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($currentRates as $rate)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-bold text-navy-800">{{ $rate->tyre }} Tyre</td>
                                <td class="px-4 py-3 text-right font-semibold">{{ \App\Support\MoneyHelper::formatInr($rate->first_load_rate) }}</td>
                                <td class="px-4 py-3 text-right font-semibold">{{ \App\Support\MoneyHelper::formatInr($rate->second_load_rate) }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $rate->effective_from->format('d-m-Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Add / Update Rate Form --}}
            @can('rates.edit')
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <h3 class="font-bold text-navy-800 mb-3">दर बदलें / नया टायर जोड़ें</h3>
                    <p class="text-xs text-slate-500 mb-4">Rate changes apply only to future DOs from the effective date; past DOs stay untouched.</p>
                    <form method="POST" action="{{ route('rates.store') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Tyre Count *</label>
                            <input type="number" name="tyre" value="{{ old('tyre', 10) }}" required min="4" max="32" class="w-full rounded-xl border-slate-300" />
                            <x-input-error :messages="$errors->get('tyre')" class="mt-1" />
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">First Load Rate (₹) *</label>
                            <input type="number" step="0.01" name="first_load_rate" value="{{ old('first_load_rate') }}" required class="w-full rounded-xl border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Second+ Load Rate (₹) *</label>
                            <input type="number" step="0.01" name="second_load_rate" value="{{ old('second_load_rate') }}" required class="w-full rounded-xl border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Effective From *</label>
                            <input type="date" name="effective_from" value="{{ old('effective_from', now()->toDateString()) }}" required class="w-full rounded-xl border-slate-300" />
                        </div>
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow">
                            Save New Rate
                        </button>
                    </form>
                </div>
            @endcan
        </div>

        {{-- History --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 font-bold text-navy-800">Rate Change History (दर इतिहास)</div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Tyre</th>
                            <th class="px-4 py-2.5 text-right">First Load</th>
                            <th class="px-4 py-2.5 text-right">Second Load</th>
                            <th class="px-4 py-2.5 text-left">Effective From</th>
                            <th class="px-4 py-2.5 text-left">Updated By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($history as $item)
                            <tr>
                                <td class="px-4 py-2.5 font-semibold">{{ $item->tyre }} Tyre</td>
                                <td class="px-4 py-2.5 text-right">{{ \App\Support\MoneyHelper::formatInr($item->first_load_rate) }}</td>
                                <td class="px-4 py-2.5 text-right">{{ \App\Support\MoneyHelper::formatInr($item->second_load_rate) }}</td>
                                <td class="px-4 py-2.5">{{ $item->effective_from->format('d-m-Y') }}</td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $item->creator?->username ?? 'System Seed' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-slate-200">{{ $history->links() }}</div>
        </div>
    </div>
</x-app-layout>
