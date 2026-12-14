<x-app-layout :title="__('app.roles_permissions')" :headerTitle="__('app.roles_permissions')">
    <div class="space-y-5">
        @can('users.add')
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <form method="POST" action="{{ route('roles.store') }}" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
                    @csrf
                    <div class="flex-1">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">
                            Create Custom Role / नया कस्टम रोल बनाएं
                        </label>
                        <input type="text" name="name" value="{{ old('name') }}" required
                               placeholder="e.g. Ghat Supervisor"
                               class="w-full rounded-xl border-slate-300 text-sm" />
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow">
                        + Create Role
                    </button>
                </form>
            </div>
        @endcan

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($roles as $role)
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-bold text-navy-800">{{ $role->name }}</h3>
                            @if ($role->name === 'Admin')
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">Protected</span>
                            @endif
                        </div>
                        <div class="mt-2 text-xs text-slate-600 space-y-1">
                            <div>Permissions: <span class="font-bold text-slate-900">{{ $role->permissions_count }}</span></div>
                            <div>Assigned Users: <span class="font-bold text-slate-900">{{ $role->users_count }}</span></div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100">
                        <a href="{{ route('roles.edit', $role) }}"
                           class="inline-flex w-full justify-center items-center px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-900 text-white text-sm font-semibold">
                            {{ $role->name === 'Admin' ? 'View Matrix' : 'Edit Permission Matrix' }}
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
