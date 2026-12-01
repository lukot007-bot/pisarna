<!DOCTYPE html><html lang="sl"><head><meta charset="utf-8">@include('pdf._styles')
<style>@page { margin: 13mm 17mm 18mm; } .footer { bottom: -10mm; } .rule { margin: 3mm 0 4mm; }
.t td { padding: 1.5pt 5pt; font-size: 8.2pt; line-height: 1.12; border-bottom: .5pt solid #ECEBE5; } .t th { padding: 3pt 5pt; }
.t tr.w td { background: #E3EBE2; } .t tr.we td { color: #9A9C92; }</style></head><body>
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
<table class="lines t" style="margin-top: 4mm;">
    <thead><tr><th style="width: 15%;">Datum</th><th style="width: 7%;">Dan</th><th style="width: 9%; text-align: center;">Mesto</th><th style="width: 9%; text-align: center;">Delal</th><th>Naloga</th></tr></thead>
    <tbody>
    @foreach ($rows as $r)
        <tr class="{{ $r['worked'] ? 'w' : ($r['date']->isWeekend() ? 'we' : '') }}">
            <td class="{{ $r['worked'] ? 'sb' : '' }}">{{ d($r['date']) }}</td><td>{{ $weekdays[$r['date']->isoWeekday()] }}</td>
            <td class="c">{{ $r['rota_position'] }}.</td><td class="c {{ $r['worked'] ? 'b acc' : '' }}">{{ $r['worked'] ? '1' : '0' }}</td>
            <td>{{ $r['description'] }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
<table style="width: 100%; margin-top: 5mm;"><tr>
    <td style="vertical-align: top;"><table class="totals" style="width: 70mm; margin: 0;">
        <tr><td>Št. dni dela</td><td class="num b">{{ $statement->days_worked }}</td></tr>
        <tr><td>Cena na {{ $rule->unit }}</td><td class="num">{{ money($price) }}</td></tr>
        <tr class="final"><td>Skupaj</td><td class="num acc">{{ money($statement->total_cents) }}</td></tr></table></td>
    <td style="width: 60mm; vertical-align: bottom;">@include('pdf._signature')</td>
</tr></table>
</body></html>
