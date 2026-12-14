<x-app-layout title="Vehicle Profile" headerTitle="Vehicle: {{ $vehicle->code }} — {{ $vehicle->number }}">
    <div class="space-y-5" x-data="{ tab: 'dos' }">
        {{-- Header Card --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col lg:flex-row justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2.5">
                    <span class="px-3 py-1 rounded-lg bg-navy-800 text-white font-bold text-sm">{{ $vehicle->code }}</span>
                    <h2 class="text-xl font-extrabold text-slate-900">{{ $vehicle->number }}</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $vehicle->status->value === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                        {{ strtoupper($vehicle->status->value) }}
                    </span>
                </div>
                <p class="text-sm text-slate-600">
                    {{ $vehicle->tyre }} Tyre {{ $vehicle->type ? "({$vehicle->type})" : '' }} &bull;
                    Owner:
                    @if ($vehicle->owner)
                        <a href="{{ route('owners.show', $vehicle->owner) }}" class="font-bold text-blue-700 hover:underline">{{ $vehicle->owner->name }}</a>
                    @else
                        <strong>{{ $vehicle->owner_name ?: '-' }}</strong>
                    @endif
                    &bull;
                    Driver: <strong>{{ $vehicle->driver_name ?: '-' }}</strong> {{ $vehicle->mobile ? "({$vehicle->mobile})" : '' }}
                </p>
                <p class="text-xs text-slate-500">Address: {{ $vehicle->address ?: '-' }} &bull; Active DOs: {{ $activeDoCount }}</p>
            </div>

            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                <div class="text-left sm:text-right">
                    <div class="text-xs text-slate-500 uppercase font-semibold">Outstanding Balance</div>
                    <div class="text-2xl font-extrabold {{ $outstanding > 0 ? 'text-red-600' : 'text-emerald-700' }}">
                        {{ \App\Support\MoneyHelper::formatInr($outstanding) }}
                    </div>
                    @if ($vehicle->credit_limit && $outstanding > (float) $vehicle->credit_limit)
                        <div class="text-xs font-bold text-red-600">⚠ Exceeds credit limit ({{ \App\Support\MoneyHelper::formatInr($vehicle->credit_limit) }})</div>
                    @endif
                </div>

                <div class="flex flex-wrap gap-2">
                    @can('dos.add')
                        <a href="{{ route('dos.create', ['vehicle_id' => $vehicle->id]) }}" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow">+ Create DO</a>
                    @endcan
                    @can('payments.add')
                        <a href="{{ route('payments.create', ['vehicle_id' => $vehicle->id]) }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow">+ Payment</a>
                    @endcan
                    @can('vehicles.edit')
                        <form method="POST" action="{{ route('vehicles.toggle-block', $vehicle) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold hover:bg-slate-50">
                                {{ $vehicle->status->value === 'active' ? 'Block' : 'Unblock' }}
                            </button>
                        </form>
                    @endcan
                </div>
            </div>
        </div>

        {{-- Prepaid Trip Contract Card --}}
        @if ($vehicle->isPrepaidMode())
            @php($pct = $vehicle->prepaid_trips_total > 0 ? min(100, round(($vehicle->prepaid_trips_used / $vehicle->prepaid_trips_total) * 100)) : 100)
            <div class="bg-white rounded-2xl border border-blue-200 p-5 shadow-sm space-y-3">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 text-xs font-bold uppercase">Prepaid Trips Contract</span>
                        <h3 class="text-lg font-extrabold text-navy-800 mt-1">
                            {{ $vehicle->prepaid_trips_used }} / {{ $vehicle->prepaid_trips_total }} Trips Used &bull;
                            <span class="{{ $vehicle->prepaidTripsRemaining() > 0 ? 'text-emerald-700' : 'text-red-600' }}">
                                {{ $vehicle->prepaidTripsRemaining() }} Remaining
                            </span>
                        </h3>
                        <p class="text-xs text-slate-600">
                            Contract Value: {{ \App\Support\MoneyHelper::formatInr($vehicle->prepaid_contract_amount) }} &bull;
                            Paid: {{ \App\Support\MoneyHelper::formatInr($vehicle->prepaid_contract_paid) }}
                            @if ($vehicle->prepaid_valid_until)
                                &bull; Valid Until: {{ $vehicle->prepaid_valid_until->format('d-m-Y') }}
                            @endif
                        </p>
                        @if ($vehicle->prepaid_notes)
                            <p class="text-xs text-slate-500 mt-0.5">{{ $vehicle->prepaid_notes }}</p>
                        @endif
                    </div>

                    @can('vehicles.edit')
                        <form method="POST" action="{{ route('vehicles.topup-prepaid', $vehicle) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <input type="number" name="add_trips" min="1" placeholder="+ Trips (e.g. 500)" required class="w-36 rounded-xl border-slate-300 text-xs" />
                            <input type="date" name="valid_until" value="{{ $vehicle->prepaid_valid_until?->toDateString() }}" class="rounded-xl border-slate-300 text-xs" />
                            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold shadow">
                                + Add / Renew Trips
                            </button>
                        </form>
                    @endcan
                </div>

                <div class="w-full h-2.5 bg-slate-200 rounded-full overflow-hidden">
                    <div class="h-full {{ $vehicle->prepaidTripsRemaining() > 0 ? 'bg-blue-600' : 'bg-red-600' }}" style="width: {{ $pct }}%"></div>
                </div>
            </div>
        @endif

        {{-- Tabs --}}
        <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-2">
            @foreach (['dos' => 'DO History', 'payments' => 'Payments', 'ledger' => 'Khata / Ledger', 'docs' => 'Documents'] as $key => $label)
                <button @click="tab = '{{ $key }}'" type="button"
                        :class="tab === '{{ $key }}' ? 'bg-navy-800 text-white' : 'bg-white text-slate-700 hover:bg-slate-100'"
                        class="px-4 py-2 rounded-xl text-sm font-semibold border border-slate-200">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- Tab: DOs --}}
        <div x-show="tab === 'dos'" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left">DO No</th>
                            <th class="px-4 py-3 text-left">Date / Time</th>
                            <th class="px-4 py-3 text-left">Trip & Rotation</th>
                            <th class="px-4 py-3 text-left">Gap</th>
                            <th class="px-4 py-3 text-left">Mode</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            <th class="px-4 py-3 text-right">Due</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($dos as $d)
                            <tr>
                                <td class="px-4 py-2.5 font-semibold text-blue-700"><a href="{{ route('dos.receipt', $d) }}">{{ $d->do_no }}</a></td>
                                <td class="px-4 py-2.5">{{ $d->do_date->format('d-m-Y') }} {{ substr((string)$d->do_time, 0, 5) }}</td>
                                <td class="px-4 py-2.5 uppercase text-xs">Trip #{{ $d->trip_no }} (R{{ $d->rotation_no }} &bull; {{ $d->load_class->value }})</td>
                                <td class="px-4 py-2.5 text-xs text-slate-600">{{ $d->hours_since_last_do !== null ? "+{$d->hours_since_last_do}h" : 'Start' }}</td>
                                <td class="px-4 py-2.5 uppercase text-xs">{{ $d->payment_mode->value }}</td>
                                <td class="px-4 py-2.5 text-right font-semibold">{{ \App\Support\MoneyHelper::formatInr($d->amount) }}</td>
                                <td class="px-4 py-2.5 text-right font-bold {{ $d->outstanding() > 0 ? 'text-red-600' : 'text-emerald-700' }}">
                                    {{ \App\Support\MoneyHelper::formatInr($d->outstanding()) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $dos->links() }}</div>
        </div>

        {{-- Tab: Payments --}}
        <div x-show="tab === 'payments'" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden" style="display: none;">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Receipt No</th>
                        <th class="px-4 py-3 text-left">Date</th>
                        <th class="px-4 py-3 text-left">Mode / Ref</th>
                        <th class="px-4 py-3 text-right">Amount</th>
                        <th class="px-4 py-3 text-right">Advance Left</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($payments as $p)
                        <tr>
                            <td class="px-4 py-2.5 font-semibold text-blue-700"><a href="{{ route('payments.receipt', $p) }}">{{ $p->receipt_no }}</a></td>
                            <td class="px-4 py-2.5">{{ $p->pay_date->format('d-m-Y') }}</td>
                            <td class="px-4 py-2.5">{{ $p->mode->value }} {{ $p->reference ? "({$p->reference})" : '' }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold">{{ \App\Support\MoneyHelper::formatInr($p->amount) }}</td>
                            <td class="px-4 py-2.5 text-right">{{ \App\Support\MoneyHelper::formatInr($p->unallocated_amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Tab: Ledger --}}
        <div x-show="tab === 'ledger'" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3" style="display: none;">
            <div class="flex justify-between items-center">
                <span class="font-bold text-navy-800">Opening Balance: {{ \App\Support\MoneyHelper::formatInr($statement['opening_balance']) }}</span>
                <a href="{{ route('ledger.show', $vehicle) }}" class="text-sm font-semibold text-blue-600 hover:underline">Open Full Statement →</a>
            </div>
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-3 py-2 text-left">Date</th>
                        <th class="px-3 py-2 text-left">Ref</th>
                        <th class="px-3 py-2 text-left">Particulars</th>
                        <th class="px-3 py-2 text-right">Debit</th>
                        <th class="px-3 py-2 text-right">Credit</th>
                        <th class="px-3 py-2 text-right">Balance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($statement['rows'] as $row)
                        <tr>
                            <td class="px-3 py-2">{{ date('d-m-Y', strtotime($row['date'])) }}</td>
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

        {{-- Tab: Documents --}}
        <div x-show="tab === 'docs'" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4" style="display: none;">
            @can('vehicles.edit')
                <form method="POST" action="{{ route('vehicles.documents.store', $vehicle) }}" enctype="multipart/form-data" class="flex flex-wrap gap-3 items-end">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold mb-1">Type</label>
                        <select name="type" class="rounded-xl border-slate-300 text-sm">
                            <option value="rc">RC Book</option>
                            <option value="dl">Driver Licence</option>
                            <option value="photo">Vehicle Photo</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Expiry Date</label>
                        <input type="date" name="expiry_date" class="rounded-xl border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">File (JPG/PNG/PDF ≤ 5MB)</label>
                        <input type="file" name="file" required class="text-sm" />
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold">Upload</button>
                </form>
            @endcan

            <ul class="divide-y divide-slate-200 text-sm">
                @forelse ($vehicle->documents as $doc)
                    <li class="py-2.5 flex items-center justify-between">
                        <div>
                            <span class="uppercase font-bold text-navy-800">{{ $doc->type }}</span> — {{ $doc->original_name }}
                            @if ($doc->expiry_date)
                                <span class="text-xs text-slate-500">(Exp: {{ $doc->expiry_date->format('d-m-Y') }})</span>
                            @endif
                        </div>
                        <a href="{{ route('vehicles.documents.download', [$vehicle, $doc]) }}" class="text-blue-600 font-semibold hover:underline">Download</a>
                    </li>
                @empty
                    <li class="py-4 text-slate-500">No documents uploaded.</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-app-layout>
