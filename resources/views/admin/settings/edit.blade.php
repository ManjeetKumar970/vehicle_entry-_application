<x-app-layout title="Company & System Settings" headerTitle="Settings / कंपनी एवं रसीद सेटिंग्स">
    <div class="max-w-4xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <form method="POST" action="{{ route('settings.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Company Name</label>
                    <input type="text" name="company_name" value="{{ old('company_name', $settings['company_name'] ?? '') }}" required class="w-full rounded-xl border-slate-300" />
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Ghat / Office Address</label>
                    <input type="text" name="company_address" value="{{ old('company_address', $settings['company_address'] ?? '') }}" required class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">GSTIN (Optional)</label>
                    <input type="text" name="company_gstin" value="{{ old('company_gstin', $settings['company_gstin'] ?? '') }}" class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">PAN (Optional)</label>
                    <input type="text" name="company_pan" value="{{ old('company_pan', $settings['company_pan'] ?? '') }}" class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Contact Phone (10 Digits)</label>
                    <input type="text" name="company_phone" value="{{ old('company_phone', $settings['company_phone'] ?? '') }}"
                           inputmode="numeric" pattern="\d{10}" minlength="10" maxlength="10"
                           oninput="this.value=this.value.replace(/\D/g,'').slice(0,10)"
                           class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Default Language</label>
                    <select name="default_locale" class="w-full rounded-xl border-slate-300">
                        <option value="hi" {{ ($settings['default_locale'] ?? 'hi') === 'hi' ? 'selected' : '' }}>Hindi (हिन्दी)</option>
                        <option value="en" {{ ($settings['default_locale'] ?? 'hi') === 'en' ? 'selected' : '' }}>English</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">DO Prefix</label>
                    <input type="text" name="do_prefix" value="{{ old('do_prefix', $settings['do_prefix'] ?? 'DO') }}" required class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Payment Receipt Prefix</label>
                    <input type="text" name="pay_prefix" value="{{ old('pay_prefix', $settings['pay_prefix'] ?? 'PAY') }}" required class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Expense Prefix</label>
                    <input type="text" name="exp_prefix" value="{{ old('exp_prefix', $settings['exp_prefix'] ?? 'EXP') }}" required class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Vehicle Code Prefix</label>
                    <input type="text" name="vehicle_prefix" value="{{ old('vehicle_prefix', $settings['vehicle_prefix'] ?? 'PK') }}" required class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Default Loading Place</label>
                    <input type="text" name="default_loading_place" value="{{ old('default_loading_place', $settings['default_loading_place'] ?? '') }}" class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Default Material</label>
                    <input type="text" name="default_material" value="{{ old('default_material', $settings['default_material'] ?? '') }}" class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Future DO Date Limit (Days)</label>
                    <input type="number" name="future_do_days_limit" value="{{ old('future_do_days_limit', $settings['future_do_days_limit'] ?? 1) }}" min="0" max="30" required class="w-full rounded-xl border-slate-300" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">DO Rotation Window (Hours)</label>
                    <input type="number" name="do_rotation_hours" value="{{ old('do_rotation_hours', $settings['do_rotation_hours'] ?? 24) }}" min="1" max="168" required class="w-full rounded-xl border-slate-300" />
                    <p class="text-[11px] text-slate-500 mt-1">Within this limit (default 24h) = Second/Less Rate; > limit = Full First Rate again.</p>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Receipt Footer Text</label>
                    <input type="text" name="receipt_footer" value="{{ old('receipt_footer', $settings['receipt_footer'] ?? '') }}" class="w-full rounded-xl border-slate-300" />
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow">
                    Save Settings
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
