<x-app-layout title="Edit Payment" headerTitle="Edit Payment: {{ $payment->receipt_no }}">
    @php
        $initialScope = old('owner_id') && ! old('vehicle_id')
            ? 'owner'
            : ($payment->vehicle_id === null ? 'owner' : 'vehicle');

        $ownersPayload = $owners->map(fn ($o) => [
            'id' => $o->id,
            'name' => $o->name,
            'mobile' => $o->mobile ?? '',
            'vehicles_count' => (int) ($o->vehicles_count ?? 0),
        ])->values();

        $vehiclesPayload = $vehicles->map(fn ($v) => [
            'id' => $v->id,
            'code' => $v->code,
            'number' => $v->number,
            'tyre' => $v->tyre,
            'owner_id' => $v->owner_id,
            'owner_name' => $v->owner?->name ?? $v->owner_name ?? '-',
        ])->values();
    @endphp

    <div class="max-w-4xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 shadow-sm"
         x-data="paymentEditForm()">
        <form method="POST" action="{{ route('payments.update', $payment) }}"
              @keydown.enter="if ($event.target.tagName !== 'TEXTAREA' && $event.target.type !== 'submit' && $event.target.type !== 'button') $event.preventDefault()"
              @keydown.window.f3.prevent="$el.requestSubmit()"
              class="space-y-5">
            @csrf @method('PUT')

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Payment Type / भुगतान प्रकार *</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <button type="button"
                            @click="setScope('owner')"
                            :class="scope === 'owner' ? 'border-navy-800 bg-navy-800 text-white shadow-sm' : 'border-slate-300 bg-slate-50 text-slate-700 hover:bg-slate-100'"
                            class="flex items-center justify-between px-4 py-3 rounded-xl border-2 text-left transition">
                        <div>
                            <div class="font-bold text-sm">👤 By Fleet Owner</div>
                            <div class="text-xs opacity-80">एक मालिक की सभी गाड़ियों का एक साथ पेमेंट</div>
                        </div>
                        <span x-show="scope === 'owner'" class="text-xs font-extrabold px-2 py-0.5 rounded bg-white/20">SELECTED</span>
                    </button>

                    <button type="button"
                            @click="setScope('vehicle')"
                            :class="scope === 'vehicle' ? 'border-navy-800 bg-navy-800 text-white shadow-sm' : 'border-slate-300 bg-slate-50 text-slate-700 hover:bg-slate-100'"
                            class="flex items-center justify-between px-4 py-3 rounded-xl border-2 text-left transition">
                        <div>
                            <div class="font-bold text-sm">🚛 By Single Vehicle</div>
                            <div class="text-xs opacity-80">सिर्फ एक गाड़ी नंबर के हिसाब से पेमेंट</div>
                        </div>
                        <span x-show="scope === 'vehicle'" class="text-xs font-extrabold px-2 py-0.5 rounded bg-white/20">SELECTED</span>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold mb-1">Payment Date *</label>
                    <input type="date" name="pay_date" value="{{ old('pay_date', $payment->pay_date->toDateString()) }}" required class="w-full rounded-xl border-slate-300" />
                    <x-input-error :messages="$errors->get('pay_date')" class="mt-1" />
                </div>

                <div x-show="scope === 'owner'" x-cloak>
                    <label class="block text-sm font-semibold mb-1">Fleet Owner *</label>
                    <input type="hidden" name="owner_id" :value="scope === 'owner' ? ownerId : ''" />
                    <div class="space-y-1.5">
                        <input type="text" x-model="ownerQuery" placeholder="Search owner name or mobile..." class="w-full rounded-xl border-slate-300 text-sm" />
                        <select x-model="ownerId" @change="updatePreview()" :required="scope === 'owner'" class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="">-- Select Fleet Owner --</option>
                            <template x-for="o in filteredOwners()" :key="o.id">
                                <option :value="String(o.id)" x-text="`${o.name}${o.mobile ? ' (' + o.mobile + ')' : ''} — ${o.vehicles_count} Vehicles`"></option>
                            </template>
                        </select>
                    </div>
                    <x-input-error :messages="$errors->get('owner_id')" class="mt-1" />
                </div>

                <div x-show="scope === 'vehicle'" x-cloak>
                    <label class="block text-sm font-semibold mb-1">Vehicle *</label>
                    <input type="hidden" name="vehicle_id" :value="scope === 'vehicle' ? vehicleId : ''" />
                    <div class="space-y-1.5">
                        <input type="text" x-model="vehicleQuery" placeholder="Search code, number, or owner..." class="w-full rounded-xl border-slate-300 text-sm" />
                        <select x-model="vehicleId" @change="updatePreview()" :required="scope === 'vehicle'" class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="">-- Select Vehicle --</option>
                            <template x-for="v in filteredVehicles()" :key="v.id">
                                <option :value="String(v.id)" x-text="`${v.code} — ${v.number} (${v.owner_name})`"></option>
                            </template>
                        </select>
                    </div>
                    <x-input-error :messages="$errors->get('vehicle_id')" class="mt-1" />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
                <div>
                    <label class="block text-sm font-semibold mb-1">Amount Paid (₹) *</label>
                    <input type="number" step="0.01" min="0" name="amount" x-model="amount" @input.debounce.250ms="updatePreview()" required class="w-full rounded-xl border-slate-300 font-bold text-lg text-emerald-800" />
                    <x-input-error :messages="$errors->get('amount')" class="mt-1" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Discount / Rebate (₹)</label>
                    <input type="number" step="0.01" min="0" name="discount_amount" x-model="discountAmount" @input.debounce.250ms="updatePreview()" class="w-full rounded-xl border-slate-300 font-bold text-amber-800" />
                    <x-input-error :messages="$errors->get('discount_amount')" class="mt-1" />
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs space-y-1">
                    <div class="text-slate-600">Total Settled: <strong class="text-navy-800">₹<span x-text="fmt(settledTotal())"></span></strong></div>
                    <template x-if="preview">
                        <div class="text-slate-600">Current Due (excl. edit reversal): <strong class="text-red-700">₹<span x-text="fmt(preview.total_remaining)"></span></strong></div>
                    </template>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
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
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow">Update &amp; Re-allocate FIFO (F3)</button>
            </div>
        </form>
    </div>

    <script>
        function paymentEditForm() {
            const owners = @json($ownersPayload);
            const vehicles = @json($vehiclesPayload);

            return {
                scope: @json($initialScope),
                owners,
                vehicles,
                ownerId: @json((string) old('owner_id', $payment->owner_id ?? '')),
                vehicleId: @json((string) old('vehicle_id', $payment->vehicle_id ?? '')),
                ownerQuery: '',
                vehicleQuery: '',
                amount: @json((string) old('amount', $payment->amount)),
                discountAmount: @json((string) old('discount_amount', $payment->discount_amount ?? 0)),
                preview: null,

                init() {
                    this.updatePreview();
                },

                setScope(newScope) {
                    this.scope = newScope;
                    this.updatePreview();
                },

                filteredOwners() {
                    const q = this.ownerQuery.trim().toLowerCase();
                    if (!q) return this.owners;
                    return this.owners.filter(o => o.name.toLowerCase().includes(q) || o.mobile.toLowerCase().includes(q));
                },

                filteredVehicles() {
                    const q = this.vehicleQuery.trim().toLowerCase();
                    if (!q) return this.vehicles;
                    return this.vehicles.filter(v =>
                        v.code.toLowerCase().includes(q) || v.number.toLowerCase().includes(q) || v.owner_name.toLowerCase().includes(q)
                    );
                },

                settledTotal() {
                    return Math.max(0, Number(this.amount || 0)) + Math.max(0, Number(this.discountAmount || 0));
                },

                fmt(v) {
                    return Number(v || 0).toFixed(2);
                },

                async updatePreview() {
                    const params = new URLSearchParams();
                    if (this.scope === 'owner') {
                        if (!this.ownerId) {
                            this.preview = null;
                            return;
                        }
                        params.set('owner_id', this.ownerId);
                    } else {
                        if (!this.vehicleId) {
                            this.preview = null;
                            return;
                        }
                        params.set('vehicle_id', this.vehicleId);
                    }
                    params.set('amount', String(Math.max(0, Number(this.amount || 0))));
                    params.set('discount_amount', String(Math.max(0, Number(this.discountAmount || 0))));

                    const res = await fetch(`{{ route('ajax.payments.preview') }}?${params.toString()}`);
                    if (res.ok) {
                        this.preview = await res.json();
                    }
                },
            };
        }
    </script>
</x-app-layout>
