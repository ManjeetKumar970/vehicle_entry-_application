<x-app-layout title="Payment Receipt" headerTitle="Payment Receipt: {{ $payment->receipt_no }}">
    <div class="space-y-4">
        <div class="flex justify-end gap-2 print:hidden">
            <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold shadow">🖨 Print</button>
            <a href="{{ route('payments.pdf', $payment) }}" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-bold shadow">⬇ PDF</a>
            <a href="{{ route('payments.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm font-semibold">Back to Payments</a>
        </div>

        <div class="max-w-2xl mx-auto bg-white border border-slate-300 rounded-2xl p-8 shadow-sm text-sm">
            <div class="text-center border-b-2 border-navy-800 pb-3 mb-4">
                <div class="text-lg font-extrabold text-navy-800">{{ $settings['company_name'] ?? 'M/s P.K. CONSTRUCTION' }}</div>
                <div class="text-xs text-slate-600">{{ $settings['company_address'] ?? '' }}</div>
                <div class="mt-2 inline-block px-4 py-1 rounded bg-emerald-700 text-white font-bold text-xs uppercase">PAYMENT RECEIPT (पेमेंट रसीद)</div>
            </div>

            <div class="grid grid-cols-2 gap-2 mb-4">
                <div><strong>Receipt No:</strong> {{ $payment->receipt_no }}</div>
                <div class="text-right"><strong>Date:</strong> {{ $payment->pay_date->format('d-m-Y') }}</div>
                <div>
                    <strong>Fleet Owner:</strong>
                    {{ $payment->owner?->name ?? $payment->vehicle?->owner?->name ?? $payment->vehicle?->owner_name ?? '-' }}
                </div>
                <div class="text-right"><strong>Mode:</strong> {{ $payment->mode->value }} {{ $payment->reference ? "({$payment->reference})" : '' }}</div>
                <div class="col-span-2">
                    <strong>Vehicle:</strong>
                    {{ $payment->vehicle ? "{$payment->vehicle->code} — {$payment->vehicle->number}" : 'Owner Account (All Owner Vehicles)' }}
                </div>
                <div class="col-span-2 pt-2 space-y-0.5">
                    <div class="text-lg font-extrabold text-emerald-700">
                        Amount Received: {{ \App\Support\MoneyHelper::formatInr($payment->amount) }}
                    </div>
                    @if ((float) $payment->discount_amount > 0)
                        <div class="text-sm font-bold text-amber-700">
                            Settlement Discount Allowed: {{ \App\Support\MoneyHelper::formatInr($payment->discount_amount) }}
                            &bull; Total Account Settled: {{ \App\Support\MoneyHelper::formatInr($payment->settledAmount()) }}
                        </div>
                    @endif
                </div>
            </div>

            <div class="border-t border-slate-200 pt-3">
                <div class="font-bold text-navy-800 mb-2">DO Allocation Details:</div>
                <table class="w-full text-xs border border-slate-200">
                    <thead class="bg-slate-50">
                        <tr><th class="p-2 text-left">DO No</th><th class="p-2 text-left">Vehicle</th><th class="p-2 text-left">DO Date</th><th class="p-2 text-right">Allocated</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($payment->allocations as $alloc)
                            <tr>
                                <td class="p-2 font-semibold">{{ $alloc->deliveryOrder?->do_no }}</td>
                                <td class="p-2">{{ $alloc->deliveryOrder?->vehicle_number ?? '-' }}</td>
                                <td class="p-2">{{ $alloc->deliveryOrder?->do_date?->format('d-m-Y') }}</td>
                                <td class="p-2 text-right font-bold">{{ \App\Support\MoneyHelper::formatInr($alloc->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ((float) $payment->unallocated_amount > 0)
                    <div class="mt-2 text-xs font-bold text-amber-700">
                        Unallocated Advance Carried Forward: {{ \App\Support\MoneyHelper::formatInr($payment->unallocated_amount) }}
                    </div>
                @endif
            </div>

            <div class="mt-10 flex justify-between text-xs text-slate-600">
                <div class="border-t border-slate-400 pt-1 w-40 text-center">Depositor Signature</div>
                <div class="border-t border-slate-400 pt-1 w-40 text-center">Authorised Signatory</div>
            </div>
        </div>
    </div>
</x-app-layout>
