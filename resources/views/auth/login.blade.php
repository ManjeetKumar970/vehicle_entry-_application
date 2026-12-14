<x-guest-layout>
    <p class="text-sm text-slate-600 mb-5 text-center font-medium">
        {{ __('app.login_subtitle') }}
    </p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="login" class="block text-sm font-semibold text-slate-700 mb-1">
                {{ __('app.username_or_email') }}
            </label>
            <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus autocomplete="username"
                   placeholder="admin"
                   class="w-full rounded-xl border-slate-300 shadow-sm focus:border-blue-600 focus:ring-blue-600 py-2.5 text-base" />
            <x-input-error :messages="$errors->get('login')" class="mt-1.5" />
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-slate-700 mb-1">
                {{ __('app.password') }}
            </label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                   class="w-full rounded-xl border-slate-300 shadow-sm focus:border-blue-600 focus:ring-blue-600 py-2.5 text-base" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div class="flex items-center justify-between pt-1">
            <label for="remember_me" class="inline-flex items-center cursor-pointer">
                <input id="remember_me" type="checkbox" name="remember"
                       class="rounded border-slate-300 text-blue-600 shadow-sm focus:ring-blue-600">
                <span class="ms-2 text-sm text-slate-600">{{ __('app.remember_me') }}</span>
            </label>
        </div>

        <button type="submit"
                class="w-full py-3 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-base shadow-md transition">
            {{ __('app.sign_in') }}
        </button>
    </form>
</x-guest-layout>
