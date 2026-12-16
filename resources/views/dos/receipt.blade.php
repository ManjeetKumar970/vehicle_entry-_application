<x-app-layout title="DO Receipt {{ $do->do_no }}" headerTitle="DO Receipt: {{ $do->do_no }}">
    @if ($format !== 'thermal')
        <style>
            @media print {
                @page {
                    margin: 5mm;
                }
                body {
                    background: #ffffff !important;
                }
            }
        </style>
    @else
        <style>
            @media print {
                @page {
                    size: 80mm auto;
                    margin: 2mm;
                }
                body {
                    background: #ffffff !important;
                }
            }
        </style>
    @endif

    <div class="space-y-4 print:space-y-0">
        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <div class="flex gap-2">
                <a href="{{ route('dos.receipt', [$do, 'format' => 'a4']) }}"
                   class="px-4 py-2 rounded-xl text-sm font-semibold {{ $format !== 'thermal' ? 'bg-navy-800 text-white' : 'bg-white border border-slate-300' }}">
                    Half Page (A4 Half / A5)
                </a>
                <a href="{{ route('dos.receipt', [$do, 'format' => 'thermal']) }}"
                   class="px-4 py-2 rounded-xl text-sm font-semibold {{ $format === 'thermal' ? 'bg-navy-800 text-white' : 'bg-white border border-slate-300' }}">
                    80mm Thermal
                </a>
            </div>
            <div class="flex flex-wrap gap-2">
                <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold shadow">🖨 Print Half Page</button>
                <a href="{{ route('dos.pdf', $do) }}" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-bold shadow">⬇ PDF (Full A4)</a>
                @php($waText = urlencode("DELIVERY ORDER: {$do->do_no}\nDate: {$do->do_date->format('d-m-Y')}\nVehicle: {$do->vehicle_code} ({$do->vehicle_number})\nAmount: " . \App\Support\MoneyHelper::formatInr($do->amount) . "\nDue: " . \App\Support\MoneyHelper::formatInr($do->outstanding()) . "\n- M/s P.K. CONSTRUCTION"))
                <a href="https://wa.me/?text={{ $waText }}" target="_blank" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-bold shadow">WhatsApp</a>
                <a href="{{ route('dos.create') }}" class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm font-semibold">+ New DO</a>
            </div>
        </div>

        @if ($format === 'thermal')
            {{-- 80mm Thermal Layout --}}
            <div class="mx-auto bg-white border border-slate-300 shadow-sm max-w-[80mm] p-3 text-xs print:border-0 print:shadow-none">
                <div class="text-center border-b-2 border-navy-800 pb-2 mb-2">
                    <div class="text-sm font-extrabold text-navy-800">{{ $settings['company_name'] ?? 'M/s P.K. CONSTRUCTION' }}</div>
                    <div class="text-[11px] text-slate-600">{{ $settings['company_address'] ?? '' }}</div>
                    @if (!empty($settings['company_gstin']))
                        <div class="text-[11px] text-slate-600">GSTIN: {{ $settings['company_gstin'] }}</div>
                    @endif
                    <div class="mt-1.5 inline-block px-3 py-0.5 rounded bg-navy-800 text-white font-bold uppercase text-[10px]">
                        DELIVERY ORDER (डिलीवरी ऑर्डर)
                    </div>
                </div>

                <div class="space-y-1 mb-2">
                    <div><strong>DO No:</strong> {{ $do->do_no }}</div>
                    <div><strong>Date/Time:</strong> {{ $do->do_date->format('d-m-Y') }} {{ substr((string)$do->do_time, 0, 5) }}</div>
                    <div><strong>Vehicle:</strong> {{ $do->vehicle_code }} — {{ $do->vehicle_number }} ({{ $do->tyre }}T)</div>
                    <div><strong>Trip:</strong> {{ $do->tripLabel() }} (Total #{{ $do->trip_no }} / R{{ $do->rotation_no }})</div>
                    <div><strong>Owner:</strong> {{ $do->owner_name ?: '-' }}</div>
                    <div><strong>Driver:</strong> {{ $do->driver_name ?: '-' }} {{ $do->mobile ? "({$do->mobile})" : '' }}</div>
                    <div><strong>Place / Material:</strong> {{ $do->loading_place ?: '-' }} / {{ $do->material ?: '-' }}</div>
                </div>

                <div class="border-t border-b border-slate-300 py-2 my-2 space-y-1">
                    <div class="flex justify-between"><span>Mode:</span><strong class="uppercase">{{ $do->payment_mode->value }}</strong></div>
                    @if ($do->is_prepaid_trip)
                        <div class="flex justify-between font-bold text-emerald-800"><span>Prepaid Trip #{{ $do->prepaid_trip_index }}</span><span>Rem: {{ $do->prepaid_trips_remaining }}</span></div>
                    @else
                        <div class="flex justify-between"><span>DO Amount:</span><strong>{{ \App\Support\MoneyHelper::formatInr($do->amount) }}</strong></div>
                        @if ((float) $do->cash_amount > 0)
                            <div class="flex justify-between"><span>Cash Received:</span><span>{{ \App\Support\MoneyHelper::formatInr($do->cash_amount) }}</span></div>
                        @endif
                        @if ((float) $do->online_amount > 0)
                            <div class="flex justify-between"><span>Online/UPI{{ $do->online_reference ? " ({$do->online_reference})" : '' }}:</span><span>{{ \App\Support\MoneyHelper::formatInr($do->online_amount) }}</span></div>
                        @endif
                        <div class="flex justify-between"><span>Total Paid:</span><span>{{ \App\Support\MoneyHelper::formatInr($do->received_amount) }}</span></div>
                        <div class="flex justify-between font-extrabold text-navy-800 pt-1 border-t border-dashed border-slate-300">
                            <span>Balance Due:</span><span>{{ \App\Support\MoneyHelper::formatInr($do->outstanding()) }}</span>
                        </div>
                    @endif
                </div>

                @if ($do->note)
                    <div class="text-[11px] text-slate-600 mb-2"><strong>Note:</strong> {{ $do->note }}</div>
                @endif

                <div class="pt-6 flex justify-between text-[10px] text-slate-600">
                    <span class="border-t border-slate-400 pt-1">Driver Sig.</span>
                    <span class="border-t border-slate-400 pt-1">Authorised Sig.</span>
                </div>
            </div>
        @else
            {{-- Half-Page Compact Receipt (Fits top half of A4 <= 135mm and A5 Landscape/Portrait) --}}
            <div class="mx-auto max-w-3xl print:max-w-none print:w-full">
                <div class="bg-white border border-slate-400 shadow-sm rounded-2xl print:rounded-none print:shadow-none p-4 sm:p-5 print:p-3 text-xs leading-snug">
                    {{-- Compact Header --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b-2 border-navy-800 pb-2 mb-2.5">
                        <div>
                            <div class="text-base font-extrabold text-navy-800 leading-tight">{{ $settings['company_name'] ?? 'M/s P.K. CONSTRUCTION' }}</div>
                            <div class="text-[11px] text-slate-600">
                                {{ $settings['company_address'] ?? '' }}
                                @if (!empty($settings['company_gstin']))
                                    &bull; GSTIN: {{ $settings['company_gstin'] }}
                                @endif
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="inline-block px-3 py-1 rounded bg-navy-800 text-white font-bold tracking-wider uppercase text-[11px]">
                                DELIVERY ORDER (डिलीवरी ऑर्डर)
                            </span>
                            <div class="text-[11px] text-slate-600 mt-0.5 font-semibold">
                                DO: <strong>{{ $do->do_no }}</strong> &bull; {{ $do->do_date->format('d-m-Y') }} {{ substr((string)$do->do_time, 0, 5) }}
                            </div>
                        </div>
                    </div>

                    {{-- Two-Column Compact Details + Payment Summary --}}
                    <div class="grid grid-cols-12 gap-3 mb-2">
                        <div class="col-span-7 grid grid-cols-2 gap-x-3 gap-y-1 text-xs border border-slate-200 rounded-lg p-2.5">
                            <div><strong>Vehicle Code:</strong> {{ $do->vehicle_code }}</div>
                            <div><strong>Vehicle No:</strong> {{ $do->vehicle_number }}</div>
                            <div><strong>Tyre / Type:</strong> {{ $do->tyre }}T {{ $do->vehicle_type ? "({$do->vehicle_type})" : '' }}</div>
                            <div><strong>Trip:</strong> {{ $do->tripLabel() }} (#{{ $do->trip_no }} / R{{ $do->rotation_no }})</div>
                            <div><strong>Owner:</strong> {{ $do->owner_name ?: '-' }}</div>
                            <div><strong>Driver:</strong> {{ $do->driver_name ?: '-' }} {{ $do->mobile ? "({$do->mobile})" : '' }}</div>
                            <div><strong>Place:</strong> {{ $do->loading_place ?: '-' }}</div>
                            <div><strong>Material:</strong> {{ $do->material ?: '-' }} {{ $do->quantity ? "({$do->quantity} {$do->unit})" : '' }}</div>
                        </div>

                        <div class="col-span-5 border border-slate-300 bg-slate-50 print:bg-white rounded-lg p-2.5 space-y-1 text-xs">
                            <div class="flex justify-between">
                                <span class="text-slate-600">Payment Mode:</span>
                                <strong class="uppercase">{{ $do->payment_mode->value }}</strong>
                            </div>
                            @if ($do->is_prepaid_trip)
                                <div class="flex justify-between text-emerald-800 font-bold">
                                    <span>Prepaid Trip:</span>
                                    <span>#{{ $do->prepaid_trip_index }} (Rem: {{ $do->prepaid_trips_remaining }})</span>
                                </div>
                                <div class="flex justify-between">
                                    <span>Amount on DO:</span>
                                    <strong>₹0.00 (Prepaid)</strong>
                                </div>
                            @else
                                <div class="flex justify-between">
                                    <span>DO Amount:</span>
                                    <strong>{{ \App\Support\MoneyHelper::formatInr($do->amount) }}</strong>
                                </div>
                                @if ((float) $do->cash_amount > 0)
                                    <div class="flex justify-between">
                                        <span>Cash Received:</span>
                                        <span>{{ \App\Support\MoneyHelper::formatInr($do->cash_amount) }}</span>
                                    </div>
                                @endif
                                @if ((float) $do->online_amount > 0)
                                    <div class="flex justify-between">
                                        <span>Online / UPI{{ $do->online_reference ? " ({$do->online_reference})" : '' }}:</span>
                                        <span>{{ \App\Support\MoneyHelper::formatInr($do->online_amount) }}</span>
                                    </div>
                                @endif
                                <div class="flex justify-between">
                                    <span>Total Paid on DO:</span>
                                    <span>{{ \App\Support\MoneyHelper::formatInr($do->received_amount) }}</span>
                                </div>
                                @if ($do->allocatedAmount() > 0)
                                    <div class="flex justify-between">
                                        <span>Via Credit Payments:</span>
                                        <span>{{ \App\Support\MoneyHelper::formatInr($do->allocatedAmount()) }}</span>
                                    </div>
                                @endif
                                <div class="flex justify-between text-sm font-extrabold text-navy-800 pt-1 border-t border-dashed border-slate-400">
                                    <span>Balance Due:</span>
                                    <span>{{ \App\Support\MoneyHelper::formatInr($do->outstanding()) }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if ($do->note)
                        <div class="text-[11px] text-slate-600 mb-1.5"><strong>Note:</strong> {{ $do->note }}</div>
                    @endif

                    <div class="grid grid-cols-3 gap-4 pt-6 text-center text-[11px] text-slate-600 items-end">
                        <div class="border-t border-slate-400 pt-1">Driver Signature (ड्राइवर हस्ताक्षर)</div>
                        <div class="text-[10px] text-slate-500">{{ $settings['receipt_footer'] ?? '' }}</div>
                        <div class="border-t border-slate-400 pt-1">Authorised Signatory (अधिकृत हस्ताक्षर)</div>
                    </div>
                </div>

                {{-- Half-A4 Cut Line Guide --}}
                <div class="mt-3 pt-1 border-t border-dashed border-slate-400 text-center text-[10px] text-slate-400 tracking-widest">
                    ✂ &mdash;&mdash;&mdash; HALF PAGE CUT LINE (आधा पेज कट लाइन) &mdash;&mdash;&mdash; ✂
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
