@php
    $locked = $statement->isLocked();
    $invoice = $statement->invoice;
    $positions = collect(explode(',', $rule->rota_sequence))->map(fn ($p) => (int) $p)->unique()->sort()->values();
    $periodKey = $statement->periodKey();
@endphp
<x-app-layout :title="'Evidenca '.$statement->monthLabel()">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">
                {{ $statement->monthLabel() }}
                <span class="ml-2 rounded px-2 py-0.5 align-middle text-sm font-medium {{ $locked ? 'bg-slate-800 text-white' : 'bg-amber-100 text-amber-800' }}">{{ $locked ? 'Zaklenjen' : 'Osnutek' }}</span>
            </h1>
            <p class="text-slate-600">{{ $rule->name }} · {{ d($statement->period_from) }} – {{ d($statement->period_to) }} · {{ $statement->number }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a class="btn-secondary" href="{{ route('work.show', [$rule, $prev]) }}">← prejšnji</a>
            <a class="btn-secondary" href="{{ route('work.show', [$rule, $next]) }}">naslednji →</a>
            <a class="btn-secondary" href="{{ route('work.pdf', [$rule, $periodKey]) }}" target="_blank">{{ $locked ? 'PDF obračuna' : 'Predogled PDF' }}</a>
            @if ($locked)<a class="btn-secondary" href="{{ route('work.pdf', [$rule, $periodKey, 'prenos' => 1]) }}">Prenesi</a>@endif
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <form method="POST" action="{{ route('work.save', [$rule, $periodKey]) }}" x-data="{ dirty: false }" @input="dirty = true" @change="dirty = true">
                @csrf @method('PUT')
                <div class="card overflow-x-auto !p-0">
                    <table class="table">
                        <thead><tr><th>Datum</th><th class="text-center">Delal</th><th>Mesto</th><th>Opis naloge</th><th class="hidden md:table-cell">Na obračunu</th></tr></thead>
                        <tbody>
                        @foreach ($rows as $row)
                            @php $key = $row['date']->toDateString(); $weekend = $row['date']->isWeekend(); @endphp
                            <tr class="{{ $row['worked'] ? 'bg-green-50' : ($weekend ? 'bg-slate-50' : '') }} {{ $row['date']->isMonday() ? 'border-t-2 border-slate-300' : '' }}">
                                <td class="whitespace-nowrap">
                                    <span class="inline-block w-8 text-xs text-slate-500">{{ \App\Support\SlovenianDate::weekday($row['date']) }}</span>{{ d($row['date']) }}
                                </td>
                                <td class="text-center">
                                    @if ($locked)
                                        {{ $row['worked'] ? '1' : '0' }}
                                    @else
                                        <input type="hidden" name="days[{{ $key }}][worked]" value="0">
                                        <input type="checkbox" class="h-5 w-5" name="days[{{ $key }}][worked]" value="1" @checked(old("days.$key.worked", $row['worked']))>
                                    @endif
                                </td>
                                <td>
                                    @if ($locked)
                                        {{ $row['rota_position'] }}
                                    @else
                                        <select class="input !w-16 !px-2 !py-1" name="days[{{ $key }}][rota_position]">
                                            <option value=""></option>
                                            @foreach ($positions as $p)<option value="{{ $p }}" @selected((int) old("days.$key.rota_position", $row['rota_position']) === $p)>{{ $p }}</option>@endforeach
                                        </select>
                                        @if ($row['rota_default'] !== null && $row['rota_position'] !== $row['rota_default'])<span class="text-xs text-amber-700" title="Po razporedu: {{ $row['rota_default'] }}">!</span>@endif
                                    @endif
                                </td>
                                <td class="w-full">
                                    @if ($locked)
                                        {{ $row['description'] }}
                                    @else
                                        <input class="input !py-1" name="days[{{ $key }}][description]" value="{{ old("days.$key.description", $row['description']) }}" maxlength="255" placeholder="npr. popkast, svet">
                                    @endif
                                </td>
                                <td class="hidden whitespace-nowrap text-xs text-slate-500 md:table-cell">{{ $row['task'] }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @unless ($locked)
                    <div class="sticky bottom-0 mt-3 flex items-center gap-3 bg-slate-50/90 py-2">
                        <button class="btn-primary">Shrani evidenco</button>
                        <span class="text-sm text-amber-700" x-cloak x-show="dirty">Neshranjene spremembe</span>
                    </div>
                @endunless
            </form>
        </div>

        <div class="space-y-6">
            <div class="card">
                <h2 class="mb-3 font-semibold">Obračun</h2>
                <dl class="space-y-1 text-sm">
                    <div class="flex justify-between"><dt>Št. dni dela</dt><dd class="font-semibold">{{ $locked ? $statement->days_worked : $daysWorked }}</dd></div>
                    <div class="flex justify-between"><dt>Cena na {{ $rule->unit }}</dt><dd>{{ money($locked ? $statement->price_cents : $rule->price_cents) }}</dd></div>
                    <div class="flex justify-between border-t pt-1 text-base font-semibold"><dt>Skupaj</dt><dd>{{ money($locked ? $statement->total_cents : $daysWorked * $rule->price_cents) }}</dd></div>
                </dl>
                @if ($locked)
                    <p class="mt-2 text-xs text-slate-500">Zaklenjen {{ d($statement->locked_at, 'j.n.Y H:i') }}; cena je zamrznjena.</p>
                @endif
            </div>

            @unless ($locked)
                <form method="POST" action="{{ route('work.lock', [$rule, $periodKey]) }}" class="card space-y-2"
                      onsubmit="return confirm('Zaklenem obračun {{ $statement->number }}? Pred tem shrani evidenco.')">
                    @csrf
                    <h2 class="font-semibold">Zaklep</h2>
                    <p class="text-sm text-slate-600">Zaklep zamrzne dneve in ceno ter shrani PDF obračuna. Nato lahko ustvariš račun.</p>
                    <button class="btn-primary w-full">Zakleni obračun</button>
                </form>
            @else
                <div class="card space-y-3">
                    <h2 class="font-semibold">Račun</h2>
                    @if ($invoice && $invoice->status !== \App\Enums\InvoiceStatus::Cancelled)
                        <p class="text-sm">
                            <a class="link" href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number ? 'Račun '.$invoice->number : 'Osnutek računa' }}</a>
                            · <span class="rounded px-2 py-0.5 text-xs {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span>
                        </p>
                    @else
                        <form method="POST" action="{{ route('work.invoice', [$rule, $periodKey]) }}">
                            @csrf<button class="btn-primary w-full" @disabled($statement->days_worked < 1)>Ustvari račun</button>
                        </form>
                        <p class="text-xs text-slate-500">{{ $rule->line_description }}, {{ $statement->days_worked }} × {{ money($statement->price_cents) }}, zadeva »{{ $statement->monthLabel() }}«.</p>
                    @endif
                </div>

                @if (! $invoice || $invoice->isDraft() || $invoice->status === \App\Enums\InvoiceStatus::Cancelled)
                    <form method="POST" action="{{ route('work.reopen', [$rule, $periodKey]) }}" class="card space-y-3" x-data="{ open: false }">
                        @csrf
                        <h2 class="font-semibold">Ponovno odpri</h2>
                        <button type="button" class="btn-secondary w-full" x-show="!open" @click="open = true">Odpri obračun …</button>
                        <div x-cloak x-show="open" class="space-y-2">
                            <textarea class="input" name="reason" rows="2" placeholder="Razlog (obvezen)" required minlength="5"></textarea>
                            @if ($invoice && $invoice->isDraft())<p class="text-xs text-amber-700">Osnutek računa bo izbrisan.</p>@endif
                            <button class="btn-danger w-full">Odpri</button>
                        </div>
                    </form>
                @endif
            @endunless

            <div class="card text-sm">
                <h2 class="mb-2 font-semibold">Obdobja</h2>
                <ul class="space-y-1">
                    @foreach ($recent as $s)
                        <li class="flex justify-between">
                            <a class="link" href="{{ route('work.show', [$rule, $s->periodKey()]) }}">{{ $s->monthLabel() }}</a>
                            <span class="text-slate-500">{{ $s->isLocked() ? $s->days_worked.' dni · '.money($s->total_cents) : 'osnutek' }}{{ $s->invoice?->number ? ' · '.$s->invoice->number : '' }}</span>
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
                    <h2 class="mb-2 font-semibold">Zgodovina</h2>
                    <ul class="space-y-1 text-slate-600">@foreach ($audit as $a)<li>{{ d($a->occurred_at, 'j.n.Y H:i') }} · {{ $a->actionLabel() }}@if ($a->action === 'statement.reopened') – {{ $a->data['reason'] ?? '' }}@endif</li>@endforeach</ul>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
