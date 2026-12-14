<x-app-layout title="DO Receipt {{ $do->do_no }}" headerTitle="DO Receipt: {{ $do->do_no }}">
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <div class="flex gap-2">
                <a href="{{ route('dos.receipt', [$do, 'format' => 'a4']) }}"
                   class="px-4 py-2 rounded-xl text-sm font-semibold {{ $format !== 'thermal' ? 'bg-navy-800 text-white' : 'bg-white border border-slate-300' }}">
                    A4 / Half Page
                </a>
                <a href="{{ route('dos.receipt', [$do, 'format' => 'thermal']) }}"
                   class="px-4 py-2 rounded-xl text-sm font-semibold {{ $format === 'thermal' ? 'bg-navy-800 text-white' : 'bg-white border border-slate-300' }}">
                    80mm Thermal
                </a>
            </div>
            <div class="flex flex-wrap gap-2">
                <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold shadow">🖨 Print</button>
                <a href="{{ route('dos.pdf', $do) }}" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-bold shadow">⬇ PDF</a>
                @php($waText = urlencode("DELIVERY ORDER: {$do->do_no}\nDate: {$do->do_date->format('d-m-Y')}\nVehicle: {$do->vehicle_code} ({$do->vehicle_number})\nAmount: " . \App\Support\MoneyHelper::formatInr($do->amount) . "\nDue: " . \App\Support\MoneyHelper::formatInr($do->outstanding()) . "\n- M/s P.K. CONSTRUCTION"))
                <a href="https://wa.me/?text={{ $waText }}" target="_blank" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-bold shadow">WhatsApp</a>
                <a href="{{ route('dos.create') }}" class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm font-semibold">+ New DO</a>
            </div>
        </div>

        {{-- Printable Receipt --}}
        <div class="mx-auto bg-white border border-slate-300 shadow-sm {{ $format === 'thermal' ? 'max-w-[80mm] p-3 text-xs' : 'max-w-2xl p-8 rounded-2xl text-sm' }}">
            <div class="text-center border-b-2 border-navy-800 pb-3 mb-4">
                <div class="text-lg font-extrabold text-navy-800">{{ $settings['company_name'] ?? 'M/s P.K. CONSTRUCTION' }}</div>
                <div class="text-xs text-slate-600">{{ $settings['company_address'] ?? '' }}</div>
                @if (!empty($settings['company_gstin']))
                    <div class="text-xs text-slate-600">GSTIN: {{ $settings['company_gstin'] }}</div>
                @endif
                <div class="mt-2 inline-block px-4 py-1 rounded bg-navy-800 text-white font-bold tracking-wider uppercase text-xs">
                    DELIVERY ORDER (डिलीवरी ऑर्डर)
                </div>
            </div>

            <div class="grid grid-cols-2 gap-y-1.5 gap-x-4 mb-4">
                <div><strong>DO No:</strong> {{ $do->do_no }}</div>
                <div class="text-right"><strong>Date/Time:</strong> {{ $do->do_date->format('d-m-Y') }} {{ substr((string)$do->do_time, 0, 5) }}</div>
                <div><strong>Vehicle Code:</strong> {{ $do->vehicle_code }}</div>
                <div class="text-right"><strong>Vehicle No:</strong> {{ $do->vehicle_number }}</div>
                <div><strong>Tyre / Type:</strong> {{ $do->tyre }}T {{ $do->vehicle_type ? "({$do->vehicle_type})" : '' }}</div>
                <div class="text-right"><strong>Trip / Load:</strong> Trip #{{ $do->trip_no }} (R{{ $do->rotation_no }} / {{ strtoupper($do->load_class->value) }})</div>
                <div><strong>Owner:</strong> {{ $do->owner_name ?: '-' }}</div>
                <div class="text-right"><strong>Driver:</strong> {{ $do->driver_name ?: '-' }} {{ $do->mobile ? "({$do->mobile})" : '' }}</div>
                <div><strong>Loading Place:</strong> {{ $do->loading_place ?: '-' }}</div>
                <div class="text-right"><strong>Material:</strong> {{ $do->material ?: '-' }} {{ $do->quantity ? "({$do->quantity} {$do->unit})" : '' }}</div>
            </div>

            <div class="border-t border-b border-slate-300 py-3 my-3 space-y-1">
                <div class="flex justify-between"><span>Payment Mode:</span><strong class="uppercase">{{ $do->payment_mode->value }}</strong></div>
                @if ($do->is_prepaid_trip)
                    <div class="flex justify-between text-emerald-800 font-bold">
                        <span>Prepaid Contract Trip:</span>
                        <span>Trip #{{ $do->prepaid_trip_index }} (Remaining: {{ $do->prepaid_trips_remaining }})</span>
                    </div>
                    <div class="flex justify-between"><span>Amount on DO:</span><strong>₹0.00 (Covered under Prepaid Contract)</strong></div>
                @else
                    <div class="flex justify-between"><span>DO Amount:</span><strong>{{ \App\Support\MoneyHelper::formatInr($do->amount) }}</strong></div>
                    @if ((float) $do->cash_amount > 0)
                        <div class="flex justify-between"><span>Cash Received:</span><span>{{ \App\Support\MoneyHelper::formatInr($do->cash_amount) }}</span></div>
                    @endif
                    @if ((float) $do->online_amount > 0)
                        <div class="flex justify-between">
                            <span>Online / UPI Received{{ $do->online_reference ? " ({$do->online_reference})" : '' }}:</span>
                            <span>{{ \App\Support\MoneyHelper::formatInr($do->online_amount) }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between"><span>Total Paid on DO:</span><span>{{ \App\Support\MoneyHelper::formatInr($do->received_amount) }}</span></div>
                    <div class="flex justify-between"><span>Allocated via Payments:</span><span>{{ \App\Support\MoneyHelper::formatInr($do->allocatedAmount()) }}</span></div>
                    <div class="flex justify-between text-base font-extrabold text-navy-800 pt-1 border-t border-dashed border-slate-300">
                        <span>Balance Due:</span>
                        <span>{{ \App\Support\MoneyHelper::formatInr($do->outstanding()) }}</span>
                    </div>
                @endif
            </div>

            @if ($do->note)
                <div class="text-xs text-slate-600 mb-4"><strong>Note:</strong> {{ $do->note }}</div>
            @endif

            <div class="grid grid-cols-2 gap-6 pt-8 text-center text-xs text-slate-600">
                <div class="border-t border-slate-400 pt-1">Driver Signature (ड्राइवर हस्ताक्षर)</div>
                <div class="border-t border-slate-400 pt-1">Authorised Signatory (अधिकृत हस्ताक्षर)</div>
            </div>

            <div class="mt-4 text-center text-[11px] text-slate-500">
                {{ $settings['receipt_footer'] ?? '' }}
            </div>
        </div>
    </div>
</x-app-layout>
