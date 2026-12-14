<x-app-layout :title="__('app.users')" :headerTitle="__('app.users')">
    <div class="space-y-5" x-data="{ resetUser: null, resetAction: '' }">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <form method="GET" action="{{ route('users.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Name / Username / Email..."
                           class="rounded-xl border-slate-300 text-sm py-2 px-3 w-full sm:w-60 focus:border-blue-600 focus:ring-blue-600" />

                    <select name="role" class="rounded-xl border-slate-300 text-sm py-2 px-3 focus:border-blue-600 focus:ring-blue-600">
                        <option value="">All Roles</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->name }}" {{ $roleFilter === $role->name ? 'selected' : '' }}>
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>

                    <select name="status" class="rounded-xl border-slate-300 text-sm py-2 px-3 focus:border-blue-600 focus:ring-blue-600">
                        <option value="">All Status</option>
                        <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>{{ __('app.active') }}</option>
                        <option value="inactive" {{ $statusFilter === 'inactive' ? 'selected' : '' }}>{{ __('app.inactive') }}</option>
                    </select>

                    <button type="submit" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-semibold hover:bg-navy-900">
                        {{ __('app.filter') }}
                    </button>
                    <a href="{{ route('users.index') }}" class="px-3 py-2 rounded-xl border border-slate-300 text-sm text-slate-600 hover:bg-slate-50">
                        {{ __('app.reset') }}
                    </a>
                </form>

                @can('users.add')
                    <a href="{{ route('users.create') }}"
                       class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow">
                        + New User / नया यूज़र
                    </a>
                @endcan
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-navy-800 text-white">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">User</th>
                            <th class="px-4 py-3 text-left font-semibold">Role</th>
                            <th class="px-4 py-3 text-left font-semibold">Status</th>
                            <th class="px-4 py-3 text-left font-semibold">Last Login & IP</th>
                            <th class="px-4 py-3 text-right font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($users as $user)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $user->name }}</div>
                                    <div class="text-xs text-slate-500">
                                        @<span>{{ $user->username }}</span>
                                        @if ($user->email)
                                            &bull; {{ $user->email }}
                                        @endif
                                    </div>
                                    @if ($user->must_change_password)
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[11px] font-semibold">
                                            Password Change Pending
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                        {{ $user->getRoleNames()->implode(', ') ?: 'None' }}
                                    </span>
                                    @if ($user->permissions->count() > 0)
                                        <div class="text-[11px] text-slate-500 mt-1">
                                            +{{ $user->permissions->count() }} custom perms
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($user->is_active)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                            {{ __('app.active') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                            {{ __('app.inactive') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">
                                    <div>{{ $user->last_login_at?->format('d-m-Y H:i') ?? 'Never' }}</div>
                                    <div class="text-slate-400">{{ $user->last_login_ip ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        @can('update', $user)
                                            <a href="{{ route('users.edit', $user) }}"
                                               class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold text-xs">
                                                Edit
                                            </a>
                                        @endcan

                                        @can('resetPassword', $user)
                                            <button type="button"
                                                    @click="resetUser = '{{ $user->username }}'; resetAction = '{{ route('users.reset-password', $user) }}'"
                                                    class="px-3 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 font-semibold text-xs">
                                                Reset PW
                                            </button>
                                        @endcan

                                        @can('toggleActive', $user)
                                            <form method="POST" action="{{ route('users.toggle-active', $user) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        class="px-3 py-1.5 rounded-lg font-semibold text-xs {{ $user->is_active ? 'bg-red-100 hover:bg-red-200 text-red-800' : 'bg-emerald-100 hover:bg-emerald-200 text-emerald-800' }}">
                                                    {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-500">No users found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-4 py-3 border-t border-slate-200">
                {{ $users->links() }}
            </div>
        </div>

        {{-- Reset Password Modal --}}
        <div x-show="resetUser" x-transition class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4" style="display: none;">
            <div @click.away="resetUser = null" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6">
                <h3 class="text-lg font-bold text-navy-800 mb-1">Reset Password: <span x-text="resetUser"></span></h3>
                <p class="text-xs text-slate-500 mb-4">Set a new temporary password for this user.</p>

                <form method="POST" :action="resetAction" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">New Password</label>
                        <input type="password" name="password" required class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Confirm Password</label>
                        <input type="password" name="password_confirmation" required class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="must_change_password" value="1" checked class="rounded border-slate-300 text-blue-600" />
                        Force password change on next login
                    </label>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="resetUser = null" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-semibold">
                            {{ __('app.cancel') }}
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold">
                            Reset Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
