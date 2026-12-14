<x-app-layout title="Edit User" headerTitle="Edit User / यूज़र विवरण बदलें">
    @php($currentRole = old('role', $user->getRoleNames()->first() ?? 'Viewer'))
    <div class="max-w-5xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 shadow-sm"
         x-data='{
            roleMap: @json($rolePermissionsMap),
            applyRole(role) {
                const allowed = this.roleMap[role] || [];
                document.querySelectorAll(".perm-checkbox").forEach(cb => {
                    cb.checked = allowed.includes(cb.dataset.perm);
                });
            }
         }'>
        <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Full Name *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-xl border-slate-300" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Username *</label>
                    <input type="text" name="username" value="{{ old('username', $user->username) }}" required class="w-full rounded-xl border-slate-300" />
                    <x-input-error :messages="$errors->get('username')" class="mt-1" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="w-full rounded-xl border-slate-300" />
                    <x-input-error :messages="$errors->get('email')" class="mt-1" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Role *</label>
                    <select name="role" @change="applyRole($event.target.value)" {{ $user->isAdmin() ? 'disabled' : '' }} class="w-full rounded-xl border-slate-300">
                        @foreach ($roles as $role)
                            <option value="{{ $role->name }}" {{ $currentRole === $role->name ? 'selected' : '' }}>
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>
                    @if ($user->isAdmin())
                        <input type="hidden" name="role" value="Admin" />
                        <p class="text-xs text-amber-700 mt-1">Admin role is protected and cannot be reduced.</p>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap gap-6">
                <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="is_active" value="1"
                           {{ old('is_active', $user->is_active) ? 'checked' : '' }}
                           {{ $user->isAdmin() ? 'disabled' : '' }}
                           class="rounded border-slate-300 text-blue-600" />
                    Active Account
                    @if ($user->isAdmin())
                        <input type="hidden" name="is_active" value="1" />
                    @endif
                </label>

                <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="must_change_password" value="1"
                           {{ old('must_change_password', $user->must_change_password) ? 'checked' : '' }}
                           class="rounded border-slate-300 text-blue-600" />
                    Force Password Change on Next Login
                </label>
            </div>

            <div>
                <h3 class="text-sm font-bold text-navy-800 mb-2">Permission Matrix</h3>
                @include('admin.partials.permission-matrix', [
                    'modules' => $modules,
                    'actions' => $actions,
                    'specialPermissions' => $specialPermissions,
                    'selectedPermissions' => old('permissions', $effectivePermissions),
                    'disabled' => $user->isAdmin(),
                ])
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('users.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700">
                    {{ __('app.cancel') }}
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow">
                    {{ __('app.save') }}
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
