<x-app-layout title="Record Credit Payment" headerTitle="Credit Payment जमा करें (Owner / Vehicle FIFO)">
    @php
        $initialScope = old('owner_id') && ! old('vehicle_id')
            ? 'owner'
            : ($selectedOwnerId && ! $selectedVehicleId ? 'owner' : 'vehicle');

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
         x-data="paymentCreateForm()">
        <form method="POST" action="{{ route('payments.store') }}"
              @keydown.enter="if ($event.target.tagName !== 'TEXTAREA' && $event.target.type !== 'submit' && $event.target.type !== 'button') $event.preventDefault()"
              @keydown.window.f3.prevent="$el.requestSubmit()"
              class="space-y-5">
            @csrf

            {{-- Scope Selector: By Fleet Owner vs By Single Vehicle --}}
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Payment Type / भुगतान प्रकार *</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <button type="button"
                            @click="setScope('owner')"
                            :class="scope === 'owner' ? 'border-navy-800 bg-navy-800 text-white shadow-sm' : 'border-slate-300 bg-slate-50 text-slate-700 hover:bg-slate-100'"
                            class="flex items-center justify-between px-4 py-3 rounded-xl border-2 text-left transition">
                        <div>
                            <div class="font-bold text-sm">👤 Pay By Fleet Owner</div>
                            <div class="text-xs opacity-80">एक मालिक की सभी गाड़ियों का एक साथ पेमेंट</div>
                        </div>
                        <span x-show="scope === 'owner'" class="text-xs font-extrabold px-2 py-0.5 rounded bg-white/20">SELECTED</span>
                    </button>

                    <button type="button"
                            @click="setScope('vehicle')"
                            :class="scope === 'vehicle' ? 'border-navy-800 bg-navy-800 text-white shadow-sm' : 'border-slate-300 bg-slate-50 text-slate-700 hover:bg-slate-100'"
                            class="flex items-center justify-between px-4 py-3 rounded-xl border-2 text-left transition">
                        <div>
                            <div class="font-bold text-sm">🚛 Pay By Single Vehicle</div>
                            <div class="text-xs opacity-80">सिर्फ एक गाड़ी नंबर के हिसाब से पेमेंट</div>
                        </div>
                        <span x-show="scope === 'vehicle'" class="text-xs font-extrabold px-2 py-0.5 rounded bg-white/20">SELECTED</span>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Payment Date *</label>
                    <input type="date" name="pay_date" value="{{ old('pay_date', now()->toDateString()) }}" required class="w-full rounded-xl border-slate-300" />
                    <x-input-error :messages="$errors->get('pay_date')" class="mt-1" />
                </div>

                {{-- Owner Picker --}}
                <div x-show="scope === 'owner'" x-cloak>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Fleet Owner *</label>
                    <input type="hidden" name="owner_id" :value="scope === 'owner' ? ownerId : ''" />
                    <div class="space-y-1.5">
                        <input type="text"
                               x-model="ownerQuery"
                               placeholder="Search owner name or mobile..."
                               class="w-full rounded-xl border-slate-300 text-sm" />
                        <select x-model="ownerId"
                                @change="onTargetChange()"
                                :required="scope === 'owner'"
                                class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="">-- Select Fleet Owner --</option>
                            <template x-for="o in filteredOwners()" :key="o.id">
                                <option :value="String(o.id)" x-text="`${o.name}${o.mobile ? ' (' + o.mobile + ')' : ''} — ${o.vehicles_count} Vehicles`"></option>
                            </template>
                        </select>
                    </div>
                    <x-input-error :messages="$errors->get('owner_id')" class="mt-1" />
                </div>

                {{-- Vehicle Picker --}}
                <div x-show="scope === 'vehicle'" x-cloak>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Vehicle *</label>
                    <input type="hidden" name="vehicle_id" :value="scope === 'vehicle' ? vehicleId : ''" />
                    <div class="space-y-1.5">
                        <input type="text"
                               x-model="vehicleQuery"
                               placeholder="Search code, number, or owner..."
                               class="w-full rounded-xl border-slate-300 text-sm" />
                        <select x-model="vehicleId"
                                @change="onTargetChange()"
                                :required="scope === 'vehicle'"
                                class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="">-- Select Vehicle --</option>
                            <template x-for="v in filteredVehicles()" :key="v.id">
                                <option :value="String(v.id)" x-text="`${v.code} — ${v.number} (${v.owner_name})`"></option>
                            </template>
                        </select>
                    </div>
                    <x-input-error :messages="$errors->get('vehicle_id')" class="mt-1" />
                </div>
            </div>

            {{-- Balance Overview Card --}}
            <template x-if="preview">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-600"
                             x-text="scope === 'owner' ? 'Owner Account Balance Summary' : 'Vehicle Account Balance Summary'"></div>
                        <button type="button"
                                x-show="Number(preview.total_remaining) > 0"
                                @click="enableFullSettlement()"
                                :class="fullSettlement ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-emerald-700 border-emerald-500 hover:bg-emerald-50'"
                                class="px-3 py-1.5 rounded-lg border text-xs font-bold transition">
                            ✓ Full Payment Settlement (₹<span x-text="fmt(preview.total_remaining)"></span>)
                        </button>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
                        <div class="rounded-xl bg-white border border-slate-200 p-3">
                            <div class="text-xs text-slate-500">Total Billed (+ Opening)</div>
                            <div class="text-base font-extrabold text-slate-900">₹<span x-text="fmt(preview.total_billed)"></span></div>
                        </div>
                        <div class="rounded-xl bg-white border border-slate-200 p-3">
                            <div class="text-xs text-slate-500">Paid So Far</div>
                            <div class="text-base font-extrabold text-emerald-700">₹<span x-text="fmt(preview.total_paid_so_far)"></span></div>
                        </div>
                        <div class="rounded-xl bg-white border border-red-200 p-3">
                            <div class="text-xs text-red-600 font-semibold">Remaining Due</div>
                            <div class="text-base font-extrabold text-red-700">₹<span x-text="fmt(preview.total_remaining)"></span></div>
                        </div>
                        <div class="rounded-xl bg-white border border-blue-200 p-3">
                            <div class="text-xs text-blue-700 font-semibold">Balance After Payment</div>
                            <div class="text-base font-extrabold"
                                 :class="Number(preview.remaining_after_payment) > 0 ? 'text-amber-700' : 'text-emerald-700'">
                                ₹<span x-text="fmt(preview.remaining_after_payment)"></span>
                            </div>
                        </div>
                    </div>

                    {{-- Owner Fleet Breakdown --}}
                    <template x-if="scope === 'owner' && preview.vehicle_breakdown && preview.vehicle_breakdown.length > 0">
                        <div class="pt-1">
                            <div class="text-xs font-bold text-slate-600 mb-1.5">Vehicles Under Owner (<span x-text="preview.vehicle_breakdown.length"></span>):</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                                <template x-for="vb in preview.vehicle_breakdown" :key="vb.id">
                                    <div class="flex items-center justify-between rounded-lg bg-white border border-slate-200 px-3 py-1.5 text-xs">
                                        <div>
                                            <span class="font-bold text-navy-800" x-text="vb.code"></span>
                                            <span class="text-slate-600" x-text="vb.number"></span>
                                            <span class="text-slate-400" x-text="`(${vb.open_do_count} DOs)`"></span>
                                        </div>
                                        <span class="font-bold"
                                              :class="Number(vb.outstanding) > 0 ? 'text-red-600' : 'text-emerald-700'"
                                              x-text="`₹${fmt(vb.outstanding)}`"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            {{-- Amount, Full Payment Checkbox & Discount --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Amount Paid (₹) *</label>
                    <input type="number" step="0.01" min="0" name="amount"
                           x-model="amount"
                           @input="onAmountInput()"
                           required
                           class="w-full rounded-xl border-slate-300 font-bold text-lg text-emerald-800" />
                    <x-input-error :messages="$errors->get('amount')" class="mt-1" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Discount / Rebate (₹)</label>
                    <input type="number" step="0.01" min="0" name="discount_amount"
                           x-model="discountAmount"
                           @input="onDiscountInput()"
                           placeholder="0.00"
                           class="w-full rounded-xl border-slate-300 font-bold text-amber-800" />
                    <p class="text-[11px] text-slate-500 mt-1">Waived at settlement; not added to Cash Book.</p>
                    <x-input-error :messages="$errors->get('discount_amount')" class="mt-1" />
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-1.5">
                    <label class="flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                        <input type="checkbox"
                               x-model="fullSettlement"
                               @change="if (fullSettlement) recalcFullSettlement()"
                               class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                        <span>Full Payment Settlement</span>
                    </label>
                    <div class="text-xs text-slate-600">
                        Total Settled: <strong class="text-navy-800">₹<span x-text="fmt(settledTotal())"></span></strong>
                    </div>
                    <div class="text-[11px] text-slate-500" x-show="fullSettlement">
                        Auto-calculates Paid = Remaining Due &minus; Discount
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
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
            <template x-if="preview && settledTotal() > 0">
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm space-y-2">
                    <div class="font-bold text-emerald-900">
                        Live FIFO Allocation Preview (Open DOs Total: ₹<span x-text="fmt(preview.total_outstanding)"></span> | Settling: ₹<span x-text="fmt(settledTotal())"></span>)
                    </div>
                    <template x-for="item in preview.allocations" :key="item.do_id">
                        <div class="flex justify-between text-xs text-slate-800 border-b border-emerald-200/70 pb-1">
                            <span x-text="`${item.do_no} (${item.do_date})${item.vehicle ? ' — ' + item.vehicle : ''} — Due ₹${fmt(item.outstanding)}`"></span>
                            <strong x-text="`→ ₹${fmt(item.allocated)}`"></strong>
                        </div>
                    </template>
                    <template x-if="preview.allocations.length === 0">
                        <div class="text-xs text-slate-600">No open credit DOs pending; amount will settle opening balance or remain as advance.</div>
                    </template>
                    <template x-if="Number(preview.unallocated) > 0">
                        <div class="text-xs font-bold text-amber-800">
                            ⚠ Unallocated / Advance Balance: ₹<span x-text="fmt(preview.unallocated)"></span> (auto-applies to next credit DO)
                        </div>
                    </template>
                </div>
            </template>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('payments.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">{{ __('app.cancel') }}</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow">Save Payment &amp; Print Receipt (F3)</button>
            </div>
        </form>
    </div>

    <script>
        function paymentCreateForm() {
            const owners = @json($ownersPayload);
            const vehicles = @json($vehiclesPayload);
            let timer = null;

            return {
                scope: @json($initialScope),
                owners,
                vehicles,
                ownerId: @json((string) old('owner_id', $selectedOwnerId ?? '')),
                vehicleId: @json((string) old('vehicle_id', $selectedVehicleId ?? '')),
                ownerQuery: '',
                vehicleQuery: '',
                amount: @json((string) old('amount', '')),
                discountAmount: @json((string) old('discount_amount', '0')),
                fullSettlement: false,
                preview: null,

                init() {
                    if ((this.scope === 'owner' && this.ownerId) || (this.scope === 'vehicle' && this.vehicleId)) {
                        this.updatePreview();
                    }
                },

                setScope(newScope) {
                    this.scope = newScope;
                    this.preview = null;
                    this.fullSettlement = false;
                    this.updatePreview();
                },

                filteredOwners() {
                    const q = this.ownerQuery.trim().toLowerCase();
                    if (!q) return this.owners;
                    return this.owners.filter(o =>
                        o.name.toLowerCase().includes(q) || o.mobile.toLowerCase().includes(q)
                    );
                },

                filteredVehicles() {
                    const q = this.vehicleQuery.trim().toLowerCase();
                    if (!q) return this.vehicles;
                    return this.vehicles.filter(v =>
                        v.code.toLowerCase().includes(q) ||
                        v.number.toLowerCase().includes(q) ||
                        v.owner_name.toLowerCase().includes(q)
                    );
                },

                onTargetChange() {
                    this.fullSettlement = false;
                    this.updatePreview();
                },

                enableFullSettlement() {
                    this.fullSettlement = true;
                    this.recalcFullSettlement();
                },

                recalcFullSettlement() {
                    if (!this.preview) return;
                    const rem = Math.max(0, Number(this.preview.total_remaining || 0));
                    const disc = Math.max(0, Number(this.discountAmount || 0));
                    this.amount = Math.max(0, rem - disc).toFixed(2);
                    this.schedulePreview();
                },

                onDiscountInput() {
                    if (this.fullSettlement && this.preview) {
                        this.recalcFullSettlement();
                    } else {
                        this.schedulePreview();
                    }
                },

                onAmountInput() {
                    if (this.fullSettlement && this.preview) {
                        const expected = Math.max(0, Number(this.preview.total_remaining || 0) - Number(this.discountAmount || 0));
                        if (Math.abs(Number(this.amount || 0) - expected) > 0.01) {
                            this.fullSettlement = false;
                        }
                    }
                    this.schedulePreview();
                },

                schedulePreview() {
                    clearTimeout(timer);
                    timer = setTimeout(() => this.updatePreview(), 220);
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
