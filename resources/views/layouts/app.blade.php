@php
    $nav = [
        ['dashboard', 'Pregled', 'dashboard'],
        ['invoices.index', 'Računi', 'invoices.*'],
        ['work.index', 'PRO PLUS', 'work.*'],
        ['astera.index', 'Astera', 'astera.*'],
        ['quotes.index', 'Ponudbe', 'quotes.*'],
        ['customers.index', 'Naročniki', 'customers.*'],
        ['price-items.index', 'Cenik', 'price-items.*'],
        ['revenue', 'Prihodki', 'revenue'],
    ];
    $overdueCount = \App\Models\Invoice::overdue()->count();
    $lastBackup = app(\App\Services\Backup\BackupManager::class)->latest();
    $backupStale = ! $lastBackup || $lastBackup['created_at']->lt(now()->subHours(36));
    $asteraOpen = \App\Models\WorkEvent::whereNull('settlement_id')->count();
    $moreActive = request()->routeIs('more', 'settings.*', 'import.*', 'backups.*', 'audit.*', 'qr-test.*', 'account.*', 'help', 'revenue', 'customers.*', 'price-items.*');
@endphp
<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#3F5E45">
    <title>{{ isset($title) ? $title.' · ' : '' }}Pisarna</title>
    <link rel="preload" href="/fonts/exo2/exo-2-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="has-tabs min-h-screen antialiased">
<nav class="top border-b border-line bg-white" aria-label="Glavni meni">
    <div class="mx-auto flex max-w-6xl items-center gap-x-5 px-4">
        <a href="{{ route('dashboard') }}" class="py-3 text-lg font-extrabold tracking-[.14em] text-ink">PISARNA</a>
        <div class="hidden flex-wrap gap-x-5 md:flex">
            @foreach ($nav as [$route, $label, $pattern])
                <a href="{{ route($route) }}" @class(['nav', 'on' => request()->routeIs($pattern)])>
                    {{ $label }}@if ($route === 'invoices.index' && $overdueCount)<span class="badge t-warn ml-1 !px-1.5 !py-0 before:!hidden">{{ $overdueCount }}</span>@endif
                </a>
            @endforeach
        </div>
        <div class="ml-auto flex items-center gap-1">
            <a href="{{ route('help') }}" @class(['ico', 'on' => request()->routeIs('help')]) title="Pomoč" aria-label="Pomoč"><x-icon name="help" /></a>
            <a href="{{ route('backups.index') }}" @class(['ico relative', 'on' => request()->routeIs('backups.*')]) title="Varnostne kopije" aria-label="Varnostne kopije">
                <x-icon name="shield" />@if ($backupStale)<span class="absolute top-1 right-1 h-2 w-2 rounded-full bg-warn"></span>@endif</a>
            <a href="{{ route('more') }}" @class(['ico', 'on' => request()->routeIs('more', 'settings.*', 'import.*', 'audit.*', 'qr-test.*', 'account.*')]) title="Nastavitve in orodja" aria-label="Nastavitve in orodja"><x-icon name="settings" /></a>
            <form method="POST" action="{{ route('logout') }}" class="hidden md:block">@csrf
                <button class="ico cursor-pointer" title="Odjava" aria-label="Odjava"><x-icon name="logout" /></button></form>
        </div>
    </div>
</nav>

{{ $band ?? '' }}

<main class="mx-auto max-w-6xl px-4 {{ isset($band) ? '-mt-10 pb-10' : 'py-6' }}">
    @if (session('status'))
        <div class="notice ok mb-4 whitespace-pre-line" role="status">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="notice warn mb-4 whitespace-pre-line">{{ session('error') }}</div>
    @endif
    @error('invoice')
        <div class="notice warn mb-4">{{ $message }}</div>
    @enderror

    {{ $slot }}
</main>

<footer class="mx-auto max-w-6xl px-4 pb-8 text-xs text-muted">
    Pisarna {{ trim((string) @file_get_contents(base_path('VERSION'))) }} · <a href="{{ route('help') }}" class="hover:underline">Pomoč in novosti</a>
</footer>

<nav class="tabbar" aria-label="Glavni meni (telefon)">
    <a href="{{ route('dashboard') }}" @class(['on' => request()->routeIs('dashboard')])><x-icon name="home" size="22" />Pregled</a>
    <a href="{{ route('invoices.index') }}" @class(['on' => request()->routeIs('invoices.*')])><x-icon name="receipt" size="22" />Računi
        @if ($overdueCount)<span class="pip">{{ $overdueCount }}</span>@endif</a>
    <a href="{{ route('invoices.create') }}" aria-label="Nov račun"><span class="plus"><x-icon name="plus" size="24" /></span>Nov</a>
    <a href="{{ route('work.index') }}" @class(['on' => request()->routeIs('work.*')])><x-icon name="calendar" size="22" />PRO PLUS</a>
    <a href="{{ route('astera.index') }}" @class(['on' => request()->routeIs('astera.*')])><x-icon name="camera" size="22" />Astera
        @if ($asteraOpen)<span class="pip !bg-accent">{{ $asteraOpen }}</span>@endif</a>
</nav>
</body>
</html>
