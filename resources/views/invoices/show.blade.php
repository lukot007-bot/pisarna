@php $c = $invoice->customerData(); @endphp
<x-app-layout :title="'Račun '.$invoice->displayNumber()">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="page">
                {{ $invoice->number ? 'Račun '.$invoice->number : 'Osnutek računa' }}
                <span class="ml-2 badge align-middle {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span>
                @if ($invoice->isOverdue())<span class="badge t-warn align-middle">Zapadel</span>@endif
            </h1>
            <p class="text-muted">{{ $c['name'] ?? '' }} · {{ money($invoice->total_cents) }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($invoice->isDraft())
                <a href="{{ route('invoices.edit', $invoice) }}" class="btn-secondary">Uredi</a>
                <a href="{{ route('invoices.preview', $invoice) }}" target="_blank" class="btn-secondary">Predogled PDF</a>
            @else
                <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank" class="btn-secondary">Odpri PDF</a>
                <a href="{{ route('invoices.pdf', [$invoice, 'prenos' => 1]) }}" class="btn-primary">Prenesi PDF</a>
            @endif
            <form method="POST" action="{{ route('invoices.duplicate', $invoice) }}">@csrf<button class="btn-secondary">Kopiraj v nov osnutek</button></form>
        </div>
    </div>

    @if ($invoice->status === \App\Enums\InvoiceStatus::Cancelled)
        <div class="mb-4 notice warn">
            <strong>Storniran {{ d($invoice->cancelled_at, 'j.n.Y H:i') }}.</strong> Razlog: {{ $invoice->cancel_reason }}
            @if ($invoice->cancel_notice_path)
                · <a class="underline" href="{{ route('invoices.cancel-notice', $invoice) }}" target="_blank">Obvestilo o stornu (PDF)</a>
                · <a class="underline" href="{{ route('invoices.cancel-notice', [$invoice, 'prenos' => 1]) }}">Prenesi obvestilo</a>
            @endif
            @if ($invoice->replacement)
                · Nadomešča ga <a class="underline" href="{{ route('invoices.show', $invoice->replacement) }}">{{ $invoice->replacement->displayNumber() }}</a>
            @endif
        </div>
    @endif
    @if ($invoice->replaces)
        <div class="mb-4 notice warn">
            Nadomešča storniran račun <a class="underline" href="{{ route('invoices.show', $invoice->replaces) }}">{{ $invoice->replaces->number }}</a>.
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="card">
                <dl class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm md:grid-cols-3">
                    <div><dt class="text-muted">Datum izdaje</dt><dd>{{ d($invoice->issue_date) }}</dd></div>
                    <div><dt class="text-muted">Rok plačila</dt><dd>{{ d($invoice->due_date) }}</dd></div>
                    <div><dt class="text-muted">Opr. storitve</dt><dd>{{ $invoice->serviceText() ?? '—' }}</dd></div>
                    <div><dt class="text-muted">Zadeva</dt><dd>{{ $invoice->subject ?? '—' }}</dd></div>
                    <div><dt class="text-muted">Referenca</dt><dd class="font-mono">{{ $invoice->rf_reference ?? 'ob izdaji' }}</dd></div>
                    @if ($invoice->paid_at)<div><dt class="text-muted">Plačan</dt><dd>{{ d($invoice->paid_at) }}</dd></div>@endif
                </dl>
                <div class="mt-4 border-t border-line-soft pt-3 text-sm">
                    <div class="font-medium">{{ $c['name'] ?? '' }}</div>
                    <div>{{ $c['address'] ?? '' }}, {{ trim(($c['postal_code'] ?? '').' '.($c['city'] ?? '')) }}</div>
                    <div class="text-muted">{{ \App\Models\Customer::taxLineFor($c['tax_number'] ?? null, (bool) ($c['is_vat_payer'] ?? false), $c['country'] ?? 'SI') }}</div>
                    @if ($invoice->isDraft())<p class="mt-1 text-xs text-muted">Podatki naročnika se zamrznejo ob izdaji.</p>@endif
                </div>
            </div>

            <div class="card overflow-x-auto !p-0">
                <table class="table">
                    <thead><tr><th>Storitev</th><th>Enota</th><th class="text-right">Cena</th><th class="text-right">Št. enot</th>
                        @if ($invoice->hasLineDiscounts())<th class="text-right">Popust</th>@endif
                        <th class="text-right">Skupaj</th></tr></thead>
                    <tbody>
                    @foreach ($invoice->lines as $line)
                        <tr>
                            <td>{{ $line->description }}</td><td>{{ $line->unit }}</td>
                            <td class="text-right tabular-nums">{{ money($line->unit_price_cents) }}</td>
                            <td class="text-right tabular-nums">{{ qty($line->quantity_milli) }}</td>
                            @if ($invoice->hasLineDiscounts())<td class="text-right">{{ $line->discount_bp ? pct($line->discount_bp) : '' }}</td>@endif
                            <td class="text-right tabular-nums">{{ money($line->amount_cents) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <div class="ml-auto max-w-xs space-y-1 p-4 text-sm">
                    <div class="flex justify-between"><span>Skupni znesek</span><span class="tabular-nums">{{ money($invoice->subtotal_cents) }}</span></div>
                    <div class="flex justify-between"><span>Popust {{ pct($invoice->discount_bp) }}</span><span class="tabular-nums">{{ $invoice->discount_cents ? '−'.money($invoice->discount_cents) : money(0) }}</span></div>
                    <div class="flex justify-between border-t pt-1 font-semibold"><span>Končni znesek</span><span class="tabular-nums">{{ money($invoice->total_cents) }}</span></div>
                </div>
            </div>

            @if ($invoice->internal_note)
                <div class="card text-sm"><span class="text-muted">Interna opomba:</span> {{ $invoice->internal_note }}</div>
            @endif
        </div>

        <div class="space-y-6">
            @if ($invoice->isDraft())
                <div class="card space-y-3">
                    <h2 class="sec">Izdaja</h2>
                    @if ($problems)
                        <ul class="list-inside list-disc text-sm text-warn">@foreach ($problems as $p)<li>{{ $p }}</li>@endforeach</ul>
                    @else
                        <p class="text-sm text-muted">Ob izdaji se dodeli naslednja številka, PDF se shrani in računa ni več mogoče spreminjati.</p>
                        <form method="POST" action="{{ route('invoices.issue', $invoice) }}" onsubmit="return confirm('Izdam račun? Tega ni mogoče razveljaviti (samo stornirati).')">
                            @csrf<button class="btn-primary w-full">Izdaj račun</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('invoices.destroy', $invoice) }}" onsubmit="return confirm('Izbrišem osnutek?')">
                        @csrf @method('DELETE')<button class="link text-sm text-warn">Izbriši osnutek</button>
                    </form>
                </div>
            @endif

            @if ($invoice->status === \App\Enums\InvoiceStatus::Issued)
                <form method="POST" action="{{ route('invoices.paid', $invoice) }}" class="card space-y-3">
                    @csrf
                    <h2 class="sec">Plačilo</h2>
                    <div>
                        <label class="label">Datum plačila</label>
                        <input class="input" type="date" name="paid_at" value="{{ today()->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" required>
                        @error('paid_at')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <button class="btn-primary w-full">Označi kot plačan</button>
                </form>

                <form method="POST" action="{{ route('invoices.cancel', $invoice) }}" class="card space-y-3" x-data="{ open: false }">
                    @csrf
                    <h2 class="sec">Storno</h2>
                    <button type="button" class="btn-secondary w-full" x-show="!open" @click="open = true">Storniraj račun …</button>
                    <div x-cloak x-show="open" class="space-y-3">
                        <div>
                            <label class="label">Razlog (obvezen)</label>
                            <textarea class="input" name="reason" rows="2" required minlength="5">{{ old('reason') }}</textarea>
                            @error('reason')<p class="error">{{ $message }}</p>@enderror
                        </div>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="with_notice" value="1" checked> Pripravi obvestilo o stornu (PDF) za kupca</label>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="create_new" value="1" checked> Ustvari nov osnutek z istimi vrsticami</label>
                        <button class="btn-danger w-full" onclick="return confirm('Storniram račun {{ $invoice->number }}?')">Storniraj</button>
                    </div>
                </form>
            @endif

            @if ($invoice->status === \App\Enums\InvoiceStatus::Paid)
                <form method="POST" action="{{ route('invoices.unpaid', $invoice) }}" class="card space-y-2" onsubmit="return confirm('Prekličem oznako plačila?')">
                    @csrf
                    <h2 class="sec">Plačilo</h2>
                    <p class="text-sm text-muted">Plačan {{ d($invoice->paid_at) }}.</p>
                    <button class="link text-sm">Prekliči oznako plačila</button>
                </form>
            @endif

            @if ($audit->isNotEmpty())
                <div class="card text-sm">
                    <h2 class="sec mb-2">Zgodovina</h2>
                    <ul class="space-y-1 text-muted">@foreach ($audit as $a)<li>{{ d($a->occurred_at, 'j.n.Y H:i') }} · {{ $a->actionLabel() }}</li>@endforeach</ul>
                    @if ($invoice->pdf_sha256)<p class="mt-2 break-all font-mono text-xs text-muted">SHA-256 PDF: {{ $invoice->pdf_sha256 }}</p>@endif
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
