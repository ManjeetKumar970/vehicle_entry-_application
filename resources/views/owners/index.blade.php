<x-app-layout title="Fleet Owners" headerTitle="Fleet Owners / गाड़ी मालिक">
    <div class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <form method="GET" action="{{ route('owners.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
                <input type="text" name="search" value="{{ $search }}" placeholder="Owner Name / Mobile / Address..."
                       class="rounded-xl border-slate-300 text-sm py-2 px-3 w-full sm:w-72" />
                <select name="status" class="rounded-xl border-slate-300 text-sm py-2 px-3">
                    <option value="">All Status</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
                <button type="submit" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-semibold">{{ __('app.filter') }}</button>
                <a href="{{ route('owners.index') }}" class="px-3 py-2 rounded-xl border border-slate-300 text-sm">{{ __('app.reset') }}</a>
            </form>

            @if(auth()->user()->can('vehicles.add') || auth()->user()->can('dos.add'))
                <a href="{{ route('owners.create') }}" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow">
                    + Add Owner / नया मालिक
                </a>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-navy-800 text-white">
                        <tr>
                            <th class="px-4 py-3 text-left">Owner Name</th>
                            <th class="px-4 py-3 text-left">Mobile / Address</th>
                            <th class="px-4 py-3 text-center">Vehicles</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-right">Total Outstanding</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($owners as $owner)
                            @php($due = $owner->currentOutstanding())
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-bold text-navy-800">
                                    <a href="{{ route('owners.show', $owner) }}" class="hover:underline text-blue-700">{{ $owner->name }}</a>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">
                                    <div>{{ $owner->mobile ?: '-' }}</div>
                                    <div class="text-slate-500">{{ $owner->address ?: '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2.5 py-1 rounded-full bg-blue-100 text-blue-800 text-xs font-bold">
                                        {{ $owner->vehicles_count }} {{ \Illuminate\Support\Str::plural('Vehicle', $owner->vehicles_count) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $owner->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                        {{ $owner->is_active ? 'ACTIVE' : 'INACTIVE' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-extrabold {{ $due > 0 ? 'text-red-600' : 'text-emerald-700' }}">
                                    {{ \App\Support\MoneyHelper::formatInr($due) }}
                                </td>
                                <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                    <a href="{{ route('owners.show', $owner) }}" class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-xs font-semibold">Vehicles & Khata</a>
                                    @can('reports.view')
                                        <a href="{{ route('reports.index', ['type' => 'owner_summary', 'owner_id' => $owner->id]) }}" class="px-2.5 py-1.5 rounded-lg bg-emerald-100 text-emerald-800 text-xs font-semibold">Report</a>
                                    @endcan
                                    @can('vehicles.edit')
                                        <a href="{{ route('owners.edit', $owner) }}" class="px-2.5 py-1.5 rounded-lg bg-amber-100 text-amber-900 text-xs font-semibold">Edit</a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No fleet owners registered yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-slate-200">{{ $owners->links() }}</div>
        </div>
    </div>
</x-app-layout>
