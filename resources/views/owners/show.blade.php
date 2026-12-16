<x-app-layout title="Owner Profile" headerTitle="Owner: {{ $owner->name }}">
    <div class="space-y-5">
        {{-- Header Card --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col lg:flex-row justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2.5">
                    <h2 class="text-xl font-extrabold text-navy-800">{{ $owner->name }}</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $owner->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                        {{ $owner->is_active ? 'ACTIVE' : 'INACTIVE' }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 text-xs font-bold">
                        {{ $statement['summary']['vehicle_count'] }} Vehicles
                    </span>
                </div>
                <p class="text-sm text-slate-600">
                    Mobile: <strong>{{ $owner->mobile ?: '-' }}</strong> &bull;
                    Address: <strong>{{ $owner->address ?: '-' }}</strong> &bull;
                    Opening Balance: <strong>{{ \App\Support\MoneyHelper::formatInr((float) $owner->opening_balance) }}</strong>
                    @if ($owner->credit_limit !== null)
                        &bull; Credit Limit: <strong>{{ \App\Support\MoneyHelper::formatInr((float) $owner->credit_limit) }}</strong>
                    @endif
                </p>
                @if ($owner->note)
                    <p class="text-xs text-slate-500">{{ $owner->note }}</p>
                @endif
            </div>

            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                <div class="text-left sm:text-right">
                    <div class="text-xs text-slate-500 uppercase font-semibold">Consolidated Outstanding</div>
                    <div class="text-2xl font-extrabold {{ $outstanding > 0 ? 'text-red-600' : 'text-emerald-700' }}">
                        {{ \App\Support\MoneyHelper::formatInr($outstanding) }}
                    </div>
                    @if ($owner->credit_limit && $outstanding > (float) $owner->credit_limit)
                        <div class="text-xs font-bold text-red-600">⚠ Exceeds owner limit ({{ \App\Support\MoneyHelper::formatInr($owner->credit_limit) }})</div>
                    @endif
                </div>

                <div class="flex flex-wrap gap-2">
                    @can('payments.add')
                        <a href="{{ route('payments.create', ['owner_id' => $owner->id]) }}"
                           class="px-4 py-2 rounded-xl bg-amber-600 text-white text-xs font-bold shadow">+ Record Owner Payment</a>
                    @endcan
                    @can('ledger.view')
                        <a href="{{ route('ledger.owner.show', [$owner, 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}"
                           class="px-4 py-2 rounded-xl bg-navy-800 text-white text-xs font-bold shadow">📒 Full Owner Khata</a>
                        <a href="{{ route('ledger.owner.pdf', [$owner, 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}"
                           class="px-4 py-2 rounded-xl bg-red-600 text-white text-xs font-bold shadow">⬇ Khata PDF</a>
                    @endcan
                    @can('reports.view')
                        <a href="{{ route('reports.export-excel', ['type' => 'owner_summary', 'owner_id' => $owner->id, 'date_from' => $dateFrom ?: now()->startOfMonth()->toDateString(), 'date_to' => $dateTo ?: now()->toDateString(), 'format' => 'xlsx']) }}"
                           class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold shadow">⬇ Excel Report</a>
                    @endcan
                    @can('vehicles.edit')
                        <a href="{{ route('owners.edit', $owner) }}" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold">Edit</a>
                    @endcan
                </div>
            </div>
        </div>

        {{-- Filter by date --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <form method="GET" action="{{ route('owners.show', $owner) }}" class="flex flex-wrap items-center gap-2.5">
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="rounded-xl border-slate-300 text-sm" />
                <input type="date" name="date_to" value="{{ $dateTo }}" class="rounded-xl border-slate-300 text-sm" />
                <button type="submit" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-semibold">Filter Period</button>
                <a href="{{ route('owners.show', $owner) }}" class="px-3 py-2 rounded-xl border border-slate-300 text-sm">Reset</a>
            </form>
        </div>

        {{-- Vehicle-wise Breakdown --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-bold text-navy-800">Owner's Vehicles Breakdown ({{ $statement['vehicle_breakdown']->count() }})</h3>
                <span class="text-xs text-slate-500">All vehicles linked to {{ $owner->name }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-navy-800 text-white text-xs">
                        <tr>
                            <th class="px-3 py-3 text-left">Code</th>
                            <th class="px-3 py-3 text-left">Vehicle No</th>
                            <th class="px-3 py-3 text-left">Tyre</th>
                            <th class="px-3 py-3 text-right">Period DOs</th>
                            <th class="px-3 py-3 text-right">DO Billed</th>
                            <th class="px-3 py-3 text-right">Cash on DO</th>
                            <th class="px-3 py-3 text-right">Payments</th>
                            <th class="px-3 py-3 text-right">Current Due</th>
                            <th class="px-3 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($statement['vehicle_breakdown'] as $row)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2.5 font-bold text-blue-700">
                                    <a href="{{ route('vehicles.show', $row['vehicle']) }}" class="hover:underline">{{ $row['vehicle']->code }}</a>
                                </td>
                                <td class="px-3 py-2.5 font-semibold">{{ $row['vehicle']->number }}</td>
                                <td class="px-3 py-2.5">{{ $row['vehicle']->tyre }}T</td>
                                <td class="px-3 py-2.5 text-right">{{ $row['do_count'] }}</td>
                                <td class="px-3 py-2.5 text-right">{{ \App\Support\MoneyHelper::formatInr($row['total_do_amount']) }}</td>
                                <td class="px-3 py-2.5 text-right">{{ \App\Support\MoneyHelper::formatInr($row['cash_on_do']) }}</td>
                                <td class="px-3 py-2.5 text-right text-emerald-700">{{ \App\Support\MoneyHelper::formatInr($row['credit_payments']) }}</td>
                                <td class="px-3 py-2.5 text-right font-bold {{ $row['current_outstanding'] > 0 ? 'text-red-600' : 'text-emerald-700' }}">
                                    {{ \App\Support\MoneyHelper::formatInr($row['current_outstanding']) }}
                                </td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap space-x-1">
                                    @can('dos.add')
                                        <a href="{{ route('dos.create', ['vehicle_id' => $row['vehicle']->id]) }}" class="px-2 py-1 rounded bg-blue-100 text-blue-800 text-xs font-semibold">+ DO</a>
                                    @endcan
                                    @can('ledger.view')
                                        <a href="{{ route('ledger.show', $row['vehicle']) }}" class="px-2 py-1 rounded bg-slate-100 text-xs font-semibold">Khata</a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-4 py-8 text-center text-slate-500">No vehicles linked to this owner yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
