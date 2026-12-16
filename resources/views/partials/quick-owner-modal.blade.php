{{-- Quick Add Owner Modal (requires parent Alpine scope with ownerModalOpen, newOwner, ownerError, savingOwner, saveQuickOwner()) --}}
<div x-show="ownerModalOpen"
     x-transition.opacity
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4"
     style="display: none;">
    <div @click.away="ownerModalOpen = false"
         class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-2xl p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-extrabold text-navy-800">+ Quick Add Fleet Owner (नया मालिक जोड़ें)</h3>
            <button type="button" @click="ownerModalOpen = false" class="text-slate-400 hover:text-slate-700 font-bold">✕</button>
        </div>

        <template x-if="ownerError">
            <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700" x-text="ownerError"></div>
        </template>

        <div class="space-y-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Owner Name (मालिक का नाम) *</label>
                <input type="text" x-model="newOwner.name" placeholder="e.g. Rajesh Kumar Singh"
                       class="w-full rounded-xl border-slate-300 text-sm" />
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Mobile (10 Digits)</label>
                    <input type="text" x-model="newOwner.mobile"
                           inputmode="numeric" maxlength="10"
                           @input="newOwner.mobile = newOwner.mobile.replace(/\D/g, '').slice(0, 10)"
                           placeholder="10 digit mobile"
                           class="w-full rounded-xl border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Credit Limit (₹)</label>
                    <input type="number" step="0.01" min="0" x-model="newOwner.credit_limit" placeholder="Optional"
                           class="w-full rounded-xl border-slate-300 text-sm" />
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Opening Balance (₹)</label>
                    <input type="number" step="0.01" min="0" x-model="newOwner.opening_balance" placeholder="0.00"
                           class="w-full rounded-xl border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Address / Village</label>
                    <input type="text" x-model="newOwner.address" placeholder="e.g. Fatuha, Patna"
                           class="w-full rounded-xl border-slate-300 text-sm" />
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" @click="ownerModalOpen = false"
                    class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold">Cancel</button>
            <button type="button" @click="saveQuickOwner()" :disabled="savingOwner"
                    class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-xs font-bold shadow">
                <span x-show="!savingOwner">Save &amp; Select Owner</span>
                <span x-show="savingOwner" style="display: none;">Saving...</span>
            </button>
        </div>
    </div>
</div>
