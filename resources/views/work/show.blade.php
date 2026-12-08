@php
    $locked = $statement->isLocked();
    $invoice = $statement->invoice;
    $positions = collect(explode(',', $rule->rota_sequence))->map(fn ($p) => (int) $p)->unique()->sort()->values();
    $periodKey = $statement->periodKey();
@endphp
<x-app-layout :title="'Evidenca '.$statement->monthLabel()">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="page">
                {{ $statement->monthLabel() }}
                <span class="ml-2 badge align-middle {{ $locked ? 't-ink' : 't-warn' }}">{{ $locked ? 'Zaklenjen' : 'Osnutek' }}</span>
            </h1>
            <p class="text-muted">{{ $rule->name }} · {{ d($statement->period_from) }} – {{ d($statement->period_to) }} · {{ $statement->number }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a class="btn-quiet" href="{{ route('work.show', [$rule, $prev]) }}" aria-label="Prejšnje obdobje"><x-icon name="arrow-left" /><span class="hidden sm:inline">prejšnji</span></a>
            <a class="btn-quiet" href="{{ route('work.show', [$rule, $next]) }}" aria-label="Naslednje obdobje"><span class="hidden sm:inline">naslednji</span><x-icon name="arrow-right" /></a>
            <a class="btn-secondary" href="{{ route('work.pdf', [$rule, $periodKey]) }}" target="_blank">{{ $locked ? 'PDF obračuna' : 'Predogled PDF' }}</a>
            @if ($locked)<a class="btn-secondary" href="{{ route('work.pdf', [$rule, $periodKey, 'prenos' => 1]) }}">Prenesi</a>@endif
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 notice warn">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <form method="POST" action="{{ route('work.save', [$rule, $periodKey]) }}" x-data="{ dirty: false }" @input="dirty = true" @change="dirty = true">
                @csrf @method('PUT')
                <div class="card !p-0">
                    <div class="hidden grid-cols-[9.5rem_4.5rem_5.5rem_1fr_12rem] gap-3 border-b border-line px-4 py-2 text-[.72rem] font-bold tracking-[.08em] text-muted uppercase md:grid">
                        <span>Datum</span><span class="text-center">Delal</span><span>Mesto</span><span>Opis naloge</span><span>Na obračunu</span>
                    </div>
                    @foreach ($rows as $row)
                        @php $key = $row['date']->toDateString(); $weekend = $row['date']->isWeekend(); @endphp
                        <div @class([
                            'grid grid-cols-[1fr_auto_auto] items-center gap-x-3 gap-y-2 border-b border-line-soft px-4 py-2.5 md:grid-cols-[9.5rem_4.5rem_5.5rem_1fr_12rem]',
                            'bg-ok-soft/60' => $row['worked'],
                            'bg-paper/60' => ! $row['worked'] && $weekend,
                            'border-t-2 border-t-line' => $row['date']->isMonday(),
                        ])>
                            <div class="whitespace-nowrap">
                                <span class="inline-block w-8 text-xs font-semibold text-muted uppercase">{{ \App\Support\SlovenianDate::weekday($row['date']) }}</span><span class="font-semibold tabular-nums">{{ d($row['date']) }}</span>
                            </div>
                            <div class="text-center">
                                @if ($locked)
                                    <span class="font-bold">{{ $row['worked'] ? '1' : '0' }}</span>
                                @else
                                    <input type="hidden" name="days[{{ $key }}][worked]" value="0">
                                    <label class="inline-flex cursor-pointer items-center gap-1.5 text-sm md:gap-0">
                                        <input type="checkbox" class="h-6 w-6" name="days[{{ $key }}][worked]" value="1" @checked(old("days.$key.worked", $row['worked']))>
                                        <span class="md:sr-only">Delal</span>
                                    </label>
                                @endif
                            </div>
                            <div>
                                @if ($locked)
                                    <span class="text-sm">{{ $row['rota_position'] ? $row['rota_position'].'. mesto' : '' }}</span>
                                @else
                                    <select class="input !w-[4.5rem] !min-h-0 !px-2 !py-1.5" name="days[{{ $key }}][rota_position]" aria-label="Mesto v vrsti">
                                        <option value=""></option>
                                        @foreach ($positions as $p)<option value="{{ $p }}" @selected((int) old("days.$key.rota_position", $row['rota_position']) === $p)>{{ $p }}.</option>@endforeach
                                    </select>
                                    @if ($row['rota_default'] !== null && $row['rota_position'] !== $row['rota_default'])<span class="ml-1 text-xs font-bold text-warn" title="Po razporedu: {{ $row['rota_default'] }}">!</span>@endif
                                @endif
                            </div>
                            <div class="col-span-3 md:col-span-1">
                                @if ($locked)
                                    <span class="text-sm">{{ $row['description'] }}</span>
                                @else
                                    <input class="input !min-h-0 !py-1.5" name="days[{{ $key }}][description]" value="{{ old("days.$key.description", $row['description']) }}" maxlength="255" placeholder="opis, npr. popkast, svet" aria-label="Opis naloge">
                                @endif
                            </div>
                            <div class="hidden truncate text-xs text-muted md:block">{{ $row['task'] }}</div>
                        </div>
                    @endforeach
                </div>
                @unless ($locked)
                    <div class="sticky bottom-[4.6rem] z-10 mt-3 flex items-center gap-3 bg-paper/95 py-2 md:bottom-0">
                        <button class="btn-primary"><x-icon name="check" /> Shrani evidenco</button>
                        <span class="text-sm text-warn" x-cloak x-show="dirty">Neshranjene spremembe</span>
                    </div>
                @endunless
            </form>
        </div>

        <div class="space-y-6">
            <div class="card">
                <h2 class="sec mb-3">Obračun</h2>
                <dl class="space-y-1 text-sm">
                    <div class="flex justify-between"><dt>Št. dni dela</dt><dd class="font-semibold">{{ $locked ? $statement->days_worked : $daysWorked }}</dd></div>
                    <div class="flex justify-between"><dt>Cena na {{ $rule->unit }}</dt><dd>{{ money($locked ? $statement->price_cents : $rule->price_cents) }}</dd></div>
                    <div class="flex justify-between border-t pt-1 text-base font-semibold"><dt>Skupaj</dt><dd>{{ money($locked ? $statement->total_cents : $daysWorked * $rule->price_cents) }}</dd></div>
                </dl>
                @if ($locked)
                    <p class="mt-2 text-xs text-muted">Zaklenjen {{ d($statement->locked_at, 'j.n.Y H:i') }}; cena je zamrznjena.</p>
                @endif
            </div>

            @unless ($locked)
                <form method="POST" action="{{ route('work.lock', [$rule, $periodKey]) }}" class="card space-y-2"
                      onsubmit="return confirm('Zaklenem obračun {{ $statement->number }}? Pred tem shrani evidenco.')">
                    @csrf
                    <h2 class="sec">Zaklep</h2>
                    <p class="text-sm text-muted">Zaklep zamrzne dneve in ceno ter shrani PDF obračuna. Nato lahko ustvariš račun.</p>
                    <button class="btn-primary w-full">Zakleni obračun</button>
                </form>
            @else
                <div class="card space-y-3">
                    <h2 class="sec">Račun</h2>
                    @if ($invoice && $invoice->status !== \App\Enums\InvoiceStatus::Cancelled)
                        <p class="text-sm">
                            <a class="link" href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number ? 'Račun '.$invoice->number : 'Osnutek računa' }}</a>
                            · <span class="badge {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span>
                        </p>
                    @else
                        <form method="POST" action="{{ route('work.invoice', [$rule, $periodKey]) }}">
                            @csrf<button class="btn-primary w-full" @disabled($statement->days_worked < 1)>Ustvari račun</button>
                        </form>
                        <p class="text-xs text-muted">{{ $rule->line_description }}, {{ $statement->days_worked }} × {{ money($statement->price_cents) }}, zadeva »{{ $statement->monthLabel() }}«.</p>
                    @endif
                </div>

                @if (! $invoice || $invoice->isDraft() || $invoice->status === \App\Enums\InvoiceStatus::Cancelled)
                    <form method="POST" action="{{ route('work.reopen', [$rule, $periodKey]) }}" class="card space-y-3" x-data="{ open: false }">
                        @csrf
                        <h2 class="sec">Ponovno odpri</h2>
                        <button type="button" class="btn-secondary w-full" x-show="!open" @click="open = true">Odpri obračun …</button>
                        <div x-cloak x-show="open" class="space-y-2">
                            <textarea class="input" name="reason" rows="2" placeholder="Razlog (obvezen)" required minlength="5"></textarea>
                            @if ($invoice && $invoice->isDraft())<p class="text-xs text-warn">Osnutek računa bo izbrisan.</p>@endif
                            <button class="btn-danger w-full">Odpri</button>
                        </div>
                    </form>
                @endif
            @endunless

            <div class="card text-sm">
                <h2 class="sec mb-2">Obdobja</h2>
                <ul class="space-y-1">
                    @foreach ($recent as $s)
                        <li class="flex justify-between">
                            <a class="link" href="{{ route('work.show', [$rule, $s->periodKey()]) }}">{{ $s->monthLabel() }}</a>
                            <span class="text-muted">{{ $s->isLocked() ? plural($s->days_worked, 'dan', 'dneva', 'dnevi', 'dni').' · '.money($s->total_cents) : 'osnutek' }}{{ $s->invoice?->number ? ' · '.$s->invoice->number : '' }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-3 border-t pt-2">
                    <a class="link" href="{{ route('work.rules.edit', $rule) }}">Uredi pravilo</a>
                    @if ($rules->count() > 1)
                        @foreach ($rules->where('id', '!=', $rule->id) as $r) · <a class="link" href="{{ route('work.show', [$r, $periodKey]) }}">{{ $r->name }}</a>@endforeach
                    @endif
                </div>
            </div>

            @if ($audit->isNotEmpty())
                <div class="card text-sm">
                    <h2 class="sec mb-2">Zgodovina</h2>
                    <ul class="space-y-1 text-muted">@foreach ($audit as $a)<li>{{ d($a->occurred_at, 'j.n.Y H:i') }} · {{ $a->actionLabel() }}@if ($a->action === 'statement.reopened') – {{ $a->data['reason'] ?? '' }}@endif</li>@endforeach</ul>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
