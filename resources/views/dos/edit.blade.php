<x-app-layout title="Edit DO" headerTitle="Edit DO: {{ $do->do_no }}">
    <div class="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 shadow-sm"
         x-data="doEditForm()">
        <form method="POST" action="{{ route('dos.update', $do) }}"
              @keydown.enter="if ($event.target.tagName !== 'TEXTAREA' && $event.target.type !== 'submit') $event.preventDefault()"
              @keydown.window.f3.prevent="$el.requestSubmit()"
              class="space-y-4">
            @csrf @method('PUT')
            <input type="hidden" name="owner_id" x-model="ownerId" />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold mb-1">Vehicle *</label>
                    <select name="vehicle_id" x-model="vehicleId" @change="onVehicleChange()" required class="w-full rounded-xl border-slate-300">
                        @foreach ($vehicles as $v)
                            <option value="{{ $v->id }}">
                                {{ $v->code }} — {{ $v->number }} ({{ $v->tyre }}T)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Fleet Owner (Locked to Vehicle)</label>
                    <input type="text" readonly :value="ownerLabel"
                           class="w-full rounded-xl border-slate-300 bg-slate-100 text-slate-700 font-semibold" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">DO Date *</label>
                    <input type="date" name="do_date" value="{{ old('do_date', $do->do_date->toDateString()) }}" required class="w-full rounded-xl border-slate-300" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">DO Time *</label>
                    <input type="time" name="do_time" value="{{ old('do_time', substr((string)$do->do_time, 0, 5)) }}" required class="w-full rounded-xl border-slate-300" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Amount (₹) *</label>
                    <input type="number" step="0.01" name="amount" x-model="amount"
                           {{ auth()->user()->can('do.override_amount') ? '' : 'readonly' }}
                           class="w-full rounded-xl border-slate-300 {{ auth()->user()->can('do.override_amount') ? '' : 'bg-slate-100' }}" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Payment Mode *</label>
                    <select name="payment_mode" x-model="paymentMode" @change="applyMode()" class="w-full rounded-xl border-slate-300">
                        <option value="cash">Cash (नकद)</option>
                        <option value="online">Online / UPI (ऑनलाइन)</option>
                        <option value="split">Split (Cash + Online / Credit)</option>
                        <option value="credit">Credit (उधार)</option>
                    </select>
                </div>
            </div>

            <div x-show="paymentMode !== 'credit'" class="grid grid-cols-1 md:grid-cols-4 gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200 items-end">
                <div x-show="paymentMode === 'cash' || paymentMode === 'split'">
                    <label class="block text-xs font-semibold mb-1">Cash Paid (₹)</label>
                    <input type="number" step="0.01" name="cash_amount" x-model="cashAmount" min="0" :max="amount" class="w-full rounded-xl border-slate-300 text-sm font-bold" />
                </div>
                <div x-show="paymentMode === 'online' || paymentMode === 'split'">
                    <label class="block text-xs font-semibold mb-1">Online Paid (₹)</label>
                    <input type="number" step="0.01" name="online_amount" x-model="onlineAmount" min="0" :max="amount" class="w-full rounded-xl border-slate-300 text-sm font-bold" />
                </div>
                <div x-show="paymentMode === 'online' || paymentMode === 'split' || Number(onlineAmount) > 0">
                    <label class="block text-xs font-semibold mb-1">UTR / UPI Ref</label>
                    <input type="text" name="online_reference" value="{{ old('online_reference', $do->online_reference) }}" class="w-full rounded-xl border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-amber-800 mb-1">Remaining Credit Due (₹)</label>
                    <input type="text" readonly :value="creditBalance.toFixed(2)"
                           class="w-full rounded-xl border-amber-300 bg-amber-50 font-extrabold text-sm text-amber-900" />
                </div>
                <input type="hidden" name="received_amount" :value="totalPaid.toFixed(2)" />
                <div class="md:col-span-4 text-xs flex justify-between pt-1" :class="splitExceeded ? 'text-red-700 font-bold' : 'text-slate-600'">
                    <span>Total Paid: <strong x-text="`₹${totalPaid.toFixed(2)}`"></strong></span>
                    <span x-show="!splitExceeded">Credit Balance: <strong x-text="`₹${creditBalance.toFixed(2)}`"></strong></span>
                    <span x-show="splitExceeded">⛔ Cash + Online exceeds DO Amount!</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold mb-1">Loading Place</label>
                    <input type="text" name="loading_place" value="{{ old('loading_place', $do->loading_place) }}" class="w-full rounded-xl border-slate-300" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Party Name</label>
                    <input type="text" name="party_name" value="{{ old('party_name', $do->party_name) }}" class="w-full rounded-xl border-slate-300" />
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold mb-1">Note</label>
                    <input type="text" name="note" value="{{ old('note', $do->note) }}" class="w-full rounded-xl border-slate-300" />
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('dos.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">{{ __('app.cancel') }}</a>
                <button type="submit" :disabled="splitExceeded" class="px-6 py-2.5 rounded-xl bg-blue-600 disabled:opacity-50 text-white text-sm font-bold shadow">Update &amp; Recalculate (F3)</button>
            </div>
        </form>
    </div>

    <script>
        function doEditForm() {
            const vehicles = @json($vehicles);
            const owners = @json($owners);
            const initialVehicleId = @json((string) old('vehicle_id', $do->vehicle_id));
            const initialOwnerId = @json((string) old('owner_id', $do->owner_id ?? ''));

            return {
                vehicles,
                owners,
                vehicleId: initialVehicleId,
                ownerId: initialOwnerId,
                ownerNameFallback: @json((string) ($do->owner_name ?? '')),
                paymentMode: @json((string) old('payment_mode', $do->payment_mode->value)),
                amount: @json((float) old('amount', $do->amount)),
                cashAmount: @json((string) old('cash_amount', (string) $do->cash_amount)),
                onlineAmount: @json((string) old('online_amount', (string) $do->online_amount)),
                get ownerLabel() {
                    const o = this.owners.find(x => String(x.id) === String(this.ownerId));
                    if (o) return o.mobile ? `${o.name} (${o.mobile})` : o.name;
                    return this.ownerNameFallback || 'Unassigned';
                },
                get totalPaid() {
                    return Math.round((Number(this.cashAmount || 0) + Number(this.onlineAmount || 0)) * 100) / 100;
                },
                get creditBalance() {
                    return Math.max(0, Math.round((Number(this.amount || 0) - this.totalPaid) * 100) / 100);
                },
                get splitExceeded() {
                    return this.totalPaid > Number(this.amount || 0) + 0.001;
                },
                onVehicleChange() {
                    const v = this.vehicles.find(x => String(x.id) === String(this.vehicleId));
                    if (v) {
                        this.ownerId = v.owner_id ? String(v.owner_id) : '';
                        this.ownerNameFallback = v.owner_name || '';
                    }
                },
                applyMode() {
                    const total = Number(this.amount || 0);
                    if (this.paymentMode === 'cash') {
                        this.cashAmount = total;
                        this.onlineAmount = 0;
                    } else if (this.paymentMode === 'online') {
                        this.cashAmount = 0;
                        this.onlineAmount = total;
                    } else if (this.paymentMode === 'credit') {
                        this.cashAmount = 0;
                        this.onlineAmount = 0;
                    }
                }
            };
        }
    </script>
</x-app-layout>
