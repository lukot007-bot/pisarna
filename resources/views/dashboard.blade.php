@php
    $days = ['nedelja', 'ponedeljek', 'torek', 'sreda', 'četrtek', 'petek', 'sobota'];
    $dateLine = $days[now()->dayOfWeek].', '.now()->format('j.').' '.mb_strtolower(\App\Support\SlovenianDate::MONTHS[now()->month]);
    $summary = collect([
        $overdue->count() ? $overdue->count().' '.($overdue->count() === 1 ? 'zapadel račun' : 'zapadli računi') : null,
        $open->count() ? $open->count().' '.($open->count() === 1 ? 'odprt račun' : 'odprti računi') : null,
        $work ? $work['rule']->statement_label.': '.$work['days'].' '.($work['days'] === 1 ? 'termin' : 'terminov').' v tem obdobju' : null,
    ])->filter()->implode(' · ') ?: 'Vse je urejeno.';
@endphp
<x-app-layout title="Pregled">
    <x-slot:band>
        <section class="band">
            <div class="mx-auto flex max-w-6xl flex-wrap items-end justify-between gap-4 px-4 pt-5 pb-14 md:pt-7 md:pb-16">
                <div>
                    <p class="text-xs font-bold tracking-[.12em] uppercase opacity-85">{{ $dateLine }}</p>
                    <h1 class="mt-1 text-3xl font-extrabold tracking-wide uppercase md:text-4xl">Danes</h1>
                    <p class="mt-2 opacity-90">{{ $summary }}</p>
                </div>
                <div class="hidden flex-wrap gap-2 md:flex">
                    <a href="{{ route('invoices.create') }}" class="btn-band"><x-icon name="plus" /> Nov račun</a>
                    <a href="{{ route('work.index') }}" class="btn-band-o"><x-icon name="calendar" /> PRO PLUS</a>
                    <a href="{{ route('astera.create') }}" class="btn-band-o"><x-icon name="camera" /> Astera dogodek</a>
                    <a href="{{ route('quotes.create') }}" class="btn-band-o"><x-icon name="quote" /> Nova ponudba</a>
                </div>
            </div>
        </section>
    </x-slot:band>

    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <a href="{{ route('invoices.index') }}" class="kpi"><span class="k">Izdano {{ $year }}</span><span class="v">{{ money($issuedSum) }}</span><span class="s">{{ $issuedCount }} {{ $issuedCount === 1 ? 'račun' : 'računov' }}</span></a>
        <a href="{{ route('invoices.index', ['stanje' => 'paid']) }}" class="kpi"><span class="k">Plačano</span><span class="v">{{ money($paidSum) }}</span><span class="s">v letu {{ $year }}</span></a>
        <a href="{{ route('invoices.index', ['stanje' => 'issued']) }}" class="kpi"><span class="k">Odprto</span><span class="v">{{ money($openSum) }}</span><span class="s">{{ $open->count() }} v roku plačila</span></a>
        <a href="{{ route('invoices.index', ['stanje' => 'overdue']) }}" @class(['kpi', 'warn' => $overdue->isNotEmpty()])><span class="k">Zapadlo</span><span class="v">{{ money($overdue->sum('total_cents')) }}</span><span class="s">{{ $overdue->isEmpty() ? 'Vse v roku' : $overdue->count().' '.($overdue->count() === 1 ? 'račun' : 'računi') }}</span></a>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="card lg:col-span-2">
            <h2 class="sec mb-2">Za urediti</h2>
            @if ($todo->isEmpty())
                <p class="py-3 text-muted">Nič ne čaka. 👍</p>
            @else
                <ul class="list">
                    @foreach ($todo as $item)
                        <li><a href="{{ $item['url'] }}">
                            <span @class(['h-2.5 w-2.5 flex-none rounded-full', 'bg-warn' => $item['tone'] === 'warn', 'bg-accent' => $item['tone'] === 'accent', 'bg-line' => $item['tone'] === 'grey'])></span>
                            <span class="min-w-0 flex-1"><span class="t block">{{ $item['t'] }}</span><span class="s block">{{ $item['s'] }}</span></span>
                            <x-icon name="arrow-right" class="text-muted" />
                        </a></li>
                    @endforeach
                </ul>
            @endif

            @if ($open->isNotEmpty())
                <h2 class="sec mt-6 mb-2">Odprti računi</h2>
                <ul class="list">
                    @foreach ($open as $inv)
                        <li><a href="{{ route('invoices.show', $inv) }}">
                            <span class="min-w-0 flex-1"><span class="t block">{{ $inv->number }} · {{ $inv->customerName() }}</span><span class="s block">{{ $inv->subject }}</span></span>
                            <span class="text-right"><span class="block font-bold tabular-nums">{{ money($inv->total_cents) }}</span><span class="s block">rok {{ d($inv->due_date) }}</span></span>
                        </a></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <div class="space-y-6">
            @if ($work)
                <a href="{{ route('work.show', [$work['rule'], $work['key']]) }}" class="card block hover:outline-2 hover:outline-accent">
                    <h2 class="sec mb-1">{{ $work['rule']->statement_label }}</h2>
                    <p class="text-sm text-muted">Obdobje {{ d($work['from']) }} – {{ d($work['to']) }}{{ $work['daysLeft'] >= 0 ? ' · še '.$work['daysLeft'].' dni' : '' }}</p>
                    <div class="mt-3 flex items-end justify-between">
                        <div><span class="block text-3xl font-extrabold tabular-nums">{{ $work['days'] }}</span><span class="text-sm text-muted">{{ $work['days'] === 1 ? 'termin' : 'terminov' }}</span></div>
                        <div class="text-right"><span class="block text-xl font-bold tabular-nums">{{ money($work['total']) }}</span><span class="text-sm text-muted">po {{ money($work['rule']->price_cents) }}</span></div>
                    </div>
                    <span class="btn-secondary mt-4 w-full"><x-icon name="calendar" /> Odpri evidenco</span>
                </a>
            @else
                <a href="{{ route('work.rules.create') }}" class="card block">
                    <h2 class="sec mb-1">Evidenca dela</h2>
                    <p class="text-sm text-muted">Nastavi pravilo obračuna za PRO PLUS.</p>
                </a>
            @endif

            <a href="{{ route('astera.index') }}" class="card block hover:outline-2 hover:outline-accent">
                <h2 class="sec mb-1">Astera</h2>
                @if ($asteraOpen->isEmpty())
                    <p class="text-sm text-muted">Vsi dogodki so obračunani.</p>
                @else
                    <p class="text-sm text-muted">Neobračunano od {{ d($asteraOpen->first()->date) }}</p>
                    <div class="mt-3 flex items-end justify-between">
                        <div><span class="block text-3xl font-extrabold tabular-nums">{{ $asteraOpen->count() }}</span><span class="text-sm text-muted">{{ $asteraOpen->count() === 1 ? 'dogodek' : 'dogodkov' }}</span></div>
                        <div class="text-right"><span class="block text-xl font-bold tabular-nums">{{ \App\Models\WorkEvent::hours($asteraOpen->sum('minutes')) }} h</span><span class="text-sm text-muted">skupaj</span></div>
                    </div>
                @endif
                <span class="btn-secondary mt-4 w-full"><x-icon name="plus" /> Nov dogodek / evidenca</span>
            </a>

            @if ($quotes->isNotEmpty())
                <section class="card">
                    <h2 class="sec mb-2">Odprte ponudbe</h2>
                    <ul class="list">
                        @foreach ($quotes as $q)
                            <li><a href="{{ route('quotes.show', $q) }}">
                                <span class="min-w-0 flex-1"><span class="t block">{{ $q->number }} · {{ $q->customer?->name }}</span><span class="s block">velja do {{ d($q->valid_until) }}</span></span>
                                <span class="badge {{ $q->statusClass() }}">{{ $q->statusLabel() }}</span>
                            </a></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($thresholds)
                <section class="card" id="pragovi">
                    <h2 class="sec mb-3">Pragovi</h2>
                    <div class="space-y-3">
                        @foreach ($thresholds as $t)
                            <div>
                                <div class="flex items-baseline justify-between gap-2 text-sm">
                                    <span class="font-bold">{{ $t['label'] }}</span>
                                    <span @class(['tabular-nums', 'font-bold text-warn' => $t['warn'], 'text-muted' => ! $t['warn']])>{{ $t['percent'] }} %</span>
                                </div>
                                <div class="mt-1 h-2 overflow-hidden rounded-full bg-paper"><div @class(['h-2 rounded-full', 'bg-warn' => $t['warn'], 'bg-accent' => ! $t['warn']]) style="width: {{ min(100, $t['percent']) }}%"></div></div>
                                <div class="mt-0.5 flex justify-between gap-2 text-xs text-muted"><span>{{ $t['hint'] }}</span><span class="tabular-nums">{{ money($t['value']) }} / {{ money($t['limit']) }}</span></div>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-3 text-xs text-muted">Izdani računi po datumu izdaje, brez storniranih. Meje urediš v <a href="{{ route('settings.edit') }}" class="underline">nastavitvah</a>.</p>
                </section>
            @endif

            <a href="{{ route('backups.index') }}" @class(['card flex items-center gap-3 !p-4', 'outline-2 outline-warn' => $backupStale])>
                <span @class(['flex h-10 w-10 flex-none items-center justify-center rounded-full', 'bg-ok-soft text-ok' => ! $backupStale, 'bg-warn-soft text-warn' => $backupStale])><x-icon name="shield" size="20" /></span>
                <span><span class="block text-sm font-bold">Varnostna kopija</span>
                    <span class="block text-sm text-muted">{{ $lastBackup ? 'zadnja '.$lastBackup['created_at']->diffForHumans() : 'še nobene – ustvari jo' }}</span></span>
            </a>
        </div>
    </div>
</x-app-layout>
