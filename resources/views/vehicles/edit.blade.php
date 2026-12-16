<x-app-layout title="Edit Vehicle" headerTitle="Edit Vehicle: {{ $vehicle->code }}">
    <div class="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 shadow-sm"
         x-data="vehicleOwnerForm()">
        <form method="POST" action="{{ route('vehicles.update', $vehicle) }}"
              @keydown.enter="if ($event.target.tagName !== 'TEXTAREA' && $event.target.type !== 'submit' && !$event.target.dataset.allowEnter) $event.preventDefault()"
              @keydown.window.f3.prevent="$el.requestSubmit()"
              class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Vehicle Number *</label>
                    <input type="text" name="number" value="{{ old('number', $vehicle->number) }}" required class="w-full rounded-xl border-slate-300 uppercase" />
                    <x-input-error :messages="$errors->get('number')" class="mt-1" />
                    <label class="inline-flex items-center gap-2 mt-1.5 text-xs text-slate-600">
                        <input type="checkbox" name="allow_non_standard_number" value="1" {{ old('allow_non_standard_number') ? 'checked' : '' }} class="rounded border-slate-300 text-blue-600" />
                        Override format warning
                    </label>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Tyre *</label>
                    <select name="tyre" required class="w-full rounded-xl border-slate-300">
                        @foreach ($tyres as $t)
                            <option value="{{ $t }}" {{ (int) old('tyre', $vehicle->tyre) === $t ? 'selected' : '' }}>{{ $t }} Tyre</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Type</label>
                    <input type="text" name="type" value="{{ old('type', $vehicle->type) }}" class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Mobile (10 Digits)</label>
                    <input type="text" name="mobile" value="{{ old('mobile', $vehicle->mobile) }}"
                           inputmode="numeric" pattern="\d{10}" minlength="10" maxlength="10"
                           oninput="this.value=this.value.replace(/\D/g,'').slice(0,10)"
                           title="Enter exactly 10 digits"
                           placeholder="10 digit mobile"
                           class="w-full rounded-xl border-slate-300" />
                    <x-input-error :messages="$errors->get('mobile')" class="mt-1" />
                </div>

                {{-- Searchable Owner Selector + Quick Add Owner --}}
                <div class="relative" @click.away="ownerDropdownOpen = false">
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-sm font-semibold text-slate-700">Fleet Owner (मालिक)</label>
                        <button type="button" @click="openOwnerModal(ownerSearch)"
                                class="text-xs font-bold text-blue-600 hover:underline">+ Add New Owner</button>
                    </div>
                    <input type="hidden" name="owner_id" x-model="selectedOwnerId" />

                    <div class="relative flex items-center">
                        <input type="text"
                               data-allow-enter="1"
                               x-model="ownerSearch"
                               @focus="ownerDropdownOpen = true"
                               @input="ownerDropdownOpen = true; highlightedOwner = 0; if (!ownerSearch.trim()) selectedOwnerId = ''"
                               @keydown.arrow-down.prevent="moveOwnerHighlight(1)"
                               @keydown.arrow-up.prevent="moveOwnerHighlight(-1)"
                               @keydown.enter.prevent="selectHighlightedOwner()"
                               @keydown.escape="ownerDropdownOpen = false"
                               placeholder="Search owner by name or mobile..."
                               autocomplete="off"
                               class="w-full rounded-xl border-slate-300 text-sm pr-14" />
                        <button type="button"
                                x-show="ownerSearch.length > 0 || selectedOwnerId"
                                @click="clearOwner()"
                                title="Clear Owner"
                                class="absolute right-7 text-slate-400 hover:text-slate-700 px-1.5 text-xs font-bold">✕</button>
                        <button type="button"
                                @click="ownerDropdownOpen = !ownerDropdownOpen"
                                title="Show all owners"
                                class="absolute right-2 text-slate-500 hover:text-navy-800 px-1 text-xs font-bold">▾</button>
                    </div>
                    <x-input-error :messages="$errors->get('owner_id')" class="mt-1" />

                    <div x-show="ownerDropdownOpen"
                         x-transition
                         class="absolute left-0 right-0 z-30 mt-1 bg-white rounded-xl border border-slate-300 shadow-xl max-h-60 overflow-y-auto divide-y divide-slate-100"
                         style="display: none;">
                        <template x-for="(o, idx) in filteredOwners" :key="o.id">
                            <button type="button"
                                    @click="selectOwner(o)"
                                    :class="idx === highlightedOwner ? 'bg-blue-50' : 'hover:bg-slate-50'"
                                    class="w-full text-left px-3 py-2 text-xs flex items-center justify-between">
                                <div>
                                    <div class="font-bold text-navy-800" x-text="o.name"></div>
                                    <div class="text-slate-500" x-text="o.mobile || 'No mobile'"></div>
                                </div>
                                <span class="text-blue-600 font-bold">Select →</span>
                            </button>
                        </template>
                        <div x-show="filteredOwners.length === 0" class="p-3 text-center text-xs text-slate-500 space-y-2">
                            <div>No owner found matching "<span class="font-bold" x-text="ownerSearch"></span>".</div>
                            <button type="button" @click="openOwnerModal(ownerSearch)"
                                    class="px-3 py-1.5 rounded-lg bg-blue-600 text-white font-bold text-xs">
                                + Add "<span x-text="ownerSearch.trim()"></span>"
                            </button>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Driver Name</label>
                    <input type="text" name="driver_name" value="{{ old('driver_name', $vehicle->driver_name) }}" class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Credit Limit (₹)</label>
                    <input type="number" step="0.01" min="0" name="credit_limit" value="{{ old('credit_limit', $vehicle->credit_limit) }}" class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Opening Balance (₹)</label>
                    <input type="number" step="0.01" min="0" name="opening_balance" value="{{ old('opening_balance', $vehicle->opening_balance) }}" class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Status</label>
                    <select name="status" class="w-full rounded-xl border-slate-300">
                        <option value="active" {{ old('status', $vehicle->status->value) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="blocked" {{ old('status', $vehicle->status->value) === 'blocked' ? 'selected' : '' }}>Blocked</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Address / Village</label>
                    <input type="text" name="address" value="{{ old('address', $vehicle->address) }}" class="w-full rounded-xl border-slate-300" />
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Note</label>
                    <textarea name="note" rows="2" class="w-full rounded-xl border-slate-300">{{ old('note', $vehicle->note) }}</textarea>
                </div>
            </div>

            {{-- Prepaid Trip Contract Section --}}
            <div class="rounded-2xl border border-blue-200 bg-blue-50/70 p-4 space-y-3"
                 x-data="{ billingMode: '{{ old('billing_mode', $vehicle->billing_mode ?? 'standard') }}' }">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-navy-800">Billing Plan / Contract (बिलिंग / ट्रिप पैकेज)</h3>
                        <p class="text-xs text-slate-600">Used Trips: <strong>{{ $vehicle->prepaid_trips_used }}</strong> &bull; Remaining: <strong>{{ $vehicle->prepaidTripsRemaining() }}</strong></p>
                    </div>
                    <select name="billing_mode" x-model="billingMode" class="rounded-xl border-slate-300 text-sm font-semibold">
                        <option value="standard">Standard (24h First / Second Rate)</option>
                        <option value="prepaid_trips">Prepaid Trips Contract (जैसे 500 ट्रिप)</option>
                    </select>
                </div>

                <div x-show="billingMode === 'prepaid_trips'" class="grid grid-cols-1 md:grid-cols-4 gap-3 pt-2 border-t border-blue-200" style="display: none;">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Total Trips (कुल ट्रिप) *</label>
                        <input type="number" name="prepaid_trips_total" value="{{ old('prepaid_trips_total', $vehicle->prepaid_trips_total) }}" min="0" class="w-full rounded-xl border-slate-300 text-sm font-bold" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Contract Amount (₹)</label>
                        <input type="number" step="0.01" name="prepaid_contract_amount" value="{{ old('prepaid_contract_amount', $vehicle->prepaid_contract_amount) }}" class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Amount Paid (₹)</label>
                        <input type="number" step="0.01" name="prepaid_contract_paid" value="{{ old('prepaid_contract_paid', $vehicle->prepaid_contract_paid) }}" class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Valid Until</label>
                        <input type="date" name="prepaid_valid_until" value="{{ old('prepaid_valid_until', $vehicle->prepaid_valid_until?->toDateString()) }}" class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                    <div class="md:col-span-4">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Contract Note</label>
                        <input type="text" name="prepaid_notes" value="{{ old('prepaid_notes', $vehicle->prepaid_notes) }}" class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('vehicles.show', $vehicle) }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">{{ __('app.cancel') }}</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow">Update Vehicle (F3)</button>
            </div>
        </form>

        @include('partials.quick-owner-modal')
    </div>

    <script>
        function vehicleOwnerForm() {
            const initialOwners = @json($owners);
            const initialOwnerId = @json((string) old('owner_id', $vehicle->owner_id ?? ''));
            const matched = initialOwners.find(o => String(o.id) === initialOwnerId);

            return {
                owners: initialOwners,
                selectedOwnerId: initialOwnerId,
                ownerSearch: matched ? (matched.mobile ? `${matched.name} (${matched.mobile})` : matched.name) : '',
                ownerDropdownOpen: false,
                highlightedOwner: 0,
                ownerModalOpen: false,
                savingOwner: false,
                ownerError: '',
                newOwner: { name: '', mobile: '', credit_limit: '', opening_balance: '0', address: '' },
                get filteredOwners() {
                    const q = this.ownerSearch.trim().toLowerCase();
                    if (!q || (this.selectedOwnerId && this.owners.some(o => String(o.id) === String(this.selectedOwnerId) && q.startsWith(o.name.toLowerCase())))) {
                        return this.owners;
                    }
                    return this.owners.filter(o =>
                        (o.name || '').toLowerCase().includes(q) ||
                        (o.mobile || '').toLowerCase().includes(q)
                    );
                },
                selectOwner(o) {
                    this.selectedOwnerId = String(o.id);
                    this.ownerSearch = o.mobile ? `${o.name} (${o.mobile})` : o.name;
                    this.ownerDropdownOpen = false;
                },
                clearOwner() {
                    this.selectedOwnerId = '';
                    this.ownerSearch = '';
                    this.ownerDropdownOpen = false;
                },
                moveOwnerHighlight(step) {
                    const list = this.filteredOwners;
                    if (!this.ownerDropdownOpen || list.length === 0) return;
                    this.highlightedOwner = (this.highlightedOwner + step + list.length) % list.length;
                },
                selectHighlightedOwner() {
                    const list = this.filteredOwners;
                    if (this.ownerDropdownOpen && list[this.highlightedOwner]) {
                        this.selectOwner(list[this.highlightedOwner]);
                    }
                },
                openOwnerModal(prefillName = '') {
                    this.ownerDropdownOpen = false;
                    this.ownerError = '';
                    this.newOwner = {
                        name: this.selectedOwnerId ? '' : String(prefillName || '').trim(),
                        mobile: '',
                        credit_limit: '',
                        opening_balance: '0',
                        address: '',
                    };
                    this.ownerModalOpen = true;
                },
                async saveQuickOwner() {
                    this.ownerError = '';
                    if (!this.newOwner.name.trim()) {
                        this.ownerError = 'Owner name is required.';
                        return;
                    }
                    if (this.newOwner.mobile && !/^\d{10}$/.test(this.newOwner.mobile)) {
                        this.ownerError = 'Mobile number must be exactly 10 digits.';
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
                            body: JSON.stringify({
                                ...this.newOwner,
                                credit_limit: this.newOwner.credit_limit === '' ? null : this.newOwner.credit_limit,
                                opening_balance: this.newOwner.opening_balance === '' ? 0 : this.newOwner.opening_balance,
                            }),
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
                        this.selectOwner(data.owner);
                        this.ownerModalOpen = false;
                    } finally {
                        this.savingOwner = false;
                    }
                }
            };
        }
    </script>
</x-app-layout>
