<x-app-layout title="Owner Khata" headerTitle="Owner Khata Statement: {{ $owner->name }}">
    <div class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-wrap items-center justify-between gap-4 print:hidden">
            <form method="GET" action="{{ route('ledger.owner.show', $owner) }}" class="flex flex-wrap items-center gap-2.5">
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="rounded-xl border-slate-300 text-sm" />
                <input type="date" name="date_to" value="{{ $dateTo }}" class="rounded-xl border-slate-300 text-sm" />
                <button type="submit" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-semibold">Filter</button>
                <a href="{{ route('ledger.owner.show', $owner) }}" class="px-3 py-2 rounded-xl border border-slate-300 text-sm">Reset</a>
            </form>

            <div class="flex flex-wrap gap-2">
                <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold">🖨 Print</button>
                <a href="{{ route('ledger.owner.pdf', [$owner, 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-bold">⬇ PDF</a>
                @can('reports.view')
                    <a href="{{ route('reports.export-excel', ['type' => 'owner_summary', 'owner_id' => $owner->id, 'date_from' => $dateFrom ?: now()->startOfMonth()->toDateString(), 'date_to' => $dateTo ?: now()->toDateString(), 'format' => 'xlsx']) }}"
                       class="px-4 py-2 rounded-xl bg-emerald-700 text-white text-sm font-bold">⬇ Excel Summary</a>
                @endcan
                @php($wa = urlencode("नमस्ते {$owner->name} जी, आपकी {$statement['summary']['vehicle_count']} गाड़ियों का कुल बकाया हिसाब " . \App\Support\MoneyHelper::formatInr($statement['summary']['closing_balance']) . " है। कृपया शीघ्र भुगतान करें। - M/s P.K. CONSTRUCTION"))
                <a href="https://wa.me/{{ $owner->mobile ? '91'.$owner->mobile : '' }}?text={{ $wa }}" target="_blank" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-bold">WhatsApp Reminder</a>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
            <div class="flex flex-col sm:flex-row justify-between border-b border-slate-200 pb-4">
                <div>
                    <h2 class="text-lg font-extrabold text-navy-800">{{ $owner->name }} ({{ $statement['summary']['vehicle_count'] }} Vehicles)</h2>
                    <p class="text-xs text-slate-600">Mobile: {{ $owner->mobile ?: '-' }} &bull; Address: {{ $owner->address ?: '-' }}</p>
                </div>
                <div class="text-left sm:text-right">
                    <div class="text-xs text-slate-500">Consolidated Closing Balance</div>
                    <div class="text-2xl font-extrabold {{ $statement['summary']['closing_balance'] > 0 ? 'text-red-600' : 'text-emerald-700' }}">
                        {{ \App\Support\MoneyHelper::formatInr($statement['summary']['closing_balance']) }}
                    </div>
                </div>
            </div>

            {{-- Vehicle Summary --}}
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Vehicle-wise Breakdown</h3>
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-slate-600">
                            <tr>
                                <th class="px-3 py-2 text-left">Vehicle</th>
                                <th class="px-3 py-2 text-right">DOs</th>
                                <th class="px-3 py-2 text-right">DO Billed</th>
                                <th class="px-3 py-2 text-right">Cash on DO</th>
                                <th class="px-3 py-2 text-right">Credit Paid</th>
                                <th class="px-3 py-2 text-right">Current Due</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($statement['vehicle_breakdown'] as $vb)
                                <tr>
                                    <td class="px-3 py-2 font-semibold">{{ $vb['vehicle']->code }} — {{ $vb['vehicle']->number }} ({{ $vb['vehicle']->tyre }}T)</td>
                                    <td class="px-3 py-2 text-right">{{ $vb['do_count'] }}</td>
                                    <td class="px-3 py-2 text-right">{{ \App\Support\MoneyHelper::formatInr($vb['total_do_amount']) }}</td>
                                    <td class="px-3 py-2 text-right">{{ \App\Support\MoneyHelper::formatInr($vb['cash_on_do']) }}</td>
                                    <td class="px-3 py-2 text-right text-emerald-700">{{ \App\Support\MoneyHelper::formatInr($vb['credit_payments']) }}</td>
                                    <td class="px-3 py-2 text-right font-bold">{{ \App\Support\MoneyHelper::formatInr($vb['current_outstanding']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Combined Chronological Ledger --}}
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Combined Chronological Statement</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                            <tr>
                                <th class="px-3 py-2.5 text-left">Date</th>
                                <th class="px-3 py-2.5 text-left">Ref</th>
                                <th class="px-3 py-2.5 text-left">Vehicle & Particulars</th>
                                <th class="px-3 py-2.5 text-right">Debit (DO)</th>
                                <th class="px-3 py-2.5 text-right">Credit (Paid)</th>
                                <th class="px-3 py-2.5 text-right">Balance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr class="bg-amber-50/70 font-semibold">
                                <td class="px-3 py-2">-</td>
                                <td class="px-3 py-2">OPENING</td>
                                <td class="px-3 py-2">Combined Opening Balance</td>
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
    </div>
</x-app-layout>
