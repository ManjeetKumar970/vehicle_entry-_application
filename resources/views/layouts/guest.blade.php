<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ __('app.company_name') }} — {{ __('app.system_title') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans text-slate-900 antialiased bg-gradient-to-br from-navy-900 via-navy-800 to-blue-900 min-h-screen flex flex-col justify-center items-center p-4">
    <div class="w-full max-w-md">
        <div class="flex justify-end mb-3">
            <div class="inline-flex rounded-lg border border-white/20 overflow-hidden text-xs font-semibold">
                <a href="{{ route('locale.switch', 'hi') }}"
                   class="px-3 py-1.5 {{ app()->getLocale() === 'hi' ? 'bg-blue-600 text-white' : 'bg-white/10 text-blue-100 hover:bg-white/20' }}">
                    हिन्दी
                </a>
                <a href="{{ route('locale.switch', 'en') }}"
                   class="px-3 py-1.5 {{ app()->getLocale() === 'en' ? 'bg-blue-600 text-white' : 'bg-white/10 text-blue-100 hover:bg-white/20' }}">
                    EN
                </a>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-2xl overflow-hidden border border-white/10">
            <div class="bg-navy-800 text-white px-6 py-5 text-center border-b border-blue-500/30">
                <div class="mx-auto mb-2 h-12 w-12 rounded-xl bg-blue-600 flex items-center justify-center font-extrabold text-xl shadow">
                    PK
                </div>
                <h1 class="text-lg font-bold tracking-wide">{{ __('app.company_name') }}</h1>
                <p class="text-xs text-blue-200 mt-0.5">{{ __('app.company_address') }}</p>
                <div class="mt-2 inline-block px-3 py-1 rounded-full bg-navy-900/70 text-[11px] font-medium text-blue-100">
                    {{ __('app.system_title') }}
                </div>
            </div>

            <div class="p-6">
                {{ $slot }}
            </div>
        </div>
    </div>
</body>
</html>
