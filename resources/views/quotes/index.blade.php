<x-app-layout title="Ponudbe">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Ponudbe</h1>
        <a href="{{ route('quotes.create') }}" class="btn-primary">+ Nova ponudba</a>
    </div>
    <form method="GET" class="mb-4">
        <select name="stanje" class="input !w-auto" onchange="this.form.submit()">
            <option value="">Vsa stanja</option>
            @foreach (['draft' => 'Osnutki', 'sent' => 'Poslane', 'expired' => 'Potekle', 'accepted' => 'Sprejete', 'rejected' => 'Zavrnjene'] as $k => $v)
                <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
            @endforeach
        </select>
    </form>
    <div class="card overflow-x-auto !p-0">
        <table class="table">
            <thead><tr><th>Št.</th><th>Datum</th><th>Naročnik</th><th>Zadeva</th><th class="text-right">Znesek</th><th>Velja do</th><th>Stanje</th><th></th></tr></thead>
            <tbody>
            @forelse ($quotes as $q)
                <tr class="hover:bg-slate-50">
                    <td class="whitespace-nowrap font-medium"><a class="link" href="{{ route('quotes.show', $q) }}">{{ $q->number }}</a></td>
                    <td class="whitespace-nowrap">{{ d($q->issue_date) }}</td>
                    <td>{{ $q->customer?->name }}</td>
                    <td class="text-slate-600">{{ $q->subject }}</td>
                    <td class="whitespace-nowrap text-right tabular-nums">{{ money($q->total_cents) }}</td>
                    <td class="whitespace-nowrap">{{ d($q->valid_until) }}</td>
                    <td>
                        <span class="rounded px-2 py-0.5 text-xs font-medium {{ $q->statusClass() }}">{{ $q->statusLabel() }}</span>
                        @if ($q->invoice)<a class="link text-xs" href="{{ route('invoices.show', $q->invoice) }}">→ {{ $q->invoice->number ?? 'osnutek računa' }}</a>@endif
                    </td>
                    <td class="whitespace-nowrap text-right"><a class="link text-xs" href="{{ route('quotes.pdf', [$q, 'prenos' => 1]) }}">PDF ↓</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-8 text-center text-slate-500">Ni ponudb.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
