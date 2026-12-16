<x-app-layout title="New Delivery Order" headerTitle="New DO / नया डिलीवरी ऑर्डर">
    @php($canOverride = auth()->user()->can('do.override_amount'))
    <div class="max-w-4xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 shadow-sm"
         x-data="doCreateForm()">
        <form x-ref="doForm"
              method="POST"
              action="{{ route('dos.store') }}"
              @keydown.enter="handleFormEnter($event)"
              @keydown.window.f3.prevent="triggerSave()"
              @submit="onFormSubmit($event)"
              class="space-y-5">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}" />
            <input type="hidden" name="vehicle_id" x-model="selectedId" />
            <input type="hidden" name="owner_id" x-model="selectedOwnerId" />

            {{-- Single Unified Vehicle Search & Selection --}}
            <div class="relative" @click.away="dropdownOpen = false">
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-sm font-semibold text-slate-700">
                        Vehicle Number / Search (गाड़ी नंबर या कोड चुनें) *
                    </label>
                    <button type="button" @click="openVehicleModal(search)"
                            class="text-xs font-bold text-blue-600 hover:underline">+ Quick Add New Vehicle</button>
                </div>

                {{-- Search Input (shown when no vehicle locked, or user clicks Change) --}}
                <div x-show="!selectedId || changingVehicle" class="relative flex items-center">
                    <input x-ref="vehicleSearchInput"
                           type="text"
                           data-allow-enter="1"
                           x-model="search"
                           @input.debounce.150ms="onSearchInput()"
                           @focus="dropdownOpen = true"
                           @keydown.arrow-down.prevent="moveHighlight(1)"
                           @keydown.arrow-up.prevent="moveHighlight(-1)"
                           @keydown.enter.prevent="selectHighlighted()"
                           @keydown.escape="dropdownOpen = false"
                           placeholder="Type vehicle no e.g. BR01AB1234, PK0, owner..."
                           autocomplete="off"
                           class="w-full rounded-xl border-slate-300 text-sm pr-16 uppercase focus:border-blue-600 focus:ring-blue-600" />
                    <button type="button"
                            x-show="search.length > 0"
                            @click="clearSearch()"
                            title="Clear"
                            class="absolute right-8 text-slate-400 hover:text-slate-700 px-1.5 text-xs font-bold">
                        ✕
                    </button>
                    <button type="button"
                            @click="dropdownOpen = !dropdownOpen; remoteResults = null"
                            title="Show all vehicles"
                            class="absolute right-2 text-slate-500 hover:text-navy-800 px-1.5 text-xs font-bold">
                        ▾
                    </button>
                </div>

                {{-- Selected Vehicle Pill (replaces dual dropdown so you never select twice) --}}
                <template x-if="selectedId && !changingVehicle">
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-300 bg-emerald-50/70 px-4 py-3">
                        <div class="text-sm">
                            <span class="px-2 py-0.5 rounded bg-navy-800 text-white text-xs font-bold mr-2" x-text="selectedVehicleObj?.code || ''"></span>
                            <strong class="text-navy-900" x-text="selectedVehicleObj?.number || search"></strong>
                            <span class="text-xs text-slate-600 ml-2" x-text="selectedVehicleObj ? `${selectedVehicleObj.tyre} Tyre` : ''"></span>
                            <span class="text-xs text-slate-700 ml-2"
                                  x-text="`• Owner: ${vehicleInfo?.owner_name || selectedVehicleObj?.owner_name || 'Unassigned'}`"></span>
                        </div>
                        <button type="button" @click="startChangeVehicle()"
                                class="px-3 py-1 rounded-lg border border-slate-300 bg-white text-xs font-bold text-slate-700 hover:bg-slate-100">
                            Change Vehicle
                        </button>
                    </div>
                </template>

                <p x-show="vehicleSelectError" x-text="vehicleSelectError"
                   class="text-xs font-bold text-red-600 mt-1" style="display: none;"></p>
                <x-input-error :messages="$errors->get('vehicle_id')" class="mt-1" />

                {{-- Auto-shown Matching Vehicles List --}}
                <div x-show="dropdownOpen && (!selectedId || changingVehicle)"
                     x-transition
                     class="absolute left-0 right-0 z-30 mt-1.5 bg-white rounded-xl border border-slate-300 shadow-xl max-h-72 overflow-y-auto divide-y divide-slate-100"
                     style="display: none;">
                    <div class="px-3 py-1.5 bg-slate-50 text-[11px] font-semibold text-slate-500 flex justify-between sticky top-0">
                        <span>Matching Vehicles (<span x-text="filteredVehicles.length"></span>)</span>
                        <span x-show="loadingSearch">Searching...</span>
                    </div>
                    <template x-for="(v, idx) in filteredVehicles" :key="v.id">
                        <button type="button"
                                @click="selectVehicle(v)"
                                :class="idx === highlightedIndex ? 'bg-blue-50' : 'hover:bg-slate-50'"
                                class="w-full text-left px-3 py-2.5 transition flex items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-sm text-navy-800">
                                    <span x-text="v.code"></span> &mdash; <span x-text="v.number"></span>
                                </div>
                                <div class="text-xs text-slate-600">
                                    <span x-text="`${v.tyre} Tyre`"></span>
                                    <span x-show="v.type" x-text="`(${v.type})`"></span>
                                    &bull; Owner: <span class="font-semibold text-navy-800" x-text="v.owner_name || 'No Owner'"></span>
                                    <span x-show="v.mobile" x-text="` • ${v.mobile}`"></span>
                                </div>
                            </div>
                            <span class="text-xs font-bold text-blue-600 shrink-0">Select →</span>
                        </button>
                    </template>
                    <div x-show="filteredVehicles.length === 0 && !loadingSearch" class="px-4 py-4 text-center text-xs text-slate-500 space-y-2">
                        <div>No matching active vehicle found for "<span class="font-bold" x-text="search.trim().toUpperCase()"></span>".</div>
                        <button type="button"
                                @click="openVehicleModal(search)"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-blue-600 text-white font-bold text-xs hover:bg-blue-700">
                            + Quick Register Vehicle "<span x-text="search.trim().toUpperCase().replace(/[\s-]+/g, '')"></span>"
                        </button>
                    </div>
                </div>
            </div>

            {{-- Live Vehicle & Locked Owner Snapshot, Trip & 24h Rotation / Prepaid Contract Follow-up --}}
            <template x-if="vehicleInfo && previewMeta">
                <div class="rounded-xl border p-4 space-y-3 text-sm"
                     :class="previewMeta.prepaid_exhausted || ownerCreditBlocked ? 'border-red-400 bg-red-50' : (previewMeta.is_prepaid ? 'border-emerald-300 bg-emerald-50' : 'border-blue-200 bg-blue-50')">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="font-bold" :class="previewMeta.prepaid_exhausted ? 'text-red-800' : 'text-navy-800'" x-text="hint"></div>
                        <div class="flex flex-wrap gap-1.5 text-xs">
                            <span class="px-2.5 py-1 rounded-full bg-navy-800 text-white font-bold"
                                  x-text="`Trip #${previewMeta.trip_no}`"></span>
                            <template x-if="previewMeta.is_prepaid">
                                <span class="px-2.5 py-1 rounded-full font-bold"
                                      :class="previewMeta.prepaid_exhausted ? 'bg-red-600 text-white' : 'bg-emerald-700 text-white'"
                                      x-text="`Prepaid: ${previewMeta.prepaid_used}/${previewMeta.prepaid_total} (${previewMeta.prepaid_remaining} left)`"></span>
                            </template>
                            <template x-if="!previewMeta.is_prepaid">
                                <span class="px-2.5 py-1 rounded-full bg-blue-600 text-white font-bold"
                                      x-text="`${previewMeta.trip_label} (Rotation #${previewMeta.rotation_no})`"></span>
                            </template>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs text-slate-700 bg-white/85 rounded-lg p-2.5 border border-slate-200">
                        <div>
                            <span class="text-slate-500">Vehicle &amp; Owner (Locked):</span>
                            <strong x-text="`${vehicleInfo.code} | ${vehicleInfo.number} | ${vehicleInfo.tyre}T`"></strong>
                            <div class="font-semibold text-navy-800" x-text="`Owner: ${vehicleInfo.owner_name || '-'}`"></div>
                            <div x-show="vehicleInfo.driver_name || vehicleInfo.mobile"
                                 x-text="`Driver: ${vehicleInfo.driver_name || '-'} ${vehicleInfo.mobile ? '(' + vehicleInfo.mobile + ')' : ''}`"></div>
                        </div>
                        <div>
                            <span class="text-slate-500">Trip Timing:</span>
                            <div>
                                <strong x-text="previewMeta.hours_since_last_do !== null ? `${previewMeta.hours_since_last_do} hrs since last trip` : 'First trip of vehicle'"></strong>
                            </div>
                            <div x-show="!previewMeta.is_prepaid" x-text="`${previewMeta.rotation_hours}h Window till: ${previewMeta.rotation_expires_at}`"></div>
                            <div x-show="previewMeta.is_prepaid && previewMeta.prepaid_valid_until" x-text="`Contract valid till: ${previewMeta.prepaid_valid_until}`"></div>
                        </div>
                        <div>
                            <template x-if="previewMeta.is_prepaid">
                                <div>
                                    <span class="text-slate-500">Prepaid Trips Remaining:</span>
                                    <div class="text-base font-extrabold" :class="previewMeta.prepaid_remaining > 0 ? 'text-emerald-700' : 'text-red-600'"
                                         x-text="`${previewMeta.prepaid_remaining} of ${previewMeta.prepaid_total}`"></div>
                                </div>
                            </template>
                            <template x-if="!previewMeta.is_prepaid">
                                <div>
                                    <span class="text-slate-500">Vehicle Khata Due:</span>
                                    <div class="text-base font-extrabold text-red-600" x-text="`₹${Number(vehicleInfo.outstanding).toFixed(2)}`"></div>
                                    <div x-show="vehicleInfo.owner_outstanding !== null" class="text-[11px] text-slate-600">
                                        Owner Due: <strong x-text="`₹${Number(vehicleInfo.owner_outstanding).toFixed(2)}`"></strong>
                                        <span x-show="vehicleInfo.owner_credit_limit" x-text="` / Limit ₹${Number(vehicleInfo.owner_credit_limit).toFixed(0)}`"></span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <template x-if="previewMeta.prepaid_exhausted">
                        <div class="text-xs font-bold text-red-700">
                            ⛔ Cannot issue DO: Prepaid trips exhausted or expired. Add/renew trips on Vehicle Profile first.
                        </div>
                    </template>

                    <template x-if="ownerCreditBlocked">
                        <div class="p-2.5 rounded-lg bg-red-100 border border-red-300 text-xs font-extrabold text-red-800">
                            ⛔ BLOCKED: Owner credit limit (₹<span x-text="Number(vehicleInfo.owner_credit_limit).toFixed(2)"></span>) exceeded!
                            Current Owner Due: ₹<span x-text="Number(vehicleInfo.owner_outstanding).toFixed(2)"></span> + New Credit: ₹<span x-text="creditBalance.toFixed(2)"></span>.
                            Pay full Cash/Online or clear previous dues first.
                        </div>
                    </template>

                    <template x-if="vehicleInfo.credit_limit && creditBalance > 0 && (Number(vehicleInfo.outstanding) + creditBalance) > Number(vehicleInfo.credit_limit)">
                        <div class="text-xs font-bold text-amber-800">
                            ⚠ Warning: Credit portion (₹<span x-text="creditBalance.toFixed(2)"></span>) exceeds vehicle credit limit (₹<span x-text="Number(vehicleInfo.credit_limit).toFixed(2)"></span>).
                        </div>
                    </template>

                    {{-- Recent Trips & Rotation History --}}
                    <template x-if="previewMeta.recent_trips && previewMeta.recent_trips.length > 0">
                        <div class="pt-1">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                                Recent Trips / Rotation History (पिछली ट्रिप्स एवं समय अंतराल)
                            </div>
                            <div class="overflow-x-auto rounded-lg border border-blue-200 bg-white">
                                <table class="min-w-full text-xs divide-y divide-slate-200">
                                    <thead class="bg-slate-50 text-slate-600">
                                        <tr>
                                            <th class="px-2.5 py-1.5 text-left">Trip</th>
                                            <th class="px-2.5 py-1.5 text-left">DO No</th>
                                            <th class="px-2.5 py-1.5 text-left">Date &amp; Time</th>
                                            <th class="px-2.5 py-1.5 text-left">Gap</th>
                                            <th class="px-2.5 py-1.5 text-left">Material</th>
                                            <th class="px-2.5 py-1.5 text-right">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <template x-for="t in previewMeta.recent_trips" :key="t.id">
                                            <tr>
                                                <td class="px-2.5 py-1.5 font-bold text-navy-800" x-text="`#${t.trip_no} (R${t.rotation_no})`"></td>
                                                <td class="px-2.5 py-1.5 font-semibold text-blue-700" x-text="t.do_no"></td>
                                                <td class="px-2.5 py-1.5" x-text="`${t.do_date} ${t.do_time}`"></td>
                                                <td class="px-2.5 py-1.5 text-slate-600" x-text="t.hours_since_last_do !== null ? `+${t.hours_since_last_do}h` : 'Start'"></td>
                                                <td class="px-2.5 py-1.5" x-text="t.material || '-'"></td>
                                                <td class="px-2.5 py-1.5 text-right font-semibold" x-text="`₹${Number(t.amount).toFixed(0)} (${t.trip_label})`"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">DO Date *</label>
                    <input type="date" name="do_date" x-model="doDate" @change="refreshPreview()" required class="w-full rounded-xl border-slate-300" />
                    <x-input-error :messages="$errors->get('do_date')" class="mt-1" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">DO Time *</label>
                    <input type="time" name="do_time" x-model="doTime" @change="refreshPreview()" required class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Total Amount (कुल राशि ₹) *</label>
                    <input type="number" step="0.01" name="amount" x-model="amount" @input="syncAmountsOnTotalChange()"
                           {{ $canOverride ? '' : 'readonly' }}
                           class="w-full rounded-xl border-slate-300 font-bold {{ $canOverride ? '' : 'bg-slate-100' }}" />
                    <x-input-error :messages="$errors->get('amount')" class="mt-1" />
                </div>
            </div>

            @if ($canOverride)
                <div x-show="Number(amount) !== Number(computedAmount) && computedAmount > 0" style="display: none;">
                    <label class="block text-sm font-semibold text-amber-800 mb-1">Override Reason (राशि बदलने का कारण)</label>
                    <input type="text" name="override_reason" value="{{ old('override_reason') }}" class="w-full rounded-xl border-amber-300 bg-amber-50 text-sm" placeholder="Reason for manual rate change" />
                </div>
            @endif

            {{-- Payment Mode --}}
            <template x-if="previewMeta && previewMeta.is_prepaid">
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-sm font-bold text-emerald-900 flex items-center justify-between">
                    <span>🎫 Prepaid Trips Contract Active — ₹0.00 billed on DO (Pre-paid / Fixed Contract)</span>
                    <input type="hidden" name="payment_mode" value="prepaid" />
                    <input type="hidden" name="cash_amount" value="0" />
                    <input type="hidden" name="online_amount" value="0" />
                    <input type="hidden" name="received_amount" value="0" />
                </div>
            </template>

            <div x-show="!previewMeta || !previewMeta.is_prepaid" class="space-y-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Payment Mode (भुगतान तरीका) *</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <label class="flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl border cursor-pointer font-bold text-xs sm:text-sm text-center"
                               :class="paymentMode === 'cash' ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'">
                            <input type="radio" name="payment_mode" value="cash" x-model="paymentMode" @change="setPaymentPreset('cash')" :disabled="previewMeta && previewMeta.is_prepaid" class="sr-only" />
                            💵 Cash (नकद)
                        </label>
                        <label class="flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl border cursor-pointer font-bold text-xs sm:text-sm text-center"
                               :class="paymentMode === 'online' ? 'bg-blue-600 text-white border-blue-600 shadow-sm' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'">
                            <input type="radio" name="payment_mode" value="online" x-model="paymentMode" @change="setPaymentPreset('online')" :disabled="previewMeta && previewMeta.is_prepaid" class="sr-only" />
                            📱 Online / UPI
                        </label>
                        <label class="flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl border cursor-pointer font-bold text-xs sm:text-sm text-center"
                               :class="paymentMode === 'split' ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'">
                            <input type="radio" name="payment_mode" value="split" x-model="paymentMode" @change="setPaymentPreset('split')" :disabled="previewMeta && previewMeta.is_prepaid" class="sr-only" />
                            🔀 Split (Cash + Online/Credit)
                        </label>
                        <label class="flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl border cursor-pointer font-bold text-xs sm:text-sm text-center"
                               :class="paymentMode === 'credit' ? 'bg-amber-600 text-white border-amber-600 shadow-sm' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'">
                            <input type="radio" name="payment_mode" value="credit" x-model="paymentMode" @change="setPaymentPreset('credit')" :disabled="previewMeta && previewMeta.is_prepaid" class="sr-only" />
                            📒 Full Credit (उधार)
                        </label>
                    </div>
                </div>

                <div x-show="paymentMode !== 'credit'" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                    <div x-show="paymentMode === 'cash' || paymentMode === 'split'">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Cash Paid (नकद प्राप्त ₹)</label>
                        <input type="number" step="0.01" name="cash_amount" x-model="cashAmount" @input="manualPaidTouched = true" :max="amount" min="0"
                               :disabled="previewMeta && previewMeta.is_prepaid"
                               class="w-full rounded-xl border-slate-300 font-bold text-sm bg-white" />
                        <x-input-error :messages="$errors->get('cash_amount')" class="mt-1" />
                    </div>

                    <div x-show="paymentMode === 'online' || paymentMode === 'split'">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Online / UPI Paid (ऑनलाइन ₹)</label>
                        <input type="number" step="0.01" name="online_amount" x-model="onlineAmount" @input="manualPaidTouched = true" :max="amount" min="0"
                               :disabled="previewMeta && previewMeta.is_prepaid"
                               class="w-full rounded-xl border-slate-300 font-bold text-sm bg-white" />
                        <x-input-error :messages="$errors->get('online_amount')" class="mt-1" />
                    </div>

                    <div x-show="paymentMode === 'online' || paymentMode === 'split' || Number(onlineAmount) > 0">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">UTR / UPI Ref (Optional)</label>
                        <input type="text" name="online_reference" value="{{ old('online_reference') }}" placeholder="Txn ID / UPI Ref"
                               :disabled="previewMeta && previewMeta.is_prepaid"
                               class="w-full rounded-xl border-slate-300 text-sm bg-white" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-amber-800 mb-1">Remaining Credit Due (बाकी उधार ₹)</label>
                        <input type="text" readonly :value="creditBalance.toFixed(2)"
                               class="w-full rounded-xl border-amber-300 bg-amber-50 font-extrabold text-sm text-amber-900" />
                    </div>
                </div>

                <input type="hidden" name="received_amount" :value="totalPaid.toFixed(2)" :disabled="previewMeta && previewMeta.is_prepaid" />

                {{-- Live Breakdown Summary --}}
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white border px-3.5 py-2.5 text-xs"
                     :class="splitExceeded ? 'border-red-400 bg-red-50 text-red-700' : 'border-slate-200 text-slate-700'">
                    <div class="flex flex-wrap gap-3">
                        <span>Total: <strong x-text="`₹${Number(amount || 0).toFixed(2)}`"></strong></span>
                        <span>Cash: <strong class="text-emerald-700" x-text="`₹${Number(cashAmount || 0).toFixed(2)}`"></strong></span>
                        <span>Online: <strong class="text-blue-700" x-text="`₹${Number(onlineAmount || 0).toFixed(2)}`"></strong></span>
                        <span>Total Paid: <strong class="text-navy-800" x-text="`₹${totalPaid.toFixed(2)}`"></strong></span>
                    </div>
                    <div>
                        <template x-if="splitExceeded">
                            <span class="font-extrabold text-red-700">⛔ Cash + Online exceeds Total Amount!</span>
                        </template>
                        <template x-if="!splitExceeded">
                            <span>Balance on Credit (उधार शेष):
                                <strong :class="creditBalance > 0 ? 'text-amber-700 text-sm' : 'text-emerald-700'"
                                        x-text="`₹${creditBalance.toFixed(2)}`"></strong>
                            </span>
                        </template>
                    </div>
                </div>
                <x-input-error :messages="$errors->get('received_amount')" class="mt-1" />
                <x-input-error :messages="$errors->get('payment_mode')" class="mt-1" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Loading Place (घाट / खदान)</label>
                    <input type="text" name="loading_place" value="{{ old('loading_place', $defaultPlace) }}" class="w-full rounded-xl border-slate-300" />
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Party / Billing Name</label>
                    <input type="text" name="party_name" x-model="partyName" class="w-full rounded-xl border-slate-300" placeholder="Defaults to Owner" />
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Material (सामग्री)</label>
                    <input type="text" name="material" value="{{ old('material', $defaultMaterial) }}" class="w-full rounded-xl border-slate-300" />
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Driver Name</label>
                    <input type="text" name="driver_name" x-model="driverName" class="w-full rounded-xl border-slate-300" placeholder="Auto-filled from vehicle" />
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Quantity &amp; Unit</label>
                    <div class="flex gap-2">
                        <input type="number" step="0.01" name="quantity" value="{{ old('quantity') }}" placeholder="Qty" class="w-2/3 rounded-xl border-slate-300" />
                        <input type="text" name="unit" value="{{ old('unit', 'CFT') }}" class="w-1/3 rounded-xl border-slate-300" />
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Note</label>
                    <input type="text" name="note" value="{{ old('note') }}" class="w-full rounded-xl border-slate-300" />
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <p class="text-[11px] text-slate-500">Tip: Pressing <strong>Enter</strong> moves between fields without submitting. Press <strong>F3</strong> or click Save to create DO.</p>
                <div class="flex gap-3">
                    <a href="{{ route('dos.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">{{ __('app.cancel') }}</a>
                    <button type="submit" :disabled="submitting || splitExceeded || ownerCreditBlocked || (previewMeta && previewMeta.prepaid_exhausted)"
                            class="px-7 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-bold shadow-md">
                        <span x-show="!submitting">Save &amp; Print Receipt (F3)</span>
                        <span x-show="submitting" style="display: none;">Saving...</span>
                    </button>
                </div>
            </div>
        </form>

        {{-- Quick Add Vehicle Modal --}}
        <div x-show="vehicleModalOpen"
             x-transition.opacity
             class="fixed inset-0 z-40 flex items-center justify-center bg-slate-900/60 p-4"
             style="display: none;">
            <div @click.away="vehicleModalOpen = false"
                 class="w-full max-w-lg bg-white rounded-2xl border border-slate-200 shadow-2xl p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-extrabold text-navy-800">+ Quick Register Vehicle (नई गाड़ी जोड़ें)</h3>
                    <button type="button" @click="vehicleModalOpen = false" class="text-slate-400 hover:text-slate-700 font-bold">✕</button>
                </div>

                <template x-if="vehicleError">
                    <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700" x-text="vehicleError"></div>
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Vehicle Number *</label>
                        <input type="text" x-model="newVehicle.number" placeholder="BR01AB1234"
                               class="w-full rounded-xl border-slate-300 text-sm uppercase" />
                        <label class="inline-flex items-center gap-1.5 mt-1 text-[11px] text-slate-600">
                            <input type="checkbox" x-model="newVehicle.allow_non_standard_number" class="rounded border-slate-300 text-blue-600" />
                            Allow non-standard format
                        </label>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tyre (चक्का) *</label>
                        <select x-model="newVehicle.tyre" class="w-full rounded-xl border-slate-300 text-sm">
                            @foreach ($tyres as $t)
                                <option value="{{ $t }}">{{ $t }} Tyre</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-semibold text-slate-700">Owner (मालिक)</label>
                            <button type="button" @click="openOwnerModal()" class="text-[11px] font-bold text-blue-600 hover:underline">+ Add Owner</button>
                        </div>
                        <select x-model="newVehicle.owner_id" class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="">-- Select Owner --</option>
                            <template x-for="o in owners" :key="o.id">
                                <option :value="String(o.id)" x-text="o.mobile ? `${o.name} (${o.mobile})` : o.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Vehicle Type (e.g. Hyva)</label>
                        <input type="text" x-model="newVehicle.type" placeholder="10T / Hyva" class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Driver Name</label>
                        <input type="text" x-model="newVehicle.driver_name" class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Mobile (10 Digits)</label>
                        <input type="text" x-model="newVehicle.mobile"
                               inputmode="numeric" maxlength="10"
                               @input="newVehicle.mobile = newVehicle.mobile.replace(/\D/g, '').slice(0, 10)"
                               placeholder="10 digit mobile"
                               class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="vehicleModalOpen = false"
                            class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold">Cancel</button>
                    <button type="button" @click="saveQuickVehicle()" :disabled="savingVehicle"
                            class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-xs font-bold shadow">
                        <span x-show="!savingVehicle">Save &amp; Select Vehicle</span>
                        <span x-show="savingVehicle" style="display: none;">Saving...</span>
                    </button>
                </div>
            </div>
        </div>

        @include('partials.quick-owner-modal')
    </div>

    <script>
        function doCreateForm() {
            return {
                search: '',
                vehicles: @json($vehicles),
                owners: @json($owners),
                remoteResults: null,
                dropdownOpen: false,
                highlightedIndex: 0,
                loadingSearch: false,
                selectedId: @json((string) old('vehicle_id', $selectedVehicle?->id ?? '')),
                changingVehicle: false,
                vehicleSelectError: '',
                selectedOwnerId: @json((string) old('owner_id', $selectedVehicle?->owner_id ?? '')),
                driverName: @json((string) old('driver_name', $selectedVehicle?->driver_name ?? '')),
                partyName: @json((string) old('party_name', '')),
                doDate: @json((string) old('do_date', now()->toDateString())),
                doTime: @json((string) old('do_time', now()->format('H:i'))),
                paymentMode: @json((string) old('payment_mode', 'cash')),
                amount: @json((float) old('amount', 0)),
                cashAmount: @json((string) old('cash_amount', '0')),
                onlineAmount: @json((string) old('online_amount', '0')),
                manualPaidTouched: @json(old('cash_amount') !== null || old('online_amount') !== null),
                computedAmount: 0,
                hint: '',
                previewMeta: null,
                vehicleInfo: null,
                submitting: false,
                ownerModalOpen: false,
                savingOwner: false,
                ownerError: '',
                newOwner: { name: '', mobile: '', credit_limit: '', opening_balance: '0', address: '' },
                vehicleModalOpen: false,
                savingVehicle: false,
                vehicleError: '',
                newVehicle: { number: '', tyre: 10, type: '', owner_id: '', driver_name: '', mobile: '', allow_non_standard_number: false },
                get selectedVehicleObj() {
                    return this.vehicles.find(v => String(v.id) === String(this.selectedId)) || null;
                },
                get totalPaid() {
                    return Math.round((Number(this.cashAmount || 0) + Number(this.onlineAmount || 0)) * 100) / 100;
                },
                get creditBalance() {
                    return Math.max(0, Math.round((Number(this.amount || 0) - this.totalPaid) * 100) / 100);
                },
                get splitExceeded() {
                    if (this.previewMeta && this.previewMeta.is_prepaid) return false;
                    return this.totalPaid > Number(this.amount || 0) + 0.001;
                },
                get ownerCreditBlocked() {
                    if (!this.vehicleInfo || !this.vehicleInfo.owner_credit_limit || this.vehicleInfo.owner_outstanding === null) return false;
                    if (this.previewMeta && this.previewMeta.is_prepaid) return false;
                    if (this.creditBalance <= 0) return false;
                    return (Number(this.vehicleInfo.owner_outstanding) + this.creditBalance) > Number(this.vehicleInfo.owner_credit_limit) + 0.001;
                },
                handleFormEnter(e) {
                    const tag = (e.target.tagName || '').toUpperCase();
                    if (tag === 'TEXTAREA' || e.target.type === 'submit' || tag === 'BUTTON' || e.target.dataset.allowEnter) {
                        return;
                    }
                    e.preventDefault();
                },
                triggerSave() {
                    if (this.submitting || this.splitExceeded || this.ownerCreditBlocked || (this.previewMeta && this.previewMeta.prepaid_exhausted)) {
                        return;
                    }
                    this.$refs.doForm.requestSubmit();
                },
                onFormSubmit(e) {
                    this.vehicleSelectError = '';
                    if (!this.selectedId) {
                        e.preventDefault();
                        this.vehicleSelectError = 'Please search and select a vehicle before saving.';
                        this.changingVehicle = true;
                        this.$nextTick(() => this.$refs.vehicleSearchInput?.focus());
                        return;
                    }
                    if (this.splitExceeded || this.ownerCreditBlocked) {
                        e.preventDefault();
                        return;
                    }
                    this.submitting = true;
                },
                setPaymentPreset(mode) {
                    const total = Number(this.amount || 0);
                    this.manualPaidTouched = false;
                    if (mode === 'cash') {
                        this.cashAmount = total;
                        this.onlineAmount = 0;
                    } else if (mode === 'online') {
                        this.cashAmount = 0;
                        this.onlineAmount = total;
                    } else if (mode === 'credit') {
                        this.cashAmount = 0;
                        this.onlineAmount = 0;
                    } else if (mode === 'split') {
                        if (Number(this.cashAmount || 0) === 0 && Number(this.onlineAmount || 0) === 0) {
                            this.cashAmount = total;
                        }
                    }
                },
                syncAmountsOnTotalChange() {
                    const total = Number(this.amount || 0);
                    if (this.manualPaidTouched) {
                        return;
                    }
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
                },
                get filteredVehicles() {
                    const q = this.search.trim().toLowerCase();
                    const qNorm = q.replace(/[\s-]+/g, '');
                    if (!q) return this.vehicles;
                    if (this.remoteResults !== null) return this.remoteResults;
                    return this.vehicles.filter(v =>
                        (v.code || '').toLowerCase().includes(q) ||
                        (v.number || '').toLowerCase().includes(qNorm) ||
                        (v.owner_name || '').toLowerCase().includes(q) ||
                        (v.driver_name || '').toLowerCase().includes(q) ||
                        (v.mobile || '').toLowerCase().includes(q)
                    );
                },
                async onSearchInput() {
                    const q = this.search.trim();
                    this.highlightedIndex = 0;

                    if (q.length < 2) {
                        this.remoteResults = null;
                        this.dropdownOpen = q.length > 0;
                        return;
                    }

                    this.dropdownOpen = true;
                    this.loadingSearch = true;
                    try {
                        const res = await fetch(`{{ route('ajax.vehicles.search') }}?active_only=1&q=${encodeURIComponent(q)}`);
                        if (res.ok && this.search.trim() === q) {
                            this.remoteResults = await res.json();
                        }
                    } finally {
                        this.loadingSearch = false;
                    }
                },
                startChangeVehicle() {
                    this.changingVehicle = true;
                    this.search = '';
                    this.remoteResults = null;
                    this.dropdownOpen = true;
                    this.$nextTick(() => this.$refs.vehicleSearchInput?.focus());
                },
                selectVehicle(v) {
                    if (!this.vehicles.some(x => String(x.id) === String(v.id))) {
                        this.vehicles.push(v);
                    }
                    this.selectedId = String(v.id);
                    this.changingVehicle = false;
                    this.vehicleSelectError = '';
                    this.selectedOwnerId = v.owner_id ? String(v.owner_id) : '';
                    this.driverName = v.driver_name || '';
                    this.search = `${v.code} — ${v.number}`;
                    this.dropdownOpen = false;
                    this.remoteResults = null;
                    this.manualPaidTouched = false;
                    this.refreshPreview();
                },
                clearSearch() {
                    this.search = '';
                    this.remoteResults = null;
                    this.dropdownOpen = false;
                },
                moveHighlight(step) {
                    const list = this.filteredVehicles;
                    if (!this.dropdownOpen || list.length === 0) return;
                    this.highlightedIndex = (this.highlightedIndex + step + list.length) % list.length;
                },
                selectHighlighted() {
                    const list = this.filteredVehicles;
                    if (this.dropdownOpen && list[this.highlightedIndex]) {
                        this.selectVehicle(list[this.highlightedIndex]);
                    }
                },
                openOwnerModal() {
                    this.ownerError = '';
                    this.newOwner = { name: '', mobile: '', credit_limit: '', opening_balance: '0', address: '' };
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
                        this.newVehicle.owner_id = String(data.owner.id);
                        this.ownerModalOpen = false;
                    } finally {
                        this.savingOwner = false;
                    }
                },
                openVehicleModal(prefill = '') {
                    this.dropdownOpen = false;
                    this.vehicleError = '';
                    const cleaned = String(prefill || '').includes('—')
                        ? ''
                        : String(prefill || '').trim().toUpperCase().replace(/[\s-]+/g, '');
                    this.newVehicle = {
                        number: cleaned,
                        tyre: 10,
                        type: '',
                        owner_id: '',
                        driver_name: '',
                        mobile: '',
                        allow_non_standard_number: false,
                    };
                    this.vehicleModalOpen = true;
                },
                async saveQuickVehicle() {
                    this.vehicleError = '';
                    if (!this.newVehicle.number.trim()) {
                        this.vehicleError = 'Vehicle number is required.';
                        return;
                    }
                    if (this.newVehicle.mobile && !/^\d{10}$/.test(this.newVehicle.mobile)) {
                        this.vehicleError = 'Mobile number must be exactly 10 digits.';
                        return;
                    }
                    this.savingVehicle = true;
                    try {
                        const res = await fetch('{{ route('ajax.vehicles.quick-store') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify(this.newVehicle),
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            this.vehicleError = data.message || Object.values(data.errors || {}).flat().join(' ') || 'Could not register vehicle.';
                            return;
                        }
                        if (data.owner && !this.owners.some(o => Number(o.id) === Number(data.owner.id))) {
                            this.owners.push(data.owner);
                            this.owners.sort((a, b) => a.name.localeCompare(b.name));
                        }
                        this.vehicleModalOpen = false;
                        this.selectVehicle(data.vehicle);
                    } finally {
                        this.savingVehicle = false;
                    }
                },
                async refreshPreview() {
                    if (!this.selectedId || !this.doDate) return;
                    const res = await fetch(`{{ route('ajax.dos.preview') }}?vehicle_id=${this.selectedId}&date=${this.doDate}&time=${encodeURIComponent(this.doTime || '12:00')}`);
                    if (!res.ok) return;
                    const data = await res.json();
                    this.computedAmount = Number(data.amount);
                    this.amount = this.computedAmount;
                    this.hint = data.hint;
                    this.previewMeta = data;
                    this.vehicleInfo = data.vehicle;
                    this.selectedOwnerId = data.vehicle?.owner_id ? String(data.vehicle.owner_id) : '';
                    if (!this.driverName && data.vehicle?.driver_name) {
                        this.driverName = data.vehicle.driver_name;
                    }
                    if (data.is_prepaid) {
                        this.paymentMode = 'prepaid';
                        this.cashAmount = 0;
                        this.onlineAmount = 0;
                    } else {
                        if (this.paymentMode === 'prepaid') this.paymentMode = 'cash';
                        this.syncAmountsOnTotalChange();
                    }
                },
                init() {
                    if (this.selectedId) {
                        const match = this.vehicles.find(v => String(v.id) === String(this.selectedId));
                        if (match) {
                            this.search = `${match.code} — ${match.number}`;
                            this.selectedOwnerId = match.owner_id ? String(match.owner_id) : '';
                        }
                        this.refreshPreview();
                    }
                }
            };
        }
    </script>
</x-app-layout>
