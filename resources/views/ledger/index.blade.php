<x-app-layout :title="__('app.ledger')" :headerTitle="__('app.ledger')">
    <div class="space-y-5">
        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-xs font-semibold uppercase text-slate-500">Total DO Amount</div>
                <div class="mt-1 text-2xl font-extrabold text-navy-800">{{ \App\Support\MoneyHelper::formatInr($totals['total_do']) }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-xs font-semibold uppercase text-slate-500">Cash on DO</div>
                <div class="mt-1 text-2xl font-extrabold text-blue-700">{{ \App\Support\MoneyHelper::formatInr($totals['total_cash_on_do']) }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-xs font-semibold uppercase text-slate-500">Credit Payments Received</div>
                <div class="mt-1 text-2xl font-extrabold text-emerald-700">{{ \App\Support\MoneyHelper::formatInr($totals['total_paid']) }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-xs font-semibold uppercase text-slate-500">Total Outstanding</div>
                <div class="mt-1 text-2xl font-extrabold text-red-600">{{ \App\Support\MoneyHelper::formatInr($totals['total_outstanding']) }}</div>
            </div>
        </div>

        {{-- View Mode Toggle & Filters --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex gap-2">
                <a href="{{ route('ledger.index', ['group' => 'vehicle', 'search' => $search, 'only_due' => $onlyDue ? 1 : null]) }}"
                   class="px-4 py-2 rounded-xl text-sm font-bold {{ $groupBy === 'vehicle' ? 'bg-navy-800 text-white' : 'bg-slate-100 text-slate-700' }}">
                    🚛 Vehicle-wise Khata
                </a>
                <a href="{{ route('ledger.index', ['group' => 'owner', 'search' => $search, 'only_due' => $onlyDue ? 1 : null]) }}"
                   class="px-4 py-2 rounded-xl text-sm font-bold {{ $groupBy === 'owner' ? 'bg-navy-800 text-white' : 'bg-slate-100 text-slate-700' }}">
                    👤 Owner-wise Khata (All Vehicles)
                </a>
            </div>

            <form method="GET" action="{{ route('ledger.index') }}" class="flex flex-wrap items-center gap-3">
                <input type="hidden" name="group" value="{{ $groupBy }}" />
                <input type="text" name="search" value="{{ $search }}" placeholder="Vehicle / Owner / Mobile..." class="rounded-xl border-slate-300 text-sm w-64" />
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="only_due" value="1" {{ $onlyDue ? 'checked' : '' }} class="rounded border-slate-300 text-blue-600" />
                    Only With Due
                </label>
                <button type="submit" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-semibold">{{ __('app.filter') }}</button>
                <a href="{{ route('ledger.index', ['group' => $groupBy]) }}" class="px-3 py-2 rounded-xl border border-slate-300 text-sm">{{ __('app.reset') }}</a>
            </form>
        </div>

        @if ($groupBy === 'owner')
            {{-- Owner-wise Consolidated Outstanding & Ageing --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-navy-800 text-white text-xs">
                            <tr>
                                <th class="px-3 py-3 text-left">Owner</th>
                                <th class="px-3 py-3 text-center">Vehicles</th>
                                <th class="px-3 py-3 text-right">Credit + Open</th>
                                <th class="px-3 py-3 text-right">Paid</th>
                                <th class="px-3 py-3 text-right">Outstanding</th>
                                <th class="px-3 py-3 text-left">Oldest Due</th>
                                <th class="px-3 py-3 text-right">0-7d</th>
                                <th class="px-3 py-3 text-right">8-15d</th>
                                <th class="px-3 py-3 text-right">16-30d</th>
                                <th class="px-3 py-3 text-right">30+d</th>
                                <th class="px-3 py-3 text-right">Statement</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse ($ownerOutstandings as $row)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-3 py-3">
                                        <a href="{{ route('owners.show', $row['owner']) }}" class="font-bold text-navy-800 hover:underline">{{ $row['owner']->name }}</a>
                                        <div class="text-xs text-slate-500">{{ $row['owner']->mobile ?: '-' }}</div>
                                    </td>
                                    <td class="px-3 py-3 text-center font-bold text-blue-700">{{ $row['vehicle_count'] }}</td>
                                    <td class="px-3 py-3 text-right">{{ \App\Support\MoneyHelper::formatInr($row['total_credit']) }}</td>
                                    <td class="px-3 py-3 text-right text-emerald-700">{{ \App\Support\MoneyHelper::formatInr($row['total_paid']) }}</td>
                                    <td class="px-3 py-3 text-right font-extrabold {{ $row['outstanding'] > 0 ? 'text-red-600' : 'text-emerald-700' }}">
                                        {{ \App\Support\MoneyHelper::formatInr($row['outstanding']) }}
                                    </td>
                                    <td class="px-3 py-3 text-xs">{{ $row['oldest_due_date']?->format('d-m-Y') ?? '-' }}</td>
                                    <td class="px-3 py-3 text-right text-xs">{{ \App\Support\MoneyHelper::formatInr($row['buckets']['0_7'], false) }}</td>
                                    <td class="px-3 py-3 text-right text-xs">{{ \App\Support\MoneyHelper::formatInr($row['buckets']['8_15'], false) }}</td>
                                    <td class="px-3 py-3 text-right text-xs">{{ \App\Support\MoneyHelper::formatInr($row['buckets']['16_30'], false) }}</td>
                                    <td class="px-3 py-3 text-right text-xs font-semibold text-red-600">{{ \App\Support\MoneyHelper::formatInr($row['buckets']['30_plus'], false) }}</td>
                                    <td class="px-3 py-3 text-right whitespace-nowrap space-x-1">
                                        <a href="{{ route('ledger.owner.show', $row['owner']) }}" class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-xs font-semibold">Khata</a>
                                        <a href="{{ route('ledger.owner.pdf', $row['owner']) }}" class="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-700 text-xs font-semibold">PDF</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="11" class="px-4 py-8 text-center text-slate-500">No owner ledger entries found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            {{-- Vehicle-wise Outstanding & Ageing --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-navy-800 text-white text-xs">
                        <tr>
                            <th class="px-3 py-3 text-left">Vehicle</th>
                            <th class="px-3 py-3 text-right">Credit + Open</th>
                            <th class="px-3 py-3 text-right">Paid</th>
                            <th class="px-3 py-3 text-right">Outstanding</th>
                            <th class="px-3 py-3 text-left">Oldest Due</th>
                            <th class="px-3 py-3 text-right">0-7d</th>
                            <th class="px-3 py-3 text-right">8-15d</th>
                            <th class="px-3 py-3 text-right">16-30d</th>
                            <th class="px-3 py-3 text-right">30+d</th>
                            <th class="px-3 py-3 text-right">Statement</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($outstandings as $row)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-3">
                                    <div class="font-bold text-navy-800">{{ $row['vehicle']->code }} — {{ $row['vehicle']->number }}</div>
                                    <div class="text-xs text-slate-500">
                                        @if ($row['vehicle']->owner)
                                            <a href="{{ route('owners.show', $row['vehicle']->owner) }}" class="text-blue-700 hover:underline">{{ $row['vehicle']->owner->name }}</a>
                                        @else
                                            {{ $row['vehicle']->owner_name ?: '-' }}
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-right">{{ \App\Support\MoneyHelper::formatInr($row['total_credit']) }}</td>
                                <td class="px-3 py-3 text-right text-emerald-700">{{ \App\Support\MoneyHelper::formatInr($row['total_paid']) }}</td>
                                <td class="px-3 py-3 text-right font-extrabold {{ $row['outstanding'] > 0 ? 'text-red-600' : 'text-emerald-700' }}">
                                    {{ \App\Support\MoneyHelper::formatInr($row['outstanding']) }}
                                </td>
                                <td class="px-3 py-3 text-xs">{{ $row['oldest_due_date']?->format('d-m-Y') ?? '-' }}</td>
                                <td class="px-3 py-3 text-right text-xs">{{ \App\Support\MoneyHelper::formatInr($row['buckets']['0_7'], false) }}</td>
                                <td class="px-3 py-3 text-right text-xs">{{ \App\Support\MoneyHelper::formatInr($row['buckets']['8_15'], false) }}</td>
                                <td class="px-3 py-3 text-right text-xs">{{ \App\Support\MoneyHelper::formatInr($row['buckets']['16_30'], false) }}</td>
                                <td class="px-3 py-3 text-right text-xs font-semibold text-red-600">{{ \App\Support\MoneyHelper::formatInr($row['buckets']['30_plus'], false) }}</td>
                                <td class="px-3 py-3 text-right whitespace-nowrap space-x-1">
                                    <a href="{{ route('ledger.show', $row['vehicle']) }}" class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-xs font-semibold">Khata</a>
                                    <a href="{{ route('ledger.pdf', $row['vehicle']) }}" class="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-700 text-xs font-semibold">PDF</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="px-4 py-8 text-center text-slate-500">No ledger entries found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</x-app-layout>
