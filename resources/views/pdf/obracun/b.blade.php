<!DOCTYPE html><html lang="sl"><head><meta charset="utf-8">@include('pdf._styles')
<style>@page { margin: 13mm 17mm 18mm; } .footer { bottom: -10mm; } .rule { margin: 3mm 0 4mm; } .cal { width: 100%; border-collapse: separate; border-spacing: 2pt; } .cal th { font-size: 6.8pt; color: #64665D; text-transform: uppercase; letter-spacing: 1pt; padding: 2pt; text-align: left; }
.cal td { height: 10.5mm; vertical-align: top; padding: 2pt 3pt; border-radius: 3pt; background: #F3F2EC; font-size: 7pt; }
.cal td.on { background: #3F5E45; color: #fff; } .cal td.off { background: #fff; } .cal .n { font-weight: bold; font-size: 9pt; } .cal .p { float: right; font-size: 6.4pt; opacity: .8; }
.list td { padding: 1.4pt 4pt; border-bottom: .5pt solid #ECEBE5; font-size: 7.9pt; line-height: 1.1; }</style></head><body>
@php
    // Pomožni podatki za vse različice
    $worked = $rows->where('worked', true);
    $weekdays = ['', 'pon', 'tor', 'sre', 'čet', 'pet', 'sob', 'ned'];
    $price = $statement->price_cents ?? $rule->price_cents;
@endphp
@include('pdf._footer')
@include('pdf._header', ['docTitle' => 'OBRAČUN', 'docNumber' => $statement->number])
@include('pdf._recipient', ['recipientLabel' => 'Podjetje', 'customer' => ['name' => $rule->statement_label], 'meta' => [
    'Termini dela za mesec' => $month, 'Obdobje' => d($statement->period_from).' – '.d($statement->period_to),
    'Kraj in datum' => ($issuer['invoice_place'] ?? 'Ljubljana').', '.d($statement->document_date)], 'boldMeta' => ['Termini dela za mesec']])
@php
    $start = $statement->period_from->copy()->startOfWeek(); $end = $statement->period_to->copy()->endOfWeek();
    $byDate = $rows->keyBy(fn ($r) => $r['date']->toDateString());
@endphp
<table class="cal" style="margin-top: 5mm;">
    <thead><tr>@foreach (['pon','tor','sre','čet','pet','sob','ned'] as $w)<th>{{ $w }}</th>@endforeach</tr></thead>
    <tbody>
    @for ($d = $start->copy(); $d->lte($end); )
        <tr>
        @for ($i = 0; $i < 7; $i++, $d->addDay())
            @php $r = $byDate[$d->toDateString()] ?? null; @endphp
            <td class="{{ ! $r ? 'off' : ($r['worked'] ? 'on' : '') }}">
                @if ($r)<span class="p">{{ $r['rota_position'] }}.</span><span class="n">{{ $d->format('j.n.') }}</span><br>{{ \Illuminate\Support\Str::limit((string) $r['description'], 22) }}@endif
            </td>
        @endfor
        </tr>
    @endfor
    </tbody>
</table>
<table style="width: 100%; margin-top: 5mm;"><tr>
    <td style="width: 60%; vertical-align: top;">
        <div class="caps">Opravljeni termini</div>
        <table class="list" style="width: 100%; margin-top: 1mm;">
            @foreach ($worked as $r)<tr><td style="width: 22%;" class="sb">{{ d($r['date']) }}</td><td style="width: 10%;" class="muted">{{ $r['rota_position'] }}.</td><td>{{ $r['description'] }}</td></tr>@endforeach
        </table>
    </td>
    <td style="vertical-align: top; padding-left: 8mm;">
        <table style="width: 100%;">
            <tr><td style="padding: 2pt 0;">Št. dni dela</td><td class="num b">{{ $statement->days_worked }}</td></tr>
            <tr><td style="padding: 2pt 0;">Cena na {{ $rule->unit }}</td><td class="num">{{ money($price) }}</td></tr>
            <tr><td class="b" style="padding: 5pt 0; border-top: 1.2pt solid #23251F; font-size: 11pt;">Skupaj</td><td class="num b acc" style="padding: 5pt 0; border-top: 1.2pt solid #23251F; font-size: 11pt;">{{ money($statement->total_cents) }}</td></tr>
        </table>
        <div style="margin-top: 8mm;">@include('pdf._signature')</div>
    </td>
</tr></table>
</body></html>
