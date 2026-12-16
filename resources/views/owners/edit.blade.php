<x-app-layout title="Edit Owner" headerTitle="Edit Owner: {{ $owner->name }}">
    <div class="max-w-2xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <form method="POST" action="{{ route('owners.update', $owner) }}"
              @keydown.enter="if ($event.target.tagName !== 'TEXTAREA' && $event.target.type !== 'submit') $event.preventDefault()"
              @keydown.window.f3.prevent="$el.requestSubmit()"
              class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Owner Name (मालिक का नाम) *</label>
                    <input type="text" name="name" value="{{ old('name', $owner->name) }}" required class="w-full rounded-xl border-slate-300" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Mobile (10 Digits)</label>
                    <input type="text" name="mobile" value="{{ old('mobile', $owner->mobile) }}"
                           inputmode="numeric" pattern="\d{10}" minlength="10" maxlength="10"
                           oninput="this.value=this.value.replace(/\D/g,'').slice(0,10)"
                           title="Enter exactly 10 digits"
                           placeholder="10 digit mobile"
                           class="w-full rounded-xl border-slate-300" />
                    <x-input-error :messages="$errors->get('mobile')" class="mt-1" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Owner Credit Limit (₹, Optional)</label>
                    <input type="number" step="0.01" min="0" name="credit_limit" value="{{ old('credit_limit', $owner->credit_limit) }}" placeholder="Stops credit DO if crossed" class="w-full rounded-xl border-slate-300" />
                    <x-input-error :messages="$errors->get('credit_limit')" class="mt-1" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Owner Opening Balance (₹)</label>
                    <input type="number" step="0.01" min="0" name="opening_balance" value="{{ old('opening_balance', $owner->opening_balance ?? 0) }}" class="w-full rounded-xl border-slate-300" />
                    <x-input-error :messages="$errors->get('opening_balance')" class="mt-1" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Address / Village</label>
                    <input type="text" name="address" value="{{ old('address', $owner->address) }}" class="w-full rounded-xl border-slate-300" />
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Note</label>
                    <textarea name="note" rows="2" class="w-full rounded-xl border-slate-300">{{ old('note', $owner->note) }}</textarea>
                </div>

                <div class="md:col-span-2">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $owner->is_active) ? 'checked' : '' }} class="rounded border-slate-300 text-blue-600" />
                        Active Owner
                    </label>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('owners.show', $owner) }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">{{ __('app.cancel') }}</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow">Update Owner (F3)</button>
            </div>
        </form>
    </div>
</x-app-layout>
