<x-app-layout :title="__('app.dashboard')" :headerTitle="__('app.dashboard')">
    <div class="space-y-6">
        {{-- Quick Action Buttons --}}
        <div class="flex flex-wrap gap-3">
            @can('dos.add')
                <a href="{{ route('dos.create') }}" class="px-5 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow">
                    ➕ नया DO (New DO)
                </a>
            @endcan
            @can('vehicles.add')
                <a href="{{ route('vehicles.create') }}" class="px-4 py-3 rounded-xl bg-navy-800 hover:bg-navy-900 text-white font-semibold text-sm shadow">
                    🚛 नई गाड़ी (Add Vehicle)
                </a>
            @endcan
            @can('payments.add')
                <a href="{{ route('payments.create') }}" class="px-4 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm shadow">
                    💰 पेमेंट जमा (Add Payment)
                </a>
            @endcan
            @can('expenses.add')
                <a href="{{ route('expenses.index') }}" class="px-4 py-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-semibold text-sm shadow">
                    💸 खर्च जोड़ें (Add Expense)
                </a>
            @endcan
        </div>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase text-slate-500">आज के DO (Today's DO Count)</div>
                <div class="mt-2 text-3xl font-extrabold text-navy-800">{{ $stats['today_do_count'] }}</div>
                <div class="mt-1 text-xs text-slate-600">Billed: {{ \App\Support\MoneyHelper::formatInr($stats['today_do_billed']) }}</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase text-slate-500">आज की नकद वसूली (Today Cash Collected)</div>
                <div class="mt-2 text-3xl font-extrabold text-emerald-700">{{ \App\Support\MoneyHelper::formatInr($stats['today_cash_collected']) }}</div>
                <div class="mt-1 text-xs text-slate-600">Cash DO + Credit Collections</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase text-slate-500">कुल बकाया (Total Credit Outstanding)</div>
                <div class="mt-2 text-3xl font-extrabold text-red-600">{{ \App\Support\MoneyHelper::formatInr($stats['total_credit_outstanding']) }}</div>
                <div class="mt-1 text-xs text-slate-600">Across all vehicles</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase text-slate-500">सक्रिय गाड़ियां (Registered Vehicles)</div>
                <div class="mt-2 text-3xl font-extrabold text-navy-800">{{ $stats['registered_vehicles'] }}</div>
                <div class="mt-1 text-xs text-slate-600">Active fleet</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase text-slate-500">आज का खर्च (Today's Expenses)</div>
                <div class="mt-2 text-3xl font-extrabold text-amber-700">{{ \App\Support\MoneyHelper::formatInr($stats['today_expenses']) }}</div>
                <div class="mt-1 text-xs text-slate-600">All expense modes</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase text-slate-500">आज का शुद्ध कैश (Today Net Cash)</div>
                <div class="mt-2 text-3xl font-extrabold {{ $stats['today_net_cash'] >= 0 ? 'text-blue-700' : 'text-red-600' }}">
                    {{ \App\Support\MoneyHelper::formatInr($stats['today_net_cash']) }}
                </div>
                <div class="mt-1 text-xs text-slate-600">Cash Collected - Expenses</div>
            </div>
        </div>

        {{-- Chart --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-navy-800">DO, Collection & Expense Trend (पिछले {{ $days }} दिन)</h3>
                <div class="inline-flex rounded-lg border border-slate-300 overflow-hidden text-xs font-semibold">
                    <a href="{{ route('dashboard', ['days' => 7]) }}" class="px-3 py-1.5 {{ $days === 7 ? 'bg-navy-800 text-white' : 'bg-white text-slate-700' }}">7 Days</a>
                    <a href="{{ route('dashboard', ['days' => 30]) }}" class="px-3 py-1.5 {{ $days === 30 ? 'bg-navy-800 text-white' : 'bg-white text-slate-700' }}">30 Days</a>
                </div>
            </div>
            <div class="h-72">
                <canvas id="trendChart"></canvas>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Recent DOs --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <h3 class="font-bold text-navy-800">हालिया DO (Recent DOs)</h3>
                    @can('dos.view')
                        <a href="{{ route('dos.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">View all →</a>
                    @endcan
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5 text-left">DO No</th>
                                <th class="px-4 py-2.5 text-left">Vehicle</th>
                                <th class="px-4 py-2.5 text-left">Mode</th>
                                <th class="px-4 py-2.5 text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse ($recentDos as $d)
                                <tr>
                                    <td class="px-4 py-2.5 font-semibold text-blue-700">
                                        <a href="{{ route('dos.receipt', $d) }}">{{ $d->do_no }}</a>
                                        <div class="text-[11px] text-slate-500">{{ $d->do_date->format('d-m-Y') }}</div>
                                    </td>
                                    <td class="px-4 py-2.5">{{ $d->vehicle_code }} &bull; {{ $d->vehicle_number }}</td>
                                    <td class="px-4 py-2.5 uppercase text-xs font-semibold">{{ $d->payment_mode->value }}</td>
                                    <td class="px-4 py-2.5 text-right font-bold">{{ \App\Support\MoneyHelper::formatInr($d->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">No DOs recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Top Defaulters --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <h3 class="font-bold text-navy-800">शीर्ष बकाया गाड़ियां (Top Credit Outstandings)</h3>
                    @can('ledger.view')
                        <a href="{{ route('ledger.index', ['only_due' => 1]) }}" class="text-xs font-semibold text-blue-600 hover:underline">Khata →</a>
                    @endcan
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5 text-left">Vehicle</th>
                                <th class="px-4 py-2.5 text-left">Owner</th>
                                <th class="px-4 py-2.5 text-right">Outstanding</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse ($stats['top_defaulters'] as $row)
                                <tr>
                                    <td class="px-4 py-2.5 font-semibold text-navy-800">
                                        <a href="{{ route('ledger.show', $row['vehicle_id']) }}" class="hover:underline">
                                            {{ $row['code'] }} — {{ $row['number'] }}
                                        </a>
                                    </td>
                                    <td class="px-4 py-2.5 text-slate-600">{{ $row['owner_name'] ?? '-' }}</td>
                                    <td class="px-4 py-2.5 text-right font-bold text-red-600">{{ \App\Support\MoneyHelper::formatInr($row['outstanding']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-4 py-6 text-center text-slate-500">No credit outstanding!</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const ctx = document.getElementById('trendChart');
            if (!ctx || typeof window.Chart === 'undefined') return;
            const data = @json($chartData);
            new window.Chart(ctx, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [
                        { label: 'DO Amount', data: data.do, backgroundColor: '#142d4e' },
                        { label: 'Cash + Payments', data: data.collection, backgroundColor: '#2563eb' },
                        { label: 'Expenses', data: data.expense, backgroundColor: '#f59e0b' },
                    ]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        });
    </script>
</x-app-layout>
