<x-app-layout title="Računi">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="page">Računi {{ $year }}</h1>
        <a href="{{ route('invoices.create') }}" class="btn-primary hidden md:inline-flex"><x-icon name="plus" /> Nov račun</a>
    </div>

    <div class="mb-5 grid grid-cols-2 gap-3 md:grid-cols-4">
        <div class="kpi"><span class="k">Izdano {{ $year }}</span><span class="v">{{ money($sums['issued']) }}</span></div>
        <div class="kpi"><span class="k">Plačano</span><span class="v">{{ money($sums['paid']) }}</span></div>
        <div class="kpi"><span class="k">Odprto</span><span class="v">{{ money($sums['open']) }}</span></div>
        <div @class(['kpi', 'warn' => $sums['overdue'] > 0])><span class="k">Zapadlo</span><span class="v">{{ money($sums['overdue']) }}</span></div>
    </div>

    <form method="GET" class="mb-4 grid grid-cols-2 gap-2 md:flex md:flex-wrap">
        <select name="leto" class="input md:!w-auto" onchange="this.form.submit()">
            @foreach ($years as $y)<option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>@endforeach
        </select>
        <select name="stanje" class="input md:!w-auto" onchange="this.form.submit()">
            <option value="">Vsa stanja</option>
            @foreach (['draft' => 'Osnutki', 'issued' => 'Izdani (neplačani)', 'overdue' => 'Zapadli', 'paid' => 'Plačani', 'cancelled' => 'Stornirani'] as $k => $v)
                <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
            @endforeach
        </select>
        <select name="narocnik" class="input col-span-2 md:!w-auto md:max-w-xs" onchange="this.form.submit()">
            <option value="">Vsi naročniki</option>
            @foreach ($customers as $c)<option value="{{ $c->id }}" @selected($customerId == $c->id)>{{ $c->name }}</option>@endforeach
        </select>
    </form>

    {{-- Telefon: kartice --}}
    <ul class="card list !py-1 md:hidden">
        @forelse ($invoices as $invoice)
            <li><a href="{{ route('invoices.show', $invoice) }}">
                <span class="min-w-0 flex-1">
                    <span class="t block">{{ $invoice->number ?? 'Osnutek' }} · {{ $invoice->customerName() }}</span>
                    <span class="s block">{{ $invoice->subject }}</span>
                    <span class="mt-1 flex flex-wrap gap-1"><span class="badge {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span>@if ($invoice->isOverdue())<span class="badge t-warn">Zapadel</span>@endif</span>
                </span>
                <span class="text-right"><span class="block font-bold tabular-nums">{{ money($invoice->total_cents) }}</span><span class="s block">{{ $invoice->due_date ? 'rok '.d($invoice->due_date) : '' }}</span></span>
            </a></li>
        @empty
            <li class="py-6 text-center text-muted">Ni računov.</li>
        @endforelse
    </ul>

    <div class="card hidden overflow-x-auto !p-0 md:block">
        <table class="table">
            <thead><tr><th>Št.</th><th>Datum</th><th>Naročnik</th><th>Zadeva</th><th class="text-right">Znesek</th><th>Rok</th><th>Stanje</th><th></th></tr></thead>
            <tbody>
            @forelse ($invoices as $invoice)
                <tr class="hover:bg-paper">
                    <td class="whitespace-nowrap font-medium"><a class="link" href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number ?? '—' }}</a></td>
                    <td class="whitespace-nowrap">{{ d($invoice->issue_date) }}</td>
                    <td>{{ $invoice->customerName() }}</td>
                    <td class="text-muted">{{ $invoice->subject }}</td>
                    <td class="whitespace-nowrap text-right tabular-nums">{{ money($invoice->total_cents) }}</td>
                    <td class="whitespace-nowrap {{ $invoice->isOverdue() ? 'font-semibold text-warn' : '' }}">{{ d($invoice->due_date) }}</td>
                    <td>
                        <span class="badge {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span>
                        @if ($invoice->isOverdue())<span class="badge t-warn">Zapadel</span>@endif
                    </td>
                    <td class="whitespace-nowrap text-right">
                        @if ($invoice->pdf_path)<a class="link text-xs" href="{{ route('invoices.pdf', [$invoice, 'prenos' => 1]) }}" title="Prenesi PDF">PDF ↓</a>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-8 text-center text-muted">Ni računov.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
