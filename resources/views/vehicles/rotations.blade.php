<x-app-layout title="Vehicle Rotation & Trip Follow-up" headerTitle="Vehicle Rotation & Trip Follow-up (गाड़ी रोटेशन / ट्रिप निगरानी)">
    <div class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <form method="GET" action="{{ route('vehicles.rotations') }}" class="flex flex-wrap items-center gap-2.5">
                <input type="text" name="search" value="{{ $search }}" placeholder="Search PK code / number / owner..." class="rounded-xl border-slate-300 text-sm w-64" />
                <button type="submit" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-semibold">{{ __('app.filter') }}</button>
                <a href="{{ route('vehicles.rotations') }}" class="px-3 py-2 rounded-xl border border-slate-300 text-sm">{{ __('app.reset') }}</a>
            </form>

            <div class="text-xs font-semibold px-3 py-2 rounded-xl bg-blue-50 border border-blue-200 text-navy-800">
                Active Rotation Window Limit: <strong>{{ $rotationHours }} Hours</strong>
                (≤ {{ $rotationHours }}h = Less Rate &bull; &gt; {{ $rotationHours }}h = Full First Rate)
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-navy-800 text-white text-xs">
                        <tr>
                            <th class="px-4 py-3 text-left">Vehicle</th>
                            <th class="px-4 py-3 text-center">Trips / Rotations</th>
                            <th class="px-4 py-3 text-left">Last DO & Material</th>
                            <th class="px-4 py-3 text-right">Time Since Last</th>
                            <th class="px-4 py-3 text-right">Avg Turnaround</th>
                            <th class="px-4 py-3 text-left">{{ $rotationHours }}h Window Status</th>
                            <th class="px-4 py-3 text-right">Quick Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($vehicles as $row)
                            @php($v = $row['vehicle'])
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <a href="{{ route('vehicles.show', $v) }}" class="font-bold text-blue-700 hover:underline">{{ $v->code }} — {{ $v->number }}</a>
                                    <div class="text-xs text-slate-500">{{ $v->tyre }}T &bull; {{ $v->owner_name ?: '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="font-extrabold text-navy-800">{{ $row['total_trips'] }}</span> Trips
                                    <div class="text-[11px] text-slate-500">{{ $row['total_rotations'] }} Rotations</div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    @if ($row['last_do'])
                                        <div class="font-semibold">{{ $row['last_do']->do_no }} (Trip #{{ $row['last_do']->trip_no }})</div>
                                        <div class="text-slate-500">{{ $row['last_do']->do_at?->format('d-m-Y H:i') }} &bull; {{ $row['last_do']->material ?: '-' }}</div>
                                    @else
                                        <span class="text-slate-400">No DO yet</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-semibold">
                                    {{ $row['hours_since_last'] !== null ? $row['hours_since_last'].' hrs' : '-' }}
                                </td>
                                <td class="px-4 py-3 text-right text-slate-700">
                                    {{ $row['avg_turnaround'] !== null ? $row['avg_turnaround'].' hrs' : '-' }}
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    @if ($v->isPrepaidMode())
                                        <span class="px-2.5 py-1 rounded-full font-bold {{ $v->prepaidTripsRemaining() > 0 ? 'bg-blue-100 text-blue-800' : 'bg-red-100 text-red-800' }}">
                                            Prepaid: {{ $v->prepaid_trips_used }}/{{ $v->prepaid_trips_total }} ({{ $v->prepaidTripsRemaining() }} left)
                                        </span>
                                    @elseif (! $row['last_do'])
                                        <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 font-semibold">Ready (1st Full Rate)</span>
                                    @elseif ($row['in_window'])
                                        <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-bold">
                                            Active: {{ $row['hours_left'] }}h left (Less Rate)
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 font-bold">
                                            Expired (&gt;{{ $rotationHours }}h → Full Rate)
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <a href="{{ route('vehicles.show', $v) }}" class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-xs font-semibold">History</a>
                                    @can('dos.add')
                                        <a href="{{ route('dos.create', ['vehicle_id' => $v->id]) }}" class="px-2.5 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-bold">+ New DO</a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No vehicles found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
