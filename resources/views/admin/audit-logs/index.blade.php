<x-app-layout :title="__('app.audit_logs')" :headerTitle="__('app.audit_logs')">
    <div class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm">
            <form method="GET" action="{{ route('audit-logs.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <input type="text" name="search" value="{{ $search }}" placeholder="Search description..."
                       class="rounded-xl border-slate-300 text-sm" />

                <select name="log_name" class="rounded-xl border-slate-300 text-sm">
                    <option value="">All Modules</option>
                    @foreach ($logNames as $name)
                        <option value="{{ $name }}" {{ $logName === $name ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>

                <select name="event" class="rounded-xl border-slate-300 text-sm">
                    <option value="">All Events</option>
                    @foreach ($events as $ev)
                        <option value="{{ $ev }}" {{ $event === $ev ? 'selected' : '' }}>{{ $ev }}</option>
                    @endforeach
                </select>

                <select name="causer_id" class="rounded-xl border-slate-300 text-sm">
                    <option value="">All Users</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" {{ (string) $causerId === (string) $u->id ? 'selected' : '' }}>
                            {{ $u->name }} ({{ $u->username }})
                        </option>
                    @endforeach
                </select>

                <div class="flex gap-1">
                    <input type="date" name="date_from" value="{{ $dateFrom }}" title="From Date" class="rounded-xl border-slate-300 text-sm flex-1" />
                    <input type="time" name="time_from" value="{{ $timeFrom }}" title="From Time" class="rounded-xl border-slate-300 text-sm" />
                </div>
                <div class="flex gap-2">
                    <input type="date" name="date_to" value="{{ $dateTo }}" title="To Date" class="rounded-xl border-slate-300 text-sm flex-1" />
                    <input type="time" name="time_to" value="{{ $timeTo }}" title="To Time" class="rounded-xl border-slate-300 text-sm" />
                    <button type="submit" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-semibold">
                        {{ __('app.filter') }}
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-navy-800 text-white">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Time (IST)</th>
                            <th class="px-4 py-3 text-left font-semibold">User</th>
                            <th class="px-4 py-3 text-left font-semibold">Module / Event</th>
                            <th class="px-4 py-3 text-left font-semibold">Description</th>
                            <th class="px-4 py-3 text-left font-semibold">IP & Changes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($activities as $activity)
                            <tr class="hover:bg-slate-50 align-top">
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600">
                                    {{ $activity->created_at?->format('d-m-Y H:i:s') }}
                                </td>
                                <td class="px-4 py-3 text-xs font-semibold text-slate-800">
                                    {{ $activity->causer?->username ?? 'System' }}
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 font-semibold">{{ $activity->log_name }}</span>
                                    <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 font-semibold">{{ $activity->event }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-800">
                                    {{ $activity->description }}
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">
                                    <div>IP: {{ data_get($activity->properties, 'ip', '-') }}</div>
                                    @if (!empty($activity->attribute_changes) || collect($activity->properties)->except(['ip', 'user_agent'])->isNotEmpty())
                                        <details class="mt-1">
                                            <summary class="cursor-pointer text-blue-600 font-semibold">View JSON Diff</summary>
                                            <pre class="mt-1 p-2 rounded bg-slate-900 text-slate-100 text-[11px] overflow-x-auto max-w-md">{{ json_encode([
                                                'changes' => $activity->attribute_changes,
                                                'properties' => collect($activity->properties)->except(['user_agent'])->all(),
                                            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-500">No audit entries found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-slate-200">
                {{ $activities->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
