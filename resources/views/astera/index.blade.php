@php
    use App\Models\WorkEvent;
    $q = ['od' => $from->toDateString(), 'do' => $to->toDateString(), 'neobracunani' => $onlyOpen ? 1 : 0];
@endphp
<x-app-layout title="Astera">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="page">Astera</h1>
            <p class="text-sm text-muted">Evidenca dogodkov · neobračunanih skupaj: <strong>{{ $openTotal }}</strong></p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('astera.import') }}" class="btn-quiet"><x-icon name="upload" /> Uvoz</a>
            <a href="{{ route('astera.create') }}" class="btn-primary"><x-icon name="plus" /> Nov dogodek</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="notice warn mb-4"><ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="GET" class="card mb-4 grid grid-cols-2 items-end gap-3 md:flex md:flex-wrap">
        <div><label class="label" for="od">Od</label><input class="input" type="date" id="od" name="od" value="{{ $from->toDateString() }}"></div>
        <div><label class="label" for="do">Do</label><input class="input" type="date" id="do" name="do" value="{{ $to->toDateString() }}"></div>
        <label class="col-span-2 flex items-center gap-2 text-sm md:pb-2.5">
            <input type="hidden" name="neobracunani" value="0">
            <input type="checkbox" class="h-5 w-5" name="neobracunani" value="1" @checked($onlyOpen)> Samo neobračunani
        </label>
        <div class="col-span-2 md:col-span-1">
            <label class="label" for="razvrsti">Razvrsti</label>
            <select class="input" id="razvrsti" name="razvrsti" onchange="this.form.submit()">
                <option value="najstarejsi" @selected($sort === 'najstarejsi')>Najstarejši najprej</option>
                <option value="najnovejsi" @selected($sort === 'najnovejsi')>Najnovejši najprej</option>
            </select>
        </div>
        <button class="btn-primary col-span-2 md:col-span-1">Prikaži</button>
        <div class="col-span-2 flex flex-wrap gap-x-4 gap-y-1 text-sm md:ml-auto md:pb-2.5">
            <a class="link" href="{{ route('astera.index') }}">Neobračunani</a>
            <a class="link" href="{{ route('astera.index', ['od' => today()->startOfYear()->toDateString(), 'do' => today()->toDateString(), 'neobracunani' => 0]) }}">Letos</a>
            <a class="link" href="{{ route('astera.index', ['od' => '2000-01-01', 'do' => today()->toDateString(), 'neobracunani' => 0]) }}">Vse</a>
        </div>
    </form>

    <div class="mb-4 grid grid-cols-3 gap-3">
        <div class="kpi"><span class="k">Dogodkov</span><span class="v">{{ $totals['count'] }}</span></div>
        <div class="kpi"><span class="k">Ur</span><span class="v">{{ WorkEvent::hours($totals['minutes']) }}</span></div>
        <div class="kpi"><span class="k">Km</span><span class="v">{{ $totals['km'] }}</span></div>
    </div>

    <div class="mb-6 flex flex-wrap gap-2">
        <a href="{{ route('astera.pdf', $q) }}" target="_blank" class="btn-quiet"><x-icon name="file" /> Predogled PDF</a>
        <a href="{{ route('astera.pdf', $q + ['prenos' => 1]) }}" class="btn-quiet"><x-icon name="download" /> Prenesi PDF</a>
        @if ($openEvents->isNotEmpty())
            <form method="POST" action="{{ route('astera.settle') }}" onsubmit="return confirm('Zabeležim obračun za {{ d($from) }} – {{ d($to) }} (neobračunani dogodki: {{ $openEvents->count() }})? Dogodki se zaklenejo, shrani se PDF evidence.')">
                @csrf
                <input type="hidden" name="od" value="{{ $from->toDateString() }}"><input type="hidden" name="do" value="{{ $to->toDateString() }}">
                <button class="btn-primary"><x-icon name="lock" /> Zabeleži obračun ({{ $openEvents->count() }})</button>
            </form>
        @endif
    </div>

    {{-- Telefon --}}
    <ul class="card list mb-6 !py-1 md:hidden">
        @forelse ($events as $e)
            <li><a href="{{ $e->settlement_id ? route('astera.settlements.show', $e->settlement_id) : route('astera.edit', $e) }}">
                <span class="min-w-0 flex-1">
                    <span class="t block">{{ $e->name }}</span>
                    <span class="s block">{{ d($e->date) }} · {{ $e->type }}{{ $e->sport ? ' · '.$e->sport : '' }} · {{ $e->location }}</span>
                    <span class="s block">{{ $e->starts_at }}–{{ $e->ends_at }} ({{ WorkEvent::hours($e->minutes) }} h){{ $e->km ? ' · '.$e->km.' km' : '' }}{{ $e->note ? ' · '.$e->note : '' }}</span>
                </span>
                <span class="text-right">
                    <span class="block text-xs text-muted">{{ $e->code }}</span>
                    @if ($e->settlement_id)<span class="badge t-ok">{{ $e->settlement?->invoiceNumber() ?? 'obračunan' }}</span>@else<span class="badge t-warn">odprt</span>@endif
                </span>
            </a></li>
        @empty
            <li class="py-6 text-center text-muted">V tem obdobju ni dogodkov.</li>
        @endforelse
    </ul>

    {{-- Računalnik --}}
    <div class="card mb-6 hidden overflow-x-auto !p-0 md:block">
        <table class="table">
            <thead><tr><th>ID</th><th>Datum</th><th>Tip</th><th>Šport</th><th>Ime dogodka</th><th>Kraj</th><th>Ura</th><th class="text-right">Ure</th><th>Prevoz</th><th class="text-right">Km</th><th>Opomba</th><th>Obračun</th><th></th></tr></thead>
            <tbody>
            @php $month = null; @endphp
            @forelse ($events as $e)
                @if ($month !== $e->date->format('Y-m'))
                    @php $month = $e->date->format('Y-m'); @endphp
                    <tr class="bg-paper"><td colspan="13" class="!py-1.5 text-xs font-bold tracking-[.08em] text-muted uppercase">{{ $e->monthLabel() }} {{ $e->date->format('Y') }}</td></tr>
                @endif
                <tr>
                    <td class="whitespace-nowrap text-xs text-muted">{{ $e->code }}</td>
                    <td class="whitespace-nowrap">{{ d($e->date) }}</td>
                    <td>{{ $e->type }}</td>
                    <td>{{ $e->sport }}</td>
                    <td class="font-semibold">{{ $e->name }}</td>
                    <td>{{ $e->location }}</td>
                    <td class="whitespace-nowrap">{{ $e->starts_at }}–{{ $e->ends_at }}</td>
                    <td class="text-right tabular-nums">{{ WorkEvent::hours($e->minutes) }}</td>
                    <td>{{ $e->transport }}</td>
                    <td class="text-right tabular-nums">{{ $e->km ?: '' }}</td>
                    <td class="text-xs">{{ $e->note }}</td>
                    <td class="whitespace-nowrap">
                        @if ($e->settlement_id)
                            <a href="{{ route('astera.settlements.show', $e->settlement_id) }}" class="badge t-ok">{{ $e->settlement?->invoiceNumber() ?? 'obračunan' }}</a>
                        @else
                            <span class="badge t-warn">odprt</span>
                        @endif
                    </td>
                    <td class="text-right">@unless ($e->settlement_id)<a class="link" href="{{ route('astera.edit', $e) }}" aria-label="Uredi"><x-icon name="pencil" size="16" /></a>@endunless</td>
                </tr>
            @empty
                <tr><td colspan="13" class="py-8 text-center text-muted">V tem obdobju ni dogodkov.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <section class="card">
        <h2 class="sec mb-2">Obračuni</h2>
        @if ($settlements->isEmpty())
            <p class="text-sm text-muted">Še ni obračunov.</p>
        @else
            <ul class="list">
                @foreach ($settlements as $s)
                    <li><a href="{{ route('astera.settlements.show', $s) }}">
                        <span class="min-w-0 flex-1"><span class="t block">{{ $s->label() }}</span>
                            <span class="s block">{{ plural($s->events_count, 'dogodek', 'dogodka', 'dogodki', 'dogodkov') }} · {{ WorkEvent::hours($s->minutes) }} h{{ $s->km ? ' · '.$s->km.' km' : '' }}</span></span>
                        <span class="text-right">
                            <span class="block font-bold tabular-nums">{{ $s->amount_cents !== null ? money($s->amount_cents) : '' }}</span>
                            @if ($s->invoiceNumber())<span class="badge t-ok">račun {{ $s->invoiceNumber() }}</span>@elseif ($s->amount_cents === null)<span class="badge t-warn">čaka znesek</span>@else<span class="badge t-grey">brez računa</span>@endif
                        </span>
                    </a></li>
                @endforeach
            </ul>
        @endif
    </section>
</x-app-layout>
