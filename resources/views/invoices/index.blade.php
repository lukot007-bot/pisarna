<x-app-layout title="Računi">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Računi {{ $year }}</h1>
        <a href="{{ route('invoices.create') }}" class="btn-primary">+ Nov račun</a>
    </div>

    <div class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-4">
        <div class="card !p-4"><div class="text-xs text-slate-500">Izdano {{ $year }}</div><div class="text-lg font-semibold">{{ money($sums['issued']) }}</div></div>
        <div class="card !p-4"><div class="text-xs text-slate-500">Plačano</div><div class="text-lg font-semibold text-green-700">{{ money($sums['paid']) }}</div></div>
        <div class="card !p-4"><div class="text-xs text-slate-500">Odprto</div><div class="text-lg font-semibold text-blue-700">{{ money($sums['open']) }}</div></div>
        <div class="card !p-4"><div class="text-xs text-slate-500">Zapadlo (vsa leta)</div><div class="text-lg font-semibold text-red-700">{{ money($sums['overdue']) }}</div></div>
    </div>

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <select name="leto" class="input !w-auto" onchange="this.form.submit()">
            @foreach ($years as $y)<option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>@endforeach
        </select>
        <select name="stanje" class="input !w-auto" onchange="this.form.submit()">
            <option value="">Vsa stanja</option>
            @foreach (['draft' => 'Osnutki', 'issued' => 'Izdani (neplačani)', 'overdue' => 'Zapadli', 'paid' => 'Plačani', 'cancelled' => 'Stornirani'] as $k => $v)
                <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
            @endforeach
        </select>
        <select name="narocnik" class="input !w-auto max-w-xs" onchange="this.form.submit()">
            <option value="">Vsi naročniki</option>
            @foreach ($customers as $c)<option value="{{ $c->id }}" @selected($customerId == $c->id)>{{ $c->name }}</option>@endforeach
        </select>
    </form>

    <div class="card overflow-x-auto !p-0">
        <table class="table">
            <thead><tr><th>Št.</th><th>Datum</th><th>Naročnik</th><th>Zadeva</th><th class="text-right">Znesek</th><th>Rok</th><th>Stanje</th><th></th></tr></thead>
            <tbody>
            @forelse ($invoices as $invoice)
                <tr class="hover:bg-slate-50">
                    <td class="whitespace-nowrap font-medium"><a class="link" href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number ?? '—' }}</a></td>
                    <td class="whitespace-nowrap">{{ d($invoice->issue_date) }}</td>
                    <td>{{ $invoice->customerName() }}</td>
                    <td class="text-slate-600">{{ $invoice->subject }}</td>
                    <td class="whitespace-nowrap text-right tabular-nums">{{ money($invoice->total_cents) }}</td>
                    <td class="whitespace-nowrap {{ $invoice->isOverdue() ? 'font-semibold text-red-700' : '' }}">{{ d($invoice->due_date) }}</td>
                    <td>
                        <span class="rounded px-2 py-0.5 text-xs font-medium {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span>
                        @if ($invoice->isOverdue())<span class="rounded bg-red-600 px-2 py-0.5 text-xs font-medium text-white">Zapadel</span>@endif
                    </td>
                    <td class="whitespace-nowrap text-right">
                        @if ($invoice->pdf_path)<a class="link text-xs" href="{{ route('invoices.pdf', [$invoice, 'prenos' => 1]) }}" title="Prenesi PDF">PDF ↓</a>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-8 text-center text-slate-500">Ni računov.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
