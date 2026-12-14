<x-app-layout title="Profile" headerTitle="My Profile">
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="p-6 bg-white rounded-2xl border border-slate-200 shadow-sm">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="p-6 bg-white rounded-2xl border border-slate-200 shadow-sm">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>
    </div>
</x-app-layout>
