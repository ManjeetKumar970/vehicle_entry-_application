<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? __('app.system_title') }} — P.K. CONSTRUCTION</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-slate-100 text-slate-900 print:bg-white" x-data="{ sidebarOpen: false }">
@php($activeCompany = \App\Support\TenantContext::company())
<div class="min-h-screen flex">
    <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false"
         class="fixed inset-0 z-30 bg-slate-900/60 lg:hidden print:hidden" style="display: none;"></div>

    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="fixed inset-y-0 left-0 z-40 w-64 bg-navy-800 text-white flex flex-col transition-transform duration-200 ease-in-out lg:static lg:shrink-0 print:hidden">
        <div class="h-16 px-4 flex items-center justify-between border-b border-white/10 bg-navy-900">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-600 font-bold text-white shadow">
                    {{ substr($activeCompany?->name ?? 'PK', 0, 2) }}
                </span>
                <div class="leading-tight min-w-0">
                    <div class="font-bold text-sm tracking-wide truncate">{{ $activeCompany?->name ?? 'P.K. CONSTRUCTION' }}</div>
                    <div class="text-[11px] text-blue-200 truncate">{{ $activeCompany?->code ?? 'Multi-Company' }}</div>
                </div>
            </a>
            <button @click="sidebarOpen = false" class="lg:hidden p-2 rounded-md text-blue-200 hover:text-white">✕</button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
            @can('dashboard.view')
                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-100 hover:bg-navy-700' }}">
                    <span>🏠</span><span>{{ __('app.dashboard') }}</span>
                </a>
            @endcan

            <div class="pt-3 pb-1 px-3 text-[11px] uppercase tracking-wider text-blue-300/80 font-semibold">Operations</div>

            @can('dos.add')
                <a href="{{ route('dos.create') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-bold transition {{ request()->routeIs('dos.create') ? 'bg-blue-600 text-white shadow-sm' : 'bg-blue-600/20 text-blue-100 hover:bg-blue-600/40' }}">
                    <span>➕</span><span>New DO / नया DO</span>
                </a>
            @endcan

            @can('dos.view')
                <a href="{{ route('dos.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('dos.index', 'dos.edit', 'dos.receipt') ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-100 hover:bg-navy-700' }}">
                    <span>🧾</span><span>{{ __('app.dos') }}</span>
                </a>
            @endcan

            @can('vehicles.view')
                <a href="{{ route('vehicles.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('vehicles.index', 'vehicles.create', 'vehicles.edit', 'vehicles.show') ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-100 hover:bg-navy-700' }}">
                    <span>🚛</span><span>{{ __('app.vehicles') }}</span>
                </a>
                <a href="{{ route('owners.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('owners.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-100 hover:bg-navy-700' }}">
                    <span>👤</span><span>Fleet Owners / मालिक</span>
                </a>
                <a href="{{ route('vehicles.rotations') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('vehicles.rotations') ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-100 hover:bg-navy-700' }}">
                    <span>🔄</span><span>Vehicle Rotation / ट्रिप</span>
                </a>
            @endcan

            @can('payments.view')
                <a href="{{ route('payments.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('payments.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-100 hover:bg-navy-700' }}">
                    <span>💰</span><span>{{ __('app.payments') }}</span>
                </a>
            @endcan

            @can('ledger.view')
                <a href="{{ route('ledger.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('ledger.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-100 hover:bg-navy-700' }}">
                    <span>📒</span><span>{{ __('app.ledger') }}</span>
                </a>
            @endcan

            @can('rates.view')
                <a href="{{ route('rates.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('rates.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-100 hover:bg-navy-700' }}">
                    <span>📊</span><span>{{ __('app.rates') }}</span>
                </a>
            @endcan

            @can('expenses.view')
                <a href="{{ route('expenses.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('expenses.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-100 hover:bg-navy-700' }}">
                    <span>💸</span><span>{{ __('app.expenses') }}</span>
                </a>
                <a href="{{ route('cashbook.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('cashbook.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-100 hover:bg-navy-700' }}">
                    <span>🏦</span><span>Cash Book / Day Lock</span>
                </a>
            @endcan

            @can('reports.view')
                <a href="{{ route('reports.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('reports.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-100 hover:bg-navy-700' }}">
                    <span>📈</span><span>{{ __('app.reports') }}</span>
                </a>
            @endcan

            <a href="{{ route('manual') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('manual') ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-100 hover:bg-navy-700' }}">
                <span>📖</span><span>स्टाफ गाइड (Manual)</span>
            </a>

            @if(auth()->user()->isSuperAdmin())
                <div class="pt-4 pb-1 px-3 text-[11px] uppercase tracking-wider text-amber-300/90 font-semibold">Super Admin</div>
                <a href="{{ route('companies.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('companies.index') ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-100 hover:bg-navy-700' }}">
                    <span>🏢</span><span>Companies (कंपनियाँ)</span>
                </a>
                <a href="{{ route('companies.create') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-bold transition {{ request()->routeIs('companies.create') ? 'bg-blue-600 text-white shadow-sm' : 'bg-emerald-600/25 text-emerald-200 hover:bg-emerald-600/40' }}">
                    <span>➕</span><span>Register Company User</span>
                </a>
            @endif

            @if(auth()->user()->can('users.view') || auth()->user()->can('backup.view'))
                <div class="pt-4 pb-1 px-3 text-[11px] uppercase tracking-wider text-blue-300/80 font-semibold">Administration</div>
            @endif

            @can('users.view')
                <a href="{{ route('users.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('users.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-100 hover:bg-navy-700' }}">
                    <span>👥</span><span>{{ __('app.users') }}</span>
                </a>
                @if(auth()->user()->isSuperAdmin())
                    <a href="{{ route('roles.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('roles.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-100 hover:bg-navy-700' }}">
                        <span>🛡️</span><span>{{ __('app.roles_permissions') }}</span>
                    </a>
                @endif
                <a href="{{ route('audit-logs.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('audit-logs.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-100 hover:bg-navy-700' }}">
                    <span>📜</span><span>{{ __('app.audit_logs') }}</span>
                </a>
                <a href="{{ route('settings.edit') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('settings.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-100 hover:bg-navy-700' }}">
                    <span>⚙️</span><span>Settings</span>
                </a>
            @endcan

            @can('backup.view')
                <a href="{{ route('backup-import.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('backup-import.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-100 hover:bg-navy-700' }}">
                    <span>💾</span><span>{{ __('app.backup') }}</span>
                </a>
            @endcan
        </nav>

        <div class="p-3 border-t border-white/10 text-xs text-blue-200">
            <div class="font-medium text-white truncate">{{ auth()->user()->name }}</div>
            <div class="text-[11px] text-blue-300">{{ auth()->user()->getRoleNames()->implode(', ') ?: 'User' }}</div>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0">
        <header class="sticky top-0 z-20 h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between shadow-sm print:hidden">
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen = true" type="button"
                        class="lg:hidden inline-flex items-center justify-center p-2.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-100">☰</button>
                <div>
                    <h1 class="text-base sm:text-lg font-bold text-navy-800 leading-tight">{{ $headerTitle ?? ($activeCompany?->name ?? __('app.company_name')) }}</h1>
                    <p class="hidden sm:block text-xs text-slate-500">
                        {{ $activeCompany?->address ?? __('app.company_address') }} &bull; {{ now()->format('d-m-Y') }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <div class="inline-flex rounded-lg border border-slate-300 overflow-hidden text-xs font-semibold">
                    <a href="{{ route('locale.switch', 'hi') }}"
                       class="px-2.5 py-1.5 {{ app()->getLocale() === 'hi' ? 'bg-navy-800 text-white' : 'bg-white text-slate-700 hover:bg-slate-100' }}">हिन्दी</a>
                    <a href="{{ route('locale.switch', 'en') }}"
                       class="px-2.5 py-1.5 {{ app()->getLocale() === 'en' ? 'bg-navy-800 text-white' : 'bg-white text-slate-700 hover:bg-slate-100' }}">EN</a>
                </div>

                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" type="button"
                            class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-sm font-medium text-slate-800">
                        <span class="hidden sm:inline">{{ auth()->user()->username }}</span>
                        <span class="sm:hidden">👤</span>
                        <span class="text-xs text-slate-500">▾</span>
                    </button>
                    <div x-show="open" @click.away="open = false" x-transition
                         class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-slate-200 py-1 z-30" style="display: none;">
                        <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-100">Profile</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 font-medium">{{ __('app.sign_out') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <div class="px-4 sm:px-6 pt-4 space-y-2 print:hidden">
            @if (session('success'))
                <div class="rounded-xl bg-emerald-50 border border-emerald-300 px-4 py-3 text-sm font-medium text-emerald-900">{{ session('success') }}</div>
            @endif
            @if (session('warning'))
                <div class="rounded-xl bg-amber-50 border border-amber-300 px-4 py-3 text-sm font-medium text-amber-900">{{ session('warning') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-xl bg-red-50 border border-red-300 px-4 py-3 text-sm font-medium text-red-900">{{ session('error') }}</div>
            @endif
        </div>

        <main class="flex-1 p-4 sm:p-6 print:p-0">
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
