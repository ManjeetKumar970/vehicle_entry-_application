<x-app-layout :title="__('app.vehicles')" :headerTitle="__('app.vehicles')">
    <div class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <form method="GET" action="{{ route('vehicles.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
                <input type="text" name="search" value="{{ $search }}" placeholder="Code / Number / Owner / Driver / Mobile..."
                       class="rounded-xl border-slate-300 text-sm py-2 px-3 w-full sm:w-72" />
                <select name="status" class="rounded-xl border-slate-300 text-sm py-2 px-3">
                    <option value="">All Status</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="blocked" {{ $status === 'blocked' ? 'selected' : '' }}>Blocked</option>
                </select>
                <button type="submit" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-semibold">{{ __('app.filter') }}</button>
                <a href="{{ route('vehicles.index') }}" class="px-3 py-2 rounded-xl border border-slate-300 text-sm">{{ __('app.reset') }}</a>
            </form>

            @can('vehicles.add')
                <a href="{{ route('vehicles.create') }}" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow">
                    + Add Vehicle / नई गाड़ी
                </a>
            @endcan
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-navy-800 text-white">
                        <tr>
                            <th class="px-4 py-3 text-left">Code</th>
                            <th class="px-4 py-3 text-left">Vehicle No / Tyre</th>
                            <th class="px-4 py-3 text-left">Owner / Driver</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-right">Outstanding</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($vehicles as $vehicle)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-bold text-blue-700">
                                    <a href="{{ route('vehicles.show', $vehicle) }}" class="hover:underline">{{ $vehicle->code }}</a>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $vehicle->number }}</div>
                                    <div class="text-xs text-slate-500">{{ $vehicle->tyre }} Tyre {{ $vehicle->type ? "({$vehicle->type})" : '' }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700">
                                    <div>Owner:
                                        @if ($vehicle->owner)
                                            <a href="{{ route('owners.show', $vehicle->owner) }}" class="text-blue-700 font-semibold hover:underline">{{ $vehicle->owner->name }}</a>
                                        @else
                                            {{ $vehicle->owner_name ?: '-' }}
                                        @endif
                                    </div>
                                    <div class="text-slate-500">Driver: {{ $vehicle->driver_name ?: '-' }} {{ $vehicle->mobile ? "({$vehicle->mobile})" : '' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $vehicle->status->value === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                        {{ strtoupper($vehicle->status->value) }}
                                    </span>
                                    @if ($vehicle->isPrepaidMode())
                                        <div class="mt-1 inline-block px-2 py-0.5 rounded bg-blue-100 text-blue-800 text-[11px] font-bold">
                                            Prepaid: {{ $vehicle->prepaid_trips_used }}/{{ $vehicle->prepaid_trips_total }} ({{ $vehicle->prepaidTripsRemaining() }} left)
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-slate-900">
                                    {{ \App\Support\MoneyHelper::formatInr($vehicle->currentOutstanding()) }}
                                </td>
                                <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                    <a href="{{ route('vehicles.show', $vehicle) }}" class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-xs font-semibold">Profile</a>
                                    @can('dos.add')
                                        <a href="{{ route('dos.create', ['vehicle_id' => $vehicle->id]) }}" class="px-2.5 py-1.5 rounded-lg bg-blue-100 text-blue-800 text-xs font-semibold">+ DO</a>
                                    @endcan
                                    @can('vehicles.edit')
                                        <a href="{{ route('vehicles.edit', $vehicle) }}" class="px-2.5 py-1.5 rounded-lg bg-amber-100 text-amber-900 text-xs font-semibold">Edit</a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No vehicles registered yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-slate-200">{{ $vehicles->links() }}</div>
        </div>
    </div>
</x-app-layout>
