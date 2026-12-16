<x-app-layout :title="__('app.reports')" :headerTitle="__('app.reports')">
    <div class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm print:hidden">
            <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <div class="lg:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Report Type (रिपोर्ट चुनें)</label>
                    <select name="type" class="w-full rounded-xl border-slate-300 text-sm font-semibold">
                        @foreach ($types as $key => $label)
                            <option value="{{ $key }}" {{ $type === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">From Date &amp; Time</label>
                    <div class="flex gap-1">
                        <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="w-3/5 rounded-xl border-slate-300 text-xs" />
                        <input type="time" name="time_from" value="{{ $filters['time_from'] ?? '' }}" class="w-2/5 rounded-xl border-slate-300 text-xs" />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">To Date &amp; Time</label>
                    <div class="flex gap-1">
                        <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="w-3/5 rounded-xl border-slate-300 text-xs" />
                        <input type="time" name="time_to" value="{{ $filters['time_to'] ?? '' }}" class="w-2/5 rounded-xl border-slate-300 text-xs" />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Owner (गाड़ी मालिक)</label>
                    <select name="owner_id" class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="">All Owners</option>
                        @foreach ($owners as $o)
                            <option value="{{ $o->id }}" {{ (string) ($filters['owner_id'] ?? '') === (string) $o->id ? 'selected' : '' }}>
                                {{ $o->name }}{{ $o->mobile ? " ({$o->mobile})" : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Vehicle</label>
                    <select name="vehicle_id" class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="">All Vehicles</option>
                        @foreach ($vehicles as $v)
                            <option value="{{ $v->id }}" {{ (string) ($filters['vehicle_id'] ?? '') === (string) $v->id ? 'selected' : '' }}>
                                {{ $v->code }} — {{ $v->number }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2 lg:col-span-6 flex flex-wrap items-center justify-between gap-2 pt-1">
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('reports.export-excel', array_merge(request()->query(), ['type' => $type, 'format' => 'xlsx'])) }}"
                           class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">⬇ Export Excel (.xlsx)</a>
                        <a href="{{ route('reports.export-excel', array_merge(request()->query(), ['type' => $type, 'format' => 'csv'])) }}"
                           class="px-4 py-2 rounded-xl bg-slate-700 text-white text-xs font-bold">⬇ Export CSV</a>
                        <a href="{{ route('reports.export-pdf', array_merge(request()->query(), ['type' => $type])) }}"
                           class="px-4 py-2 rounded-xl bg-red-600 text-white text-xs font-bold">⬇ Export PDF</a>
                        @if (! empty($filters['owner_id']))
                            @can('ledger.view')
                                <a href="{{ route('ledger.owner.pdf', [(int) $filters['owner_id'], 'date_from' => $filters['date_from'], 'date_to' => $filters['date_to']]) }}"
                                   class="px-4 py-2 rounded-xl bg-navy-800 text-white text-xs font-bold">📒 Owner Consolidated Khata PDF</a>
                            @endcan
                        @endif
                        <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold">🖨 Print</button>
                    </div>
                    <button type="submit" class="px-6 py-2 rounded-xl bg-navy-800 text-white text-sm font-bold shadow">Generate Report</button>
                </div>
            </form>
        </div>

        {{-- Opening Balance & Period Cash Usage Summary --}}
        @if (! empty($report['opening_summary']))
            @php($os = $report['opening_summary'])
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-sm">
                    <div class="text-[11px] font-semibold uppercase text-slate-500">Opening Cash (शुरुआती रोकड़)</div>
                    <div class="mt-1 text-lg font-extrabold text-navy-800">{{ \App\Support\MoneyHelper::formatInr($os['opening_cash']) }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-sm">
                    <div class="text-[11px] font-semibold uppercase text-slate-500">(+) Cash Received</div>
                    <div class="mt-1 text-lg font-extrabold text-emerald-700">{{ \App\Support\MoneyHelper::formatInr($os['period_cash_in']) }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-sm">
                    <div class="text-[11px] font-semibold uppercase text-slate-500">(+) Online / UPI</div>
                    <div class="mt-1 text-lg font-extrabold text-blue-700">{{ \App\Support\MoneyHelper::formatInr($os['period_online_in']) }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-sm">
                    <div class="text-[11px] font-semibold uppercase text-slate-500">(-) Cash Used (खर्च)</div>
                    <div class="mt-1 text-lg font-extrabold text-amber-700">{{ \App\Support\MoneyHelper::formatInr($os['period_cash_expenses']) }}</div>
                    <div class="text-[10px] text-slate-500">Total Exp: {{ \App\Support\MoneyHelper::formatInr($os['period_total_expenses']) }}</div>
                </div>
                <div class="bg-navy-800 rounded-2xl p-3.5 text-white shadow-sm">
                    <div class="text-[11px] font-semibold uppercase text-blue-200">(=) Closing Cash</div>
                    <div class="mt-1 text-lg font-extrabold">{{ \App\Support\MoneyHelper::formatInr($os['closing_cash']) }}</div>
                </div>
                @if (! empty($os['entity_label']))
                    <div class="bg-amber-50 rounded-2xl border border-amber-200 p-3.5 shadow-sm">
                        <div class="text-[11px] font-semibold uppercase text-amber-800 truncate">{{ $os['entity_label'] }}</div>
                        <div class="mt-1 text-xs text-slate-700">Open Due: <strong>{{ \App\Support\MoneyHelper::formatInr($os['entity_opening_due']) }}</strong></div>
                        <div class="text-xs text-red-700">Close Due: <strong>{{ \App\Support\MoneyHelper::formatInr($os['entity_closing_due']) }}</strong></div>
                    </div>
                @endif
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-bold text-navy-800">{{ $report['title'] }}</h3>
                <span class="text-xs text-slate-500">
                    {{ date('d-m-Y', strtotime($filters['date_from'])) }} {{ $filters['time_from'] ?? '00:00' }}
                    to
                    {{ date('d-m-Y', strtotime($filters['date_to'])) }} {{ $filters['time_to'] ?? '23:59' }}
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-navy-800 text-white text-xs">
                        <tr>
                            @foreach ($report['headings'] as $head)
                                <th class="px-3 py-3 text-left">{{ $head }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($report['rows'] as $row)
                            <tr class="hover:bg-slate-50">
                                @foreach ($row as $cell)
                                    <td class="px-3 py-2.5">{{ $cell }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($report['headings']) }}" class="px-4 py-8 text-center text-slate-500">No records match the filters.</td></tr>
                        @endforelse
                    </tbody>
                    @if (! empty($report['totals']))
                        <tfoot class="bg-slate-100 font-extrabold text-navy-800">
                            <tr>
                                @foreach ($report['totals'] as $cell)
                                    <td class="px-3 py-3">{{ $cell }}</td>
                                @endforeach
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            @if ($report['paginator'])
                <div class="px-4 py-3 border-t border-slate-200 print:hidden">
                    {{ $report['paginator']->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
