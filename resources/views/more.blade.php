@php
    $groups = [
        'Delo' => [
            ['quotes.index', 'quote', 'Ponudbe', 'Ponudbe in pretvorba v račun'],
            ['invoices.index', 'receipt', 'Računi', 'Vsi računi'],
            ['customers.index', 'users', 'Naročniki', 'Podatki za račune'],
            ['price-items.index', 'tag', 'Cenik', 'Storitve in cene'],
            ['revenue', 'chart', 'Prihodki', 'Letni pregled po naročnikih'],
            ['archive.index', 'archive', 'Arhiv', 'Knjiga izdanih računov, ZIP za hrambo'],
        ],
        'Nastavitve in varnost' => [
            ['settings.edit', 'settings', 'Nastavitve', 'Podjetje, besedila, podpis'],
            ['backups.index', 'shield', 'Varnostne kopije', 'Nočne kopije in prenos'],
            ['account.edit', 'user', 'Moj profil', 'E-naslov in geslo'],
            ['audit.index', 'list', 'Dnevnik', 'Kdo je kaj naredil'],
        ],
        'Orodja' => [
            ['import.create', 'upload', 'Uvoz iz Excela', 'Naročniki in cenik'],
            ['qr-test.index', 'qr', 'Test UPN QR', 'Preizkus z bančnimi aplikacijami'],
            ['help', 'help', 'Pomoč', 'Navodila in novosti'],
        ],
    ];
@endphp
<x-app-layout title="Več">
    <h1 class="page mb-5">Več</h1>
    <div class="space-y-6">
        @foreach ($groups as $heading => $items)
            <section>
                <h2 class="sec mb-3 text-muted">{{ $heading }}</h2>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($items as [$route, $icon, $label, $desc])
                        <a href="{{ route($route) }}" class="card group flex items-center gap-4 !p-4 outline-2 outline-transparent hover:outline-accent">
                            <span class="flex h-11 w-11 flex-none items-center justify-center rounded-full bg-accent-soft text-accent-strong"><x-icon :name="$icon" size="22" /></span>
                            <span><span class="block font-bold group-hover:text-accent">{{ $label }}</span><span class="block text-sm text-muted">{{ $desc }}</span></span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-quiet"><x-icon name="logout" /> Odjava</button></form>
    </div>
</x-app-layout>
