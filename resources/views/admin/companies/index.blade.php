<x-app-layout title="Companies Directory" headerTitle="Companies / कंपनियाँ (Multi-Tenant Admin)">
    <div class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-navy-800">Registered Companies</h2>
                <p class="text-xs text-slate-600">Each company has completely isolated Vehicles, DOs, Rates, Khata, Expenses, Settings & Staff.</p>
            </div>
            <a href="{{ route('companies.create') }}"
               class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow">
                + Register New Company & User
            </a>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-navy-800 text-white">
                        <tr>
                            <th class="px-4 py-3 text-left">Code</th>
                            <th class="px-4 py-3 text-left">Company Name & Address</th>
                            <th class="px-4 py-3 text-center">Users</th>
                            <th class="px-4 py-3 text-center">Vehicles</th>
                            <th class="px-4 py-3 text-center">DOs</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($companies as $company)
                            <tr class="{{ $activeCompanyId === $company->id ? 'bg-blue-50/70' : 'hover:bg-slate-50' }}">
                                <td class="px-4 py-3 font-extrabold text-navy-800">
                                    {{ $company->code }}
                                    @if ($activeCompanyId === $company->id)
                                        <span class="block text-[10px] text-blue-700 font-bold uppercase">Active Workspace</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $company->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $company->address ?: '-' }}</div>
                                    @if ($company->phone || $company->gstin)
                                        <div class="text-[11px] text-slate-500">
                                            {{ $company->phone ? "Ph: {$company->phone}" : '' }}
                                            {{ $company->gstin ? " | GSTIN: {$company->gstin}" : '' }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center font-bold">{{ $company->users_count }}</td>
                                <td class="px-4 py-3 text-center font-bold">{{ $company->vehicles_count }}</td>
                                <td class="px-4 py-3 text-center font-bold">{{ $company->delivery_orders_count }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $company->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                        {{ $company->is_active ? 'ACTIVE' : 'BLOCKED' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <form method="POST" action="{{ route('companies.switch', $company) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-navy-800 hover:bg-navy-900 text-white text-xs font-semibold">
                                            Open Workspace
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('companies.toggle-active', $company) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $company->is_active ? 'bg-red-100 text-red-800' : 'bg-emerald-100 text-emerald-800' }}">
                                            {{ $company->is_active ? 'Block' : 'Activate' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
