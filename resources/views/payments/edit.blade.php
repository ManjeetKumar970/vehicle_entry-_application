<x-app-layout title="Edit Payment" headerTitle="Edit Payment: {{ $payment->receipt_no }}">
    <div class="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <form method="POST" action="{{ route('payments.update', $payment) }}" class="space-y-4">
            @csrf @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold mb-1">Payment Date *</label>
                    <input type="date" name="pay_date" value="{{ old('pay_date', $payment->pay_date->toDateString()) }}" required class="w-full rounded-xl border-slate-300" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Vehicle *</label>
                    <select name="vehicle_id" required class="w-full rounded-xl border-slate-300">
                        @foreach ($vehicles as $v)
                            <option value="{{ $v->id }}" {{ (int) old('vehicle_id', $payment->vehicle_id) === $v->id ? 'selected' : '' }}>{{ $v->code }} — {{ $v->number }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Amount (₹) *</label>
                    <input type="number" step="0.01" name="amount" value="{{ old('amount', $payment->amount) }}" required class="w-full rounded-xl border-slate-300 font-bold" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Mode *</label>
                    <select name="mode" required class="w-full rounded-xl border-slate-300">
                        @foreach (['Cash', 'UPI', 'Bank', 'Other'] as $m)
                            <option value="{{ $m }}" {{ old('mode', $payment->mode->value) === $m ? 'selected' : '' }}>{{ $m }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Reference</label>
                    <input type="text" name="reference" value="{{ old('reference', $payment->reference) }}" class="w-full rounded-xl border-slate-300" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Note</label>
                    <input type="text" name="note" value="{{ old('note', $payment->note) }}" class="w-full rounded-xl border-slate-300" />
                </div>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('payments.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">{{ __('app.cancel') }}</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-bold shadow">Update & Re-allocate FIFO</button>
            </div>
        </form>
    </div>
</x-app-layout>
