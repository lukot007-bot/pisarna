<x-app-layout title="Ponudbe">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="page">Ponudbe</h1>
        <a href="{{ route('quotes.create') }}" class="btn-primary"><x-icon name="plus" /> Nova ponudba</a>
    </div>
    <form method="GET" class="mb-4">
        <select name="stanje" class="input !w-auto" onchange="this.form.submit()">
            <option value="">Vsa stanja</option>
            @foreach (['draft' => 'Osnutki', 'sent' => 'Poslane', 'expired' => 'Potekle', 'accepted' => 'Sprejete', 'rejected' => 'Zavrnjene'] as $k => $v)
                <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
            @endforeach
        </select>
    </form>
    <ul class="card list !py-1 md:hidden">
        @forelse ($quotes as $q)
            <li><a href="{{ route('quotes.show', $q) }}">
                <span class="min-w-0 flex-1"><span class="t block">{{ $q->number }} · {{ $q->customer?->name }}</span><span class="s block">{{ $q->subject }}</span>
                    <span class="mt-1 block"><span class="badge {{ $q->statusClass() }}">{{ $q->statusLabel() }}</span></span></span>
                <span class="text-right"><span class="block font-bold tabular-nums">{{ money($q->total_cents) }}</span><span class="s block">do {{ d($q->valid_until) }}</span></span>
            </a></li>
        @empty
            <li class="py-6 text-center text-muted">Ni ponudb.</li>
        @endforelse
    </ul>

    <div class="card hidden overflow-x-auto !p-0 md:block">
        <table class="table">
            <thead><tr><th>Št.</th><th>Datum</th><th>Naročnik</th><th>Zadeva</th><th class="text-right">Znesek</th><th>Velja do</th><th>Stanje</th><th></th></tr></thead>
            <tbody>
            @forelse ($quotes as $q)
                <tr class="hover:bg-paper">
                    <td class="whitespace-nowrap font-medium"><a class="link" href="{{ route('quotes.show', $q) }}">{{ $q->number }}</a></td>
                    <td class="whitespace-nowrap">{{ d($q->issue_date) }}</td>
                    <td>{{ $q->customer?->name }}</td>
                    <td class="text-muted">{{ $q->subject }}</td>
                    <td class="whitespace-nowrap text-right tabular-nums">{{ money($q->total_cents) }}</td>
                    <td class="whitespace-nowrap">{{ d($q->valid_until) }}</td>
                    <td>
                        <span class="badge {{ $q->statusClass() }}">{{ $q->statusLabel() }}</span>
                        @if ($q->invoice)<a class="link text-xs" href="{{ route('invoices.show', $q->invoice) }}">→ {{ $q->invoice->number ?? 'osnutek računa' }}</a>@endif
                    </td>
                    <td class="whitespace-nowrap text-right"><a class="link text-xs" href="{{ route('quotes.pdf', [$q, 'prenos' => 1]) }}">PDF ↓</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-8 text-center text-muted">Ni ponudb.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
