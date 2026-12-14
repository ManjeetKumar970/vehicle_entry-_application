@props([
    'modules',
    'actions',
    'specialPermissions',
    'selectedPermissions' => [],
    'disabled' => false,
])

<div class="space-y-4">
    <div class="overflow-x-auto rounded-xl border border-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-navy-800 text-white">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold">Module / मॉड्यूल</th>
                    @foreach ($actions as $action)
                        <th class="px-4 py-3 text-center font-semibold">{{ __('app.actions.' . $action) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @foreach ($modules as $module)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium text-slate-800">
                            {{ __('app.modules.' . $module) }}
                        </td>
                        @foreach ($actions as $action)
                            @php($permName = "{$module}.{$action}")
                            <td class="px-4 py-3 text-center">
                                <input
                                    type="checkbox"
                                    name="permissions[]"
                                    value="{{ $permName }}"
                                    data-perm="{{ $permName }}"
                                    {{ in_array($permName, $selectedPermissions, true) ? 'checked' : '' }}
                                    {{ $disabled ? 'disabled' : '' }}
                                    class="h-5 w-5 rounded border-slate-300 text-blue-600 focus:ring-blue-600 perm-checkbox"
                                >
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-3">
            Special Granular Permissions / विशेष अधिकार
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            @foreach ($specialPermissions as $special)
                <label class="flex items-center gap-2.5 p-3 rounded-xl bg-white border border-slate-200 cursor-pointer hover:border-blue-400">
                    <input
                        type="checkbox"
                        name="permissions[]"
                        value="{{ $special }}"
                        data-perm="{{ $special }}"
                        {{ in_array($special, $selectedPermissions, true) ? 'checked' : '' }}
                        {{ $disabled ? 'disabled' : '' }}
                        class="h-5 w-5 rounded border-slate-300 text-blue-600 focus:ring-blue-600 perm-checkbox"
                    >
                    <span class="text-sm font-medium text-slate-800">
                        {{ __('app.special_permissions.' . $special) }}
                    </span>
                </label>
            @endforeach
        </div>
    </div>
</div>
