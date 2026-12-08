@php use App\Models\WorkEvent; @endphp
<x-app-layout :title="'Obračun Astera '.$settlement->label()">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="page">Obračun Astera</h1>
            <p class="text-muted">{{ $settlement->label() }} · {{ plural($settlement->events_count, 'dogodek', 'dogodka', 'dogodki', 'dogodkov') }} · {{ WorkEvent::hours($settlement->minutes) }} h{{ $settlement->km ? ' · '.$settlement->km.' km' : '' }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($settlement->pdf_path)
                <a class="btn-quiet" target="_blank" href="{{ route('astera.settlements.pdf', $settlement) }}"><x-icon name="file" /> Odpri PDF</a>
                <a class="btn-primary" href="{{ route('astera.settlements.pdf', [$settlement, 'prenos' => 1]) }}"><x-icon name="download" /> Prenesi PDF evidence</a>
            @else
                <a class="btn-quiet" target="_blank" href="{{ route('astera.pdf', ['od' => $settlement->period_from->toDateString(), 'do' => $settlement->period_to->toDateString()]) }}"><x-icon name="file" /> PDF evidence</a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="card overflow-x-auto !p-0 lg:col-span-2">
            <table class="table">
                <thead><tr><th>ID</th><th>Datum</th><th>Dogodek</th><th>Kraj</th><th class="text-right">Ure</th><th class="text-right">Km</th><th>Opomba</th></tr></thead>
                <tbody>
                @foreach ($settlement->events as $e)
                    <tr><td class="text-xs text-muted">{{ $e->code }}</td><td class="whitespace-nowrap">{{ d($e->date) }}</td>
                        <td><span class="font-semibold">{{ $e->name }}</span><span class="block text-xs text-muted">{{ $e->type }}{{ $e->sport ? ' · '.$e->sport : '' }}</span></td>
                        <td>{{ $e->location }}</td><td class="text-right tabular-nums">{{ WorkEvent::hours($e->minutes) }}</td><td class="text-right">{{ $e->km ?: '' }}</td><td class="text-xs">{{ $e->note }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="space-y-6">
            <form method="POST" action="{{ route('astera.settlements.update', $settlement) }}" class="card space-y-3">
                @csrf @method('PUT')
                <h2 class="sec">Znesek in račun</h2>
                <p class="text-sm text-muted">Ko Astera sporoči znesek, ga vpiši. Račun izbereš med izdanimi ali pripraviš osnutek spodaj.</p>
                <div>
                    <label class="label" for="amount">Znesek (€)</label>
                    <input class="input text-right" id="amount" name="amount" inputmode="decimal" value="{{ old('amount', $settlement->amount_cents !== null ? money($settlement->amount_cents, false) : '') }}" placeholder="npr. 390,00">
                    @error('amount')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="invoice_id">Račun v Pisarni</label>
                    <select class="input" id="invoice_id" name="invoice_id">
                        <option value="">— ni —</option>
                        @foreach ($invoices as $inv)<option value="{{ $inv->id }}" @selected($settlement->invoice_id === $inv->id)>{{ $inv->number }} · {{ money($inv->total_cents) }}</option>@endforeach
                    </select>
                </div>
                @if (! $settlement->invoice_id)
                    <div>
                        <label class="label" for="invoice_number">ali številka računa (izven Pisarne)</label>
                        <input class="input" id="invoice_number" name="invoice_number" value="{{ old('invoice_number', $settlement->invoice_number) }}" placeholder="npr. 16/2026">
                    </div>
                @endif
                <div>
                    <label class="label" for="note">Opomba</label>
                    <textarea class="input" id="note" name="note" rows="2">{{ old('note', $settlement->note) }}</textarea>
                </div>
                <button class="btn-primary w-full"><x-icon name="check" /> Shrani</button>
            </form>

            @if ($settlement->invoice)
                <div class="card text-sm">
                    <h2 class="sec mb-2">Račun</h2>
                    <a class="link font-bold" href="{{ route('invoices.show', $settlement->invoice) }}">{{ $settlement->invoice->displayNumber() }}</a>
                    <span class="badge {{ $settlement->invoice->status->badgeClass() }}">{{ $settlement->invoice->status->label() }}</span>
                </div>
            @elseif (! $settlement->invoice_number && $settlement->amount_cents)
                <form method="POST" action="{{ route('astera.settlements.invoice', $settlement) }}" class="card space-y-3">
                    @csrf
                    <h2 class="sec">Osnutek računa</h2>
                    <p class="text-sm text-muted">Ena vrstica »Fotografiranje - Astera {{ $settlement->period_from->format('j.n.Y') }} – {{ $settlement->period_to->format('j.n.Y') }}« za {{ money($settlement->amount_cents) }}.</p>
                    <select class="input" name="customer_id" required>
                        @foreach ($customers as $c)<option value="{{ $c->id }}" @selected($c->id === $asteraId)>{{ $c->name }}</option>@endforeach
                    </select>
                    <button class="btn-secondary w-full"><x-icon name="receipt" /> Pripravi osnutek računa</button>
                </form>
            @endif

            @if (! $settlement->invoice_id && ! $settlement->invoice_number)
                <form method="POST" action="{{ route('astera.settlements.undo', $settlement) }}" class="card space-y-2" x-data="{ open: false }">
                    @csrf
                    <h2 class="sec">Razveljavi obračun</h2>
                    <button type="button" class="btn-quiet w-full" x-show="!open" @click="open = true">Razveljavi …</button>
                    <div x-cloak x-show="open" class="space-y-2">
                        <p class="text-sm text-muted">Dogodki se spet odprejo (lahko jih urediš), shranjeni PDF se izbriše.</p>
                        <textarea class="input" name="reason" rows="2" placeholder="Razlog (obvezen)" required minlength="5"></textarea>
                        <button class="btn-danger w-full">Razveljavi</button>
                    </div>
                </form>
            @endif

            <div class="card text-sm">
                <dl class="space-y-1">
                    @if ($settlement->sent_at)<div class="flex justify-between"><dt class="text-muted">Zabeležen</dt><dd>{{ d($settlement->sent_at, 'j.n.Y H:i') }}</dd></div>@endif
                    @if ($settlement->note)<div><dt class="text-muted">Opomba</dt><dd>{{ $settlement->note }}</dd></div>@endif
                </dl>
                @if ($audit->isNotEmpty())
                    <ul class="mt-2 space-y-1 border-t border-line-soft pt-2 text-muted">@foreach ($audit as $a)<li>{{ d($a->occurred_at, 'j.n.Y H:i') }} · {{ $a->actionLabel() }}</li>@endforeach</ul>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
