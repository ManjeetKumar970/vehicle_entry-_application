<x-app-layout :title="__('app.dos')" :headerTitle="__('app.dos')">
    <div class="space-y-5" x-data="{ cancelDoNo: null, cancelAction: '' }">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm flex flex-col xl:flex-row xl:items-center justify-between gap-4">
            <form method="GET" action="{{ route('dos.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
                <input type="text" name="search" value="{{ $search }}" placeholder="DO No / Vehicle / Owner / Party..." class="rounded-xl border-slate-300 text-sm w-full sm:w-52" />
                <div class="flex items-center gap-1">
                    <input type="date" name="date_from" value="{{ $dateFrom }}" title="From Date" class="rounded-xl border-slate-300 text-sm" />
                    <input type="time" name="time_from" value="{{ $timeFrom }}" title="From Time" class="rounded-xl border-slate-300 text-sm" />
                </div>
                <div class="flex items-center gap-1">
                    <input type="date" name="date_to" value="{{ $dateTo }}" title="To Date" class="rounded-xl border-slate-300 text-sm" />
                    <input type="time" name="time_to" value="{{ $timeTo }}" title="To Time" class="rounded-xl border-slate-300 text-sm" />
                </div>
                <select name="mode" class="rounded-xl border-slate-300 text-sm">
                    <option value="">All Modes</option>
                    <option value="cash" {{ $mode === 'cash' ? 'selected' : '' }}>Cash</option>
                    <option value="online" {{ $mode === 'online' ? 'selected' : '' }}>Online / UPI</option>
                    <option value="split" {{ $mode === 'split' ? 'selected' : '' }}>Split (Mixed)</option>
                    <option value="credit" {{ $mode === 'credit' ? 'selected' : '' }}>Credit</option>
                </select>
                <select name="status" class="rounded-xl border-slate-300 text-sm">
                    <option value="">All Status</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
                <button type="submit" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-semibold">{{ __('app.filter') }}</button>
                <a href="{{ route('dos.index') }}" class="px-3 py-2 rounded-xl border border-slate-300 text-sm">{{ __('app.reset') }}</a>
            </form>

            @can('dos.add')
                <a href="{{ route('dos.create') }}" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow">
                    + New DO / नया DO
                </a>
            @endcan
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-navy-800 text-white">
                        <tr>
                            <th class="px-4 py-3 text-left">DO No / Date</th>
                            <th class="px-4 py-3 text-left">Vehicle</th>
                            <th class="px-4 py-3 text-left">Trip / Rotation</th>
                            <th class="px-4 py-3 text-left">Mode</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            <th class="px-4 py-3 text-right">Received</th>
                            <th class="px-4 py-3 text-right">Due</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($deliveryOrders as $do)
                            <tr class="{{ $do->status->value === 'cancelled' ? 'bg-red-50/60 text-slate-500' : 'hover:bg-slate-50' }}">
                                <td class="px-4 py-3">
                                    <a href="{{ route('dos.receipt', $do) }}" class="font-bold text-blue-700 hover:underline">{{ $do->do_no }}</a>
                                    <div class="text-xs text-slate-500">{{ $do->do_date->format('d-m-Y') }} {{ substr((string)$do->do_time, 0, 5) }}</div>
                                    @if ($do->status->value === 'cancelled')
                                        <span class="inline-block px-2 py-0.5 rounded bg-red-100 text-red-800 text-[10px] font-bold">CANCELLED</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-900">{{ $do->vehicle_code }} — {{ $do->vehicle_number }}</div>
                                    <div class="text-xs text-slate-500">{{ $do->tyre }}T &bull; {{ $do->owner_name ?: '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs font-semibold">
                                    <div>{{ $do->tripLabel() }} (Total #{{ $do->trip_no }} &bull; R{{ $do->rotation_no }})</div>
                                    @if ($do->hours_since_last_do !== null)
                                        <div class="text-[11px] text-slate-500 normal-case">+{{ $do->hours_since_last_do }}h from prev DO</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 uppercase text-xs font-bold">
                                    <div>{{ $do->payment_mode->value }}</div>
                                    @if ((float) $do->online_amount > 0 && (float) $do->cash_amount > 0)
                                        <div class="text-[10px] font-normal text-slate-500 normal-case">
                                            C: ₹{{ number_format((float) $do->cash_amount, 0) }} + O: ₹{{ number_format((float) $do->online_amount, 0) }}
                                        </div>
                                    @elseif ((float) $do->online_amount > 0 && $do->online_reference)
                                        <div class="text-[10px] font-normal text-slate-500 normal-case">Ref: {{ $do->online_reference }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-semibold">{{ \App\Support\MoneyHelper::formatInr($do->amount) }}</td>
                                <td class="px-4 py-3 text-right text-emerald-700">{{ \App\Support\MoneyHelper::formatInr($do->received_amount) }}</td>
                                <td class="px-4 py-3 text-right font-bold {{ $do->outstanding() > 0 ? 'text-red-600' : 'text-slate-700' }}">
                                    {{ \App\Support\MoneyHelper::formatInr($do->outstanding()) }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <a href="{{ route('dos.receipt', $do) }}" class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-xs font-semibold">Receipt</a>
                                    <a href="{{ route('dos.pdf', $do) }}" class="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-700 text-xs font-semibold">PDF</a>
                                    @if ($do->status->value === 'active')
                                        @can('update', $do)
                                            <a href="{{ route('dos.edit', $do) }}" class="px-2.5 py-1.5 rounded-lg bg-amber-100 text-amber-900 text-xs font-semibold">Edit</a>
                                        @endcan
                                        @can('cancel', $do)
                                            <button type="button"
                                                    @click="cancelDoNo = '{{ $do->do_no }}'; cancelAction = '{{ route('dos.cancel', $do) }}'"
                                                    class="px-2.5 py-1.5 rounded-lg bg-red-100 text-red-800 text-xs font-semibold">Cancel</button>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">No Delivery Orders found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-slate-200">{{ $deliveryOrders->links() }}</div>
        </div>

        {{-- Cancel Modal --}}
        <div x-show="cancelDoNo" x-transition class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4" style="display: none;">
            <div @click.away="cancelDoNo = null" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6">
                <h3 class="text-lg font-bold text-red-700 mb-1">Cancel DO: <span x-text="cancelDoNo"></span></h3>
                <p class="text-xs text-slate-600 mb-4">Cancelled DOs are audit-logged and excluded from daily load counts. Allocations will be reversed safely.</p>
                <form method="POST" :action="cancelAction" class="space-y-4">
                    @csrf @method('PATCH')
                    <div>
                        <label class="block text-sm font-semibold mb-1">Cancellation Reason *</label>
                        <input type="text" name="cancel_reason" required minlength="3" class="w-full rounded-xl border-slate-300 text-sm" placeholder="e.g. Wrong vehicle entered" />
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="cancelDoNo = null" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-semibold">Close</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 text-white text-sm font-bold">Confirm Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
