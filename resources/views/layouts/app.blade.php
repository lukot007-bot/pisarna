<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) ? $title.' · ' : '' }}Pisarna</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
@php
    $nav = [
        ['dashboard', 'Pregled', 'dashboard'],
        ['invoices.index', 'Računi', 'invoices.*'],
        ['work.index', 'Evidenca', 'work.*'],
        ['quotes.index', 'Ponudbe', 'quotes.*'],
        ['customers.index', 'Naročniki', 'customers.*'],
        ['price-items.index', 'Cenik', 'price-items.*'],
    ];
    $more = [
        ['revenue', 'Prihodki', 'revenue'],
        ['settings.edit', 'Nastavitve', 'settings.*'],
        ['import.create', 'Uvoz iz Excela', 'import.*'],
        ['backups.index', 'Varnostne kopije', 'backups.*'],
        ['audit.index', 'Dnevnik', 'audit.*'],
        ['qr-test.index', 'Test UPN QR', 'qr-test.*'],
        ['account.edit', 'Moj profil', 'account.*'],
        ['help', 'Pomoč', 'help'],
    ];
@endphp
<header class="border-b border-slate-200 bg-white" x-data="{ open: false, more: false }">
    <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
        <a href="{{ route('dashboard') }}" class="text-lg font-semibold tracking-tight text-sky-800">Pisarna</a>
        <nav class="hidden items-center gap-1 md:flex">
            @foreach ($nav as [$route, $label, $pattern])
                <a href="{{ route($route) }}"
                   class="rounded-md px-3 py-2 text-sm font-medium {{ request()->routeIs($pattern) ? 'bg-sky-50 text-sky-800' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}</a>
            @endforeach
            <div class="relative">
                <button type="button" @click="more = !more" @click.outside="more = false"
                        class="rounded-md px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Več ▾</button>
                <div x-cloak x-show="more" class="absolute right-0 z-20 mt-1 w-52 rounded-md border border-slate-200 bg-white py-1 shadow-lg">
                    @foreach ($more as [$route, $label, $pattern])
                        <a href="{{ route($route) }}" class="block px-4 py-2 text-sm {{ request()->routeIs($pattern) ? 'bg-sky-50 text-sky-800' : 'text-slate-700 hover:bg-slate-50' }}">{{ $label }}</a>
                    @endforeach
                    <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100">
                        @csrf
                        <button class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50">Odjava</button>
                    </form>
                </div>
            </div>
        </nav>
        <button type="button" class="md:hidden btn-secondary" @click="open = !open">Meni</button>
    </div>
    <div x-cloak x-show="open" class="border-t border-slate-200 px-4 py-2 md:hidden">
        @foreach (array_merge($nav, $more) as [$route, $label, $pattern])
            <a href="{{ route($route) }}" class="block rounded px-2 py-2 text-sm {{ request()->routeIs($pattern) ? 'bg-sky-50 text-sky-800' : 'text-slate-700' }}">{{ $label }}</a>
        @endforeach
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="w-full px-2 py-2 text-left text-sm text-slate-700">Odjava</button></form>
    </div>
</header>

<main class="mx-auto max-w-6xl px-4 py-6">
    @if (session('status'))
        <div class="mb-4 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 whitespace-pre-line">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 whitespace-pre-line">{{ session('error') }}</div>
    @endif
    @error('invoice')
        <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror

    {{ $slot }}
</main>

<footer class="mx-auto max-w-6xl px-4 pb-8 text-xs text-slate-400">
    Pisarna {{ trim((string) @file_get_contents(base_path('VERSION'))) }} · <a href="{{ route('help') }}" class="hover:underline">Pomoč in novosti</a>
</footer>
</body>
</html>
