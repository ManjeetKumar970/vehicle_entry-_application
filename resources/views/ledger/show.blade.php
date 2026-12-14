<x-app-layout title="Vehicle Khata" headerTitle="Khata Statement: {{ $vehicle->code }} — {{ $vehicle->number }}">
    <div class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-wrap items-center justify-between gap-4 print:hidden">
            <form method="GET" action="{{ route('ledger.show', $vehicle) }}" class="flex flex-wrap items-center gap-2.5">
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="rounded-xl border-slate-300 text-sm" />
                <input type="date" name="date_to" value="{{ $dateTo }}" class="rounded-xl border-slate-300 text-sm" />
                <button type="submit" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-semibold">Filter</button>
                <a href="{{ route('ledger.show', $vehicle) }}" class="px-3 py-2 rounded-xl border border-slate-300 text-sm">Reset</a>
            </form>

            <div class="flex flex-wrap gap-2">
                <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold">🖨 Print</button>
                <a href="{{ route('ledger.pdf', [$vehicle, 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-bold">⬇ PDF</a>
                @php($wa = urlencode("नमस्ते, गाड़ी {$vehicle->number} ({$vehicle->code}) का बकाया हिसाब " . \App\Support\MoneyHelper::formatInr($statement['summary']['closing_balance']) . " है। कृपया शीघ्र भुगतान करें। - M/s P.K. CONSTRUCTION"))
                <a href="https://wa.me/{{ $vehicle->mobile ? '91'.$vehicle->mobile : '' }}?text={{ $wa }}" target="_blank" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-bold">WhatsApp Reminder</a>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row justify-between border-b border-slate-200 pb-4">
                <div>
                    <h2 class="text-lg font-extrabold text-navy-800">{{ $vehicle->code }} — {{ $vehicle->number }} ({{ $vehicle->tyre }} Tyre)</h2>
                    <p class="text-xs text-slate-600">Owner: {{ $vehicle->owner_name ?: '-' }} &bull; Mobile: {{ $vehicle->mobile ?: '-' }}</p>
                </div>
                <div class="text-left sm:text-right">
                    <div class="text-xs text-slate-500">Closing Balance</div>
                    <div class="text-2xl font-extrabold {{ $statement['summary']['closing_balance'] > 0 ? 'text-red-600' : 'text-emerald-700' }}">
                        {{ \App\Support\MoneyHelper::formatInr($statement['summary']['closing_balance']) }}
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-3 py-2.5 text-left">Date</th>
                            <th class="px-3 py-2.5 text-left">Type / Ref</th>
                            <th class="px-3 py-2.5 text-left">Particulars</th>
                            <th class="px-3 py-2.5 text-right">Debit (DO)</th>
                            <th class="px-3 py-2.5 text-right">Credit (Paid)</th>
                            <th class="px-3 py-2.5 text-right">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr class="bg-amber-50/70 font-semibold">
                            <td class="px-3 py-2">-</td>
                            <td class="px-3 py-2">OPENING</td>
                            <td class="px-3 py-2">Opening Balance</td>
                            <td class="px-3 py-2 text-right">-</td>
                            <td class="px-3 py-2 text-right">-</td>
                            <td class="px-3 py-2 text-right">{{ \App\Support\MoneyHelper::formatInr($statement['opening_balance']) }}</td>
                        </tr>
                        @foreach ($statement['rows'] as $row)
                            <tr>
                                <td class="px-3 py-2 whitespace-nowrap">{{ date('d-m-Y', strtotime($row['date'])) }}</td>
                                <td class="px-3 py-2 font-semibold">{{ $row['ref_no'] }}</td>
                                <td class="px-3 py-2">{{ $row['particulars'] }}</td>
                                <td class="px-3 py-2 text-right">{{ $row['debit'] > 0 ? \App\Support\MoneyHelper::formatInr($row['debit']) : '-' }}</td>
                                <td class="px-3 py-2 text-right text-emerald-700">{{ $row['credit'] > 0 ? \App\Support\MoneyHelper::formatInr($row['credit']) : '-' }}</td>
                                <td class="px-3 py-2 text-right font-bold">{{ \App\Support\MoneyHelper::formatInr($row['balance']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
