@php use App\Enums\QuoteStatus; @endphp
<x-app-layout :title="'Ponudba '.$quote->number">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="page">
                Ponudba {{ $quote->number }}
                <span class="ml-2 badge align-middle {{ $quote->statusClass() }}">{{ $quote->statusLabel() }}</span>
            </h1>
            <p class="text-muted">{{ $quote->customer?->name }} · {{ money($quote->total_cents) }} · velja do {{ d($quote->valid_until) }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($quote->isEditable())<a href="{{ route('quotes.edit', $quote) }}" class="btn-secondary">Uredi</a>@endif
            <a href="{{ route('quotes.pdf', $quote) }}" target="_blank" class="btn-secondary">Odpri PDF</a>
            <a href="{{ route('quotes.pdf', [$quote, 'prenos' => 1]) }}" class="btn-primary">Prenesi PDF</a>
            <form method="POST" action="{{ route('quotes.duplicate', $quote) }}">@csrf<button class="btn-secondary">Kopiraj</button></form>
        </div>
    </div>

    @if ($quote->invoice)
        <div class="mb-4 notice ok">
            Pretvorjena v račun: <a class="underline" href="{{ route('invoices.show', $quote->invoice) }}">{{ $quote->invoice->number ?? 'osnutek računa' }}</a>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="card overflow-x-auto !p-0">
                <table class="table">
                    <thead><tr><th>Storitev</th><th>Enota</th><th class="text-right">Cena</th><th class="text-right">Št. enot</th>
                        @if ($quote->hasLineDiscounts())<th class="text-right">Popust</th>@endif<th class="text-right">Skupaj</th></tr></thead>
                    <tbody>
                    @foreach ($quote->lines as $line)
                        <tr>
                            <td>{{ $line->description }}</td><td>{{ $line->unit }}</td>
                            <td class="text-right tabular-nums">{{ money($line->unit_price_cents) }}</td>
                            <td class="text-right tabular-nums">{{ qty($line->quantity_milli) }}</td>
                            @if ($quote->hasLineDiscounts())<td class="text-right">{{ $line->discount_bp ? pct($line->discount_bp) : '' }}</td>@endif
                            <td class="text-right tabular-nums">{{ money($line->amount_cents) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <div class="ml-auto max-w-xs space-y-1 p-4 text-sm">
                    <div class="flex justify-between"><span>Skupni znesek</span><span class="tabular-nums">{{ money($quote->subtotal_cents) }}</span></div>
                    <div class="flex justify-between"><span>Popust {{ pct($quote->discount_bp) }}</span><span class="tabular-nums">{{ $quote->discount_cents ? '−'.money($quote->discount_cents) : money(0) }}</span></div>
                    <div class="flex justify-between border-t pt-1 font-semibold"><span>Končni znesek</span><span class="tabular-nums">{{ money($quote->total_cents) }}</span></div>
                </div>
            </div>
            @if ($quote->note || $quote->terms)
                <div class="card grid grid-cols-1 gap-4 text-sm md:grid-cols-2">
                    <div><h2 class="sec mb-1">Opomba</h2><p class="whitespace-pre-line text-ink">{{ $quote->note ?: '—' }}</p></div>
                    <div><h2 class="sec mb-1">Pogoji</h2><p class="whitespace-pre-line text-ink">{{ $quote->terms ?: '—' }}</p></div>
                </div>
            @endif
            @if ($quote->internal_note)<div class="card text-sm"><span class="text-muted">Interna opomba:</span> {{ $quote->internal_note }}</div>@endif
        </div>

        <div class="space-y-6">
            @unless ($quote->invoice_id)
                <div class="card space-y-3">
                    <h2 class="sec">Stanje</h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach ([['sent', 'Poslana'], ['accepted', 'Sprejeta'], ['rejected', 'Zavrnjena'], ['draft', 'Osnutek']] as [$st, $label])
                            @if ($quote->status->value !== $st)
                                <form method="POST" action="{{ route('quotes.status', $quote) }}">@csrf<input type="hidden" name="status" value="{{ $st }}"><button class="btn-secondary">{{ $label }}</button></form>
                            @endif
                        @endforeach
                    </div>
                    @if ($quote->status !== QuoteStatus::Rejected)
                        <form method="POST" action="{{ route('quotes.convert', $quote) }}" onsubmit="return confirm('Pripravim osnutek računa iz ponudbe {{ $quote->number }}?')">
                            @csrf<button class="btn-primary w-full">Pretvori v račun</button>
                        </form>
                    @endif
                    @if ($quote->status === QuoteStatus::Draft)
                        <form method="POST" action="{{ route('quotes.destroy', $quote) }}" onsubmit="return confirm('Izbrišem ponudbo?')">
                            @csrf @method('DELETE')<button class="link text-sm text-warn">Izbriši ponudbo</button>
                        </form>
                    @endif
                </div>
            @endunless
            <div class="card text-sm">
                <dl class="space-y-1">
                    <div class="flex justify-between"><dt class="text-muted">Datum</dt><dd>{{ d($quote->issue_date) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Velja do</dt><dd>{{ d($quote->valid_until) }}</dd></div>
                    @if ($quote->sent_at)<div class="flex justify-between"><dt class="text-muted">Poslana</dt><dd>{{ d($quote->sent_at) }}</dd></div>@endif
                    @if ($quote->decided_at)<div class="flex justify-between"><dt class="text-muted">Odločeno</dt><dd>{{ d($quote->decided_at) }}</dd></div>@endif
                </dl>
                @if ($audit->isNotEmpty())
                    <ul class="mt-3 space-y-1 border-t pt-2 text-muted">@foreach ($audit as $a)<li>{{ d($a->occurred_at, 'j.n.Y H:i') }} · {{ $a->summary }}</li>@endforeach</ul>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
