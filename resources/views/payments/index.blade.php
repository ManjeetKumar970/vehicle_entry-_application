<x-app-layout :title="__('app.payments')" :headerTitle="__('app.payments')">
    <div class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <form method="GET" action="{{ route('payments.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
                <input type="text" name="search" value="{{ $search }}" placeholder="Receipt No / Reference..." class="rounded-xl border-slate-300 text-sm w-48" />
                <select name="owner_id" class="rounded-xl border-slate-300 text-sm">
                    <option value="">All Owners</option>
                    @foreach ($owners as $o)
                        <option value="{{ $o->id }}" {{ (string) $ownerId === (string) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                    @endforeach
                </select>
                <select name="vehicle_id" class="rounded-xl border-slate-300 text-sm">
                    <option value="">All Vehicles</option>
                    @foreach ($vehicles as $v)
                        <option value="{{ $v->id }}" {{ (string) $vehicleId === (string) $v->id ? 'selected' : '' }}>{{ $v->code }} — {{ $v->number }}</option>
                    @endforeach
                </select>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="rounded-xl border-slate-300 text-sm" />
                <input type="date" name="date_to" value="{{ $dateTo }}" class="rounded-xl border-slate-300 text-sm" />
                <button type="submit" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-semibold">{{ __('app.filter') }}</button>
                <a href="{{ route('payments.index') }}" class="px-3 py-2 rounded-xl border border-slate-300 text-sm">{{ __('app.reset') }}</a>
            </form>

            @can('payments.add')
                <a href="{{ route('payments.create') }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow">
                    + Record Payment / पेमेंट जमा
                </a>
            @endcan
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-navy-800 text-white">
                        <tr>
                            <th class="px-4 py-3 text-left">Receipt No / Date</th>
                            <th class="px-4 py-3 text-left">Owner / Vehicle</th>
                            <th class="px-4 py-3 text-left">Mode / Ref</th>
                            <th class="px-4 py-3 text-left">FIFO Allocated DOs</th>
                            <th class="px-4 py-3 text-right">Paid Amount</th>
                            <th class="px-4 py-3 text-right">Discount</th>
                            <th class="px-4 py-3 text-right">Advance</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($payments as $p)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <a href="{{ route('payments.receipt', $p) }}" class="font-bold text-blue-700 hover:underline">{{ $p->receipt_no }}</a>
                                    <div class="text-xs text-slate-500">{{ $p->pay_date->format('d-m-Y') }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($p->vehicle)
                                        <div class="font-semibold">{{ $p->vehicle->code }} — {{ $p->vehicle->number }}</div>
                                        @if ($p->owner || $p->vehicle->owner)
                                            <div class="text-xs text-slate-500">{{ $p->owner?->name ?? $p->vehicle->owner?->name }}</div>
                                        @endif
                                    @else
                                        <div class="font-bold text-indigo-700">{{ $p->owner?->name ?? '-' }}</div>
                                        <div class="text-xs text-indigo-600 font-semibold">Owner-Level (All Vehicles)</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs">{{ $p->mode->value }} {{ $p->reference ? "({$p->reference})" : '' }}</td>
                                <td class="px-4 py-3 text-xs text-slate-600">
                                    @foreach ($p->allocations as $alloc)
                                        <div>
                                            {{ $alloc->deliveryOrder?->do_no }}
                                            @if ($p->isOwnerLevel() && $alloc->deliveryOrder?->vehicle_number)
                                                <span class="text-slate-400">({{ $alloc->deliveryOrder->vehicle_number }})</span>
                                            @endif
                                            : <strong>{{ \App\Support\MoneyHelper::formatInr($alloc->amount) }}</strong>
                                        </div>
                                    @endforeach
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-emerald-700">{{ \App\Support\MoneyHelper::formatInr($p->amount) }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-orange-700">
                                    {{ (float) $p->discount_amount > 0 ? \App\Support\MoneyHelper::formatInr($p->discount_amount) : '-' }}
                                </td>
                                <td class="px-4 py-3 text-right text-amber-700">{{ \App\Support\MoneyHelper::formatInr($p->unallocated_amount) }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <a href="{{ route('payments.receipt', $p) }}" class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-xs font-semibold">Receipt</a>
                                    <a href="{{ route('payments.pdf', $p) }}" class="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-700 text-xs font-semibold">PDF</a>
                                    @can('update', $p)
                                        <a href="{{ route('payments.edit', $p) }}" class="px-2.5 py-1.5 rounded-lg bg-amber-100 text-amber-900 text-xs font-semibold">Edit</a>
                                    @endcan
                                    @can('delete', $p)
                                        <form method="POST" action="{{ route('payments.destroy', $p) }}" class="inline" onsubmit="return confirm('Delete payment and reverse allocations?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-red-100 text-red-800 text-xs font-semibold">Delete</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">No credit payments recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-slate-200">{{ $payments->links() }}</div>
        </div>
    </div>
</x-app-layout>
