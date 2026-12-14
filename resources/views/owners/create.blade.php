<x-app-layout title="Add Owner" headerTitle="Add Fleet Owner / नया मालिक जोड़ें">
    <div class="max-w-2xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <form method="POST" action="{{ route('owners.store') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Owner Name (मालिक का नाम) *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border-slate-300" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Mobile (10 Digits)</label>
                    <input type="text" name="mobile" value="{{ old('mobile') }}" maxlength="10" class="w-full rounded-xl border-slate-300" />
                    <x-input-error :messages="$errors->get('mobile')" class="mt-1" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Owner Credit Limit (₹, Optional)</label>
                    <input type="number" step="0.01" name="credit_limit" value="{{ old('credit_limit') }}" class="w-full rounded-xl border-slate-300" />
                    <x-input-error :messages="$errors->get('credit_limit')" class="mt-1" />
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Address / Village</label>
                    <input type="text" name="address" value="{{ old('address') }}" class="w-full rounded-xl border-slate-300" />
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Note</label>
                    <textarea name="note" rows="2" class="w-full rounded-xl border-slate-300">{{ old('note') }}</textarea>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('owners.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">{{ __('app.cancel') }}</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow">Save Owner</button>
            </div>
        </form>
    </div>
</x-app-layout>
