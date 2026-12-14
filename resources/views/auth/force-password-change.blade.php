<x-guest-layout>
    <div class="mb-4 rounded-xl bg-amber-50 border border-amber-300 p-3 text-xs font-medium text-amber-900">
        {{ __('app.must_change_password_notice') }}
    </div>

    <form method="POST" action="{{ route('password.force.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label for="current_password" class="block text-sm font-semibold text-slate-700 mb-1">
                Current Password
            </label>
            <input id="current_password" name="current_password" type="password" required
                   class="w-full rounded-xl border-slate-300 shadow-sm focus:border-blue-600 focus:ring-blue-600 py-2.5" />
            <x-input-error :messages="$errors->get('current_password')" class="mt-1.5" />
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-slate-700 mb-1">
                New Password (min 8 chars, letters + numbers)
            </label>
            <input id="password" name="password" type="password" required
                   class="w-full rounded-xl border-slate-300 shadow-sm focus:border-blue-600 focus:ring-blue-600 py-2.5" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 mb-1">
                Confirm New Password
            </label>
            <input id="password_confirmation" name="password_confirmation" type="password" required
                   class="w-full rounded-xl border-slate-300 shadow-sm focus:border-blue-600 focus:ring-blue-600 py-2.5" />
        </div>

        <button type="submit"
                class="w-full py-3 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-base shadow">
            {{ __('app.save') }}
        </button>
    </form>
</x-guest-layout>
