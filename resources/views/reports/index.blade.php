<x-app-layout :title="__('app.reports')" :headerTitle="__('app.reports')">
    <div class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm print:hidden">
            <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3 items-end">
                <div class="lg:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Report Type (रिपोर्ट चुनें)</label>
                    <select name="type" class="w-full rounded-xl border-slate-300 text-sm font-semibold">
                        @foreach ($types as $key => $label)
                            <option value="{{ $key }}" {{ $type === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">From Date</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="w-full rounded-xl border-slate-300 text-sm" />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">To Date</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="w-full rounded-xl border-slate-300 text-sm" />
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

                <div class="flex gap-2">
                    <button type="submit" class="w-full px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-bold">Generate</button>
                </div>
            </form>

            <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap gap-2">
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
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-bold text-navy-800">{{ $report['title'] }}</h3>
                <span class="text-xs text-slate-500">{{ date('d-m-Y', strtotime($filters['date_from'])) }} to {{ date('d-m-Y', strtotime($filters['date_to'])) }}</span>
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
