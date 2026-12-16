<x-app-layout title="Register New Company" headerTitle="Register New Company & Primary User (नई कंपनी पंजीकरण)">
    <div class="max-w-4xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <div class="mb-5 rounded-xl bg-blue-50 border border-blue-200 p-4 text-xs text-navy-800">
            <strong>Admin-Only Onboarding:</strong> Creating a company here automatically provisions a completely isolated workspace with its own Company Admin login, Vehicles, DOs, Rates, Khata Ledger, Expenses, and Settings.
        </div>

        <form method="POST" action="{{ route('companies.store') }}" class="space-y-6">
            @csrf

            <div>
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-navy-800 border-b border-slate-200 pb-2 mb-4">
                    1. Company Details (कंपनी का विवरण)
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Company / Firm Name *</label>
                        <input type="text" name="company_name" value="{{ old('company_name') }}" required placeholder="e.g. M/s Maa Ganga Sand Suppliers"
                               class="w-full rounded-xl border-slate-300" />
                        <x-input-error :messages="$errors->get('company_name')" class="mt-1" />
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Ghat / Office Address *</label>
                        <input type="text" name="company_address" value="{{ old('company_address') }}" required placeholder="Ghat No., Village, District, State"
                               class="w-full rounded-xl border-slate-300" />
                        <x-input-error :messages="$errors->get('company_address')" class="mt-1" />
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Contact Phone (10 Digits)</label>
                        <input type="text" name="company_phone" value="{{ old('company_phone') }}"
                               inputmode="numeric" pattern="\d{10}" minlength="10" maxlength="10"
                               oninput="this.value=this.value.replace(/\D/g,'').slice(0,10)"
                               class="w-full rounded-xl border-slate-300" />
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">DO Rotation Window (Hours) *</label>
                        <input type="number" name="do_rotation_hours" value="{{ old('do_rotation_hours', 24) }}" min="1" max="168" required class="w-full rounded-xl border-slate-300" />
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">GSTIN (Optional)</label>
                        <input type="text" name="company_gstin" value="{{ old('company_gstin') }}" class="w-full rounded-xl border-slate-300" />
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">PAN (Optional)</label>
                        <input type="text" name="company_pan" value="{{ old('company_pan') }}" class="w-full rounded-xl border-slate-300" />
                    </div>
                </div>
            </div>

            <div>
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-navy-800 border-b border-slate-200 pb-2 mb-4">
                    2. Primary Company Admin Account (कंपनी एडमिन लॉगिन)
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Owner / Admin Name *</label>
                        <input type="text" name="owner_name" value="{{ old('owner_name') }}" required class="w-full rounded-xl border-slate-300" />
                        <x-input-error :messages="$errors->get('owner_name')" class="mt-1" />
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Login Username *</label>
                        <input type="text" name="username" value="{{ old('username') }}" required placeholder="e.g. gangasand"
                               class="w-full rounded-xl border-slate-300" />
                        <x-input-error :messages="$errors->get('username')" class="mt-1" />
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Email (Optional)</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="w-full rounded-xl border-slate-300" />
                        <x-input-error :messages="$errors->get('email')" class="mt-1" />
                    </div>

                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                            <input type="checkbox" name="must_change_password" value="1" {{ old('must_change_password', true) ? 'checked' : '' }} class="rounded border-slate-300 text-blue-600" />
                            Force password change on first login
                        </label>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Password *</label>
                        <input type="password" name="password" required class="w-full rounded-xl border-slate-300" />
                        <x-input-error :messages="$errors->get('password')" class="mt-1" />
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Confirm Password *</label>
                        <input type="password" name="password_confirmation" required class="w-full rounded-xl border-slate-300" />
                    </div>
                </div>
            </div>

            <div>
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-navy-800 border-b border-slate-200 pb-2 mb-3">
                    3. Default Initialization (प्रारंभिक डेटा सेटअप)
                </h3>
                <div class="flex flex-wrap gap-6 text-sm">
                    <label class="inline-flex items-center gap-2 font-medium text-slate-700">
                        <input type="checkbox" name="seed_rates" value="1" checked class="rounded border-slate-300 text-blue-600" />
                        Auto-seed Default Tyre Rates (10/12/14/16/18)
                    </label>
                    <label class="inline-flex items-center gap-2 font-medium text-slate-700">
                        <input type="checkbox" name="seed_categories" value="1" checked class="rounded border-slate-300 text-blue-600" />
                        Auto-seed 10 Hindi Expense Categories
                    </label>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('companies.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">{{ __('app.cancel') }}</a>
                <button type="submit" class="px-7 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-md">
                    Register Company & Create Admin User
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
