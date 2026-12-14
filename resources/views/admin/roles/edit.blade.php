<x-app-layout title="Edit Role Matrix" headerTitle="Role Permission Matrix: {{ $role->name }}">
    <div class="max-w-5xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        @if ($isLockedAdmin)
            <div class="mb-4 rounded-xl bg-amber-50 border border-amber-300 px-4 py-3 text-sm text-amber-900 font-medium">
                {{ __('app.admin_role_locked') }}
            </div>
        @endif

        <form method="POST" action="{{ route('roles.update', $role) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div class="flex-1 max-w-sm">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Role Name</label>
                    <input type="text" name="name" value="{{ old('name', $role->name) }}"
                           {{ $isLockedAdmin || in_array($role->name, ['Manager', 'Operator', 'Accountant', 'Viewer']) ? 'readonly' : '' }}
                           class="w-full rounded-xl border-slate-300 bg-slate-50" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>

                @unless ($isLockedAdmin)
                    <div class="flex gap-2">
                        <button type="button"
                                onclick="document.querySelectorAll('.perm-checkbox').forEach(c => c.checked = true)"
                                class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold hover:bg-slate-50">
                            Select All
                        </button>
                        <button type="button"
                                onclick="document.querySelectorAll('.perm-checkbox').forEach(c => c.checked = false)"
                                class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold hover:bg-slate-50">
                            Clear All
                        </button>
                    </div>
                @endunless
            </div>

            @include('admin.partials.permission-matrix', [
                'modules' => $modules,
                'actions' => $actions,
                'specialPermissions' => $specialPermissions,
                'selectedPermissions' => old('permissions', $assigned),
                'disabled' => $isLockedAdmin,
            ])

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('roles.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700">
                    Back
                </a>
                @unless ($isLockedAdmin)
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow">
                        {{ __('app.save') }}
                    </button>
                @endunless
            </div>
        </form>
    </div>
</x-app-layout>
