<x-app-layout title="Add Vehicle" headerTitle="Register New Vehicle / नई गाड़ी जोड़ें">
    <div class="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 shadow-sm"
         x-data="vehicleOwnerForm(@json($owners), @json((string) old('owner_id', '')))">
        <form method="POST" action="{{ route('vehicles.store') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Vehicle Number *</label>
                    <input type="text" name="number" value="{{ old('number') }}" required placeholder="BR01AB1234"
                           class="w-full rounded-xl border-slate-300 uppercase" />
                    <x-input-error :messages="$errors->get('number')" class="mt-1" />
                    <label class="inline-flex items-center gap-2 mt-1.5 text-xs text-slate-600">
                        <input type="checkbox" name="allow_non_standard_number" value="1" {{ old('allow_non_standard_number') ? 'checked' : '' }} class="rounded border-slate-300 text-blue-600" />
                        Override standard Indian format warning
                    </label>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Tyre (चक्का) *</label>
                    <select name="tyre" required class="w-full rounded-xl border-slate-300">
                        @foreach ($tyres as $t)
                            <option value="{{ $t }}" {{ (int) old('tyre', 10) === $t ? 'selected' : '' }}>{{ $t }} Tyre</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Vehicle Type (e.g. 10T, Hyva)</label>
                    <input type="text" name="type" value="{{ old('type') }}" class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Mobile (10 Digits)</label>
                    <input type="text" name="mobile" value="{{ old('mobile') }}" maxlength="10" class="w-full rounded-xl border-slate-300" />
                    <x-input-error :messages="$errors->get('mobile')" class="mt-1" />
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-sm font-semibold text-slate-700">Fleet Owner (मालिक)</label>
                        <button type="button" @click="openOwnerModal()"
                                class="text-xs font-bold text-blue-600 hover:underline">+ Add New Owner</button>
                    </div>
                    <select name="owner_id" x-model="selectedOwnerId" class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="">-- Select Owner (Optional) --</option>
                        <template x-for="o in owners" :key="o.id">
                            <option :value="String(o.id)" x-text="o.mobile ? `${o.name} (${o.mobile})` : o.name"></option>
                        </template>
                    </select>
                    <x-input-error :messages="$errors->get('owner_id')" class="mt-1" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Driver Name (ड्राइवर)</label>
                    <input type="text" name="driver_name" value="{{ old('driver_name') }}" class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Credit Limit (₹, Optional)</label>
                    <input type="number" step="0.01" name="credit_limit" value="{{ old('credit_limit') }}" class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Opening Khata Balance (₹)</label>
                    <input type="number" step="0.01" name="opening_balance" value="{{ old('opening_balance', 0) }}" class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Status *</label>
                    <select name="status" class="w-full rounded-xl border-slate-300">
                        <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="blocked" {{ old('status') === 'blocked' ? 'selected' : '' }}>Blocked</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Address / Village</label>
                    <input type="text" name="address" value="{{ old('address') }}" class="w-full rounded-xl border-slate-300" />
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Note</label>
                    <textarea name="note" rows="2" class="w-full rounded-xl border-slate-300">{{ old('note') }}</textarea>
                </div>
            </div>

            {{-- Prepaid Trip Contract Section --}}
            <div class="rounded-2xl border border-blue-200 bg-blue-50/70 p-4 space-y-3"
                 x-data="{ billingMode: '{{ old('billing_mode', 'standard') }}' }">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-navy-800">Billing Plan / Contract (बिलिंग / ट्रिप पैकेज)</h3>
                        <p class="text-xs text-slate-600">Select Prepaid Contract if party already paid/agreed for bulk trips (e.g. 500 trips).</p>
                    </div>
                    <select name="billing_mode" x-model="billingMode" class="rounded-xl border-slate-300 text-sm font-semibold">
                        <option value="standard">Standard (24h First / Second Rate)</option>
                        <option value="prepaid_trips">Prepaid Trips Contract (जैसे 500 ट्रिप)</option>
                    </select>
                </div>

                <div x-show="billingMode === 'prepaid_trips'" class="grid grid-cols-1 md:grid-cols-4 gap-3 pt-2 border-t border-blue-200" style="display: none;">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Total Trips (कुल ट्रिप) *</label>
                        <input type="number" name="prepaid_trips_total" value="{{ old('prepaid_trips_total', 500) }}" min="0" class="w-full rounded-xl border-slate-300 text-sm font-bold" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Contract Amount (₹)</label>
                        <input type="number" step="0.01" name="prepaid_contract_amount" value="{{ old('prepaid_contract_amount') }}" class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Amount Paid (₹)</label>
                        <input type="number" step="0.01" name="prepaid_contract_paid" value="{{ old('prepaid_contract_paid') }}" class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Valid Until (Optional)</label>
                        <input type="date" name="prepaid_valid_until" value="{{ old('prepaid_valid_until') }}" class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                    <div class="md:col-span-4">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Contract Note</label>
                        <input type="text" name="prepaid_notes" value="{{ old('prepaid_notes') }}" placeholder="e.g. 500 trips package finalized & paid" class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('vehicles.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">{{ __('app.cancel') }}</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow">Save Vehicle</button>
            </div>
        </form>

        @include('partials.quick-owner-modal')
    </div>

    <script>
        function vehicleOwnerForm(initialOwners, initialOwnerId) {
            return {
                owners: initialOwners,
                selectedOwnerId: initialOwnerId,
                ownerModalOpen: false,
                savingOwner: false,
                ownerError: '',
                newOwner: { name: '', mobile: '', address: '' },
                openOwnerModal() {
                    this.ownerError = '';
                    this.newOwner = { name: '', mobile: '', address: '' };
                    this.ownerModalOpen = true;
                },
                async saveQuickOwner() {
                    this.ownerError = '';
                    if (!this.newOwner.name.trim()) {
                        this.ownerError = 'Owner name is required.';
                        return;
                    }
                    this.savingOwner = true;
                    try {
                        const res = await fetch('{{ route('ajax.owners.quick-store') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify(this.newOwner),
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            this.ownerError = data.message || Object.values(data.errors || {}).flat().join(' ') || 'Could not save owner.';
                            return;
                        }
                        if (!this.owners.some(o => Number(o.id) === Number(data.owner.id))) {
                            this.owners.push(data.owner);
                            this.owners.sort((a, b) => a.name.localeCompare(b.name));
                        }
                        this.selectedOwnerId = String(data.owner.id);
                        this.ownerModalOpen = false;
                    } finally {
                        this.savingOwner = false;
                    }
                }
            };
        }
    </script>
</x-app-layout>
