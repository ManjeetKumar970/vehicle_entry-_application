<x-app-layout title="Record Credit Payment" headerTitle="Credit Payment जमा करें (FIFO Allocation)">
    <div class="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 shadow-sm"
         x-data='{
            vehicleId: "{{ old('vehicle_id', $selectedVehicleId ?? '') }}",
            amount: "{{ old('amount', '') }}",
            preview: null,
            async updatePreview() {
                if (!this.vehicleId || !this.amount || Number(this.amount) <= 0) {
                    this.preview = null;
                    return;
                }
                const res = await fetch(`{{ route('ajax.payments.preview') }}?vehicle_id=${this.vehicleId}&amount=${this.amount}`);
                if (res.ok) this.preview = await res.json();
            },
            init() { if (this.vehicleId && this.amount) this.updatePreview(); }
         }'>
        <form method="POST" action="{{ route('payments.store') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Payment Date *</label>
                    <input type="date" name="pay_date" value="{{ old('pay_date', now()->toDateString()) }}" required class="w-full rounded-xl border-slate-300" />
                    <x-input-error :messages="$errors->get('pay_date')" class="mt-1" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Vehicle *</label>
                    <select name="vehicle_id" x-model="vehicleId" @change="updatePreview()" required class="w-full rounded-xl border-slate-300">
                        <option value="">-- Select Vehicle --</option>
                        @foreach ($vehicles as $v)
                            <option value="{{ $v->id }}">{{ $v->code }} — {{ $v->number }} ({{ $v->owner_name ?: '-' }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Amount (₹) *</label>
                    <input type="number" step="0.01" name="amount" x-model="amount" @input.debounce.250ms="updatePreview()" required class="w-full rounded-xl border-slate-300 font-bold" />
                    <x-input-error :messages="$errors->get('amount')" class="mt-1" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Mode *</label>
                    <select name="mode" required class="w-full rounded-xl border-slate-300">
                        @foreach (['Cash', 'UPI', 'Bank', 'Other'] as $m)
                            <option value="{{ $m }}" {{ old('mode', 'Cash') === $m ? 'selected' : '' }}>{{ $m }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Reference / UTR / Cheque No</label>
                    <input type="text" name="reference" value="{{ old('reference') }}" class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Note</label>
                    <input type="text" name="note" value="{{ old('note') }}" class="w-full rounded-xl border-slate-300" />
                </div>
            </div>

            {{-- Live FIFO Preview --}}
            <template x-if="preview">
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm space-y-2">
                    <div class="font-bold text-emerald-900">
                        Live FIFO Allocation Preview (Total Open DO Due: ₹<span x-text="Number(preview.total_outstanding).toFixed(2)"></span>)
                    </div>
                    <template x-for="item in preview.allocations" :key="item.do_id">
                        <div class="flex justify-between text-xs text-slate-800 border-b border-emerald-200/70 pb-1">
                            <span x-text="`${item.do_no} (${item.do_date}) — Due ₹${Number(item.outstanding).toFixed(2)}`"></span>
                            <strong x-text="`→ ₹${Number(item.allocated).toFixed(2)}`"></strong>
                        </div>
                    </template>
                    <template x-if="Number(preview.unallocated) > 0">
                        <div class="text-xs font-bold text-amber-800">
                            ⚠ Unallocated / Advance Balance: ₹<span x-text="Number(preview.unallocated).toFixed(2)"></span> (auto-applies to next credit DO)
                        </div>
                    </template>
                </div>
            </template>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('payments.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">{{ __('app.cancel') }}</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow">Save Payment & Print Receipt</button>
            </div>
        </form>
    </div>
</x-app-layout>
