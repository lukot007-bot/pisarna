<!DOCTYPE html><html lang="sl"><head><meta charset="utf-8">@include('pdf._styles')
<style>@page { margin: 13mm 17mm 18mm; } .footer { bottom: -10mm; } .rule { margin: 3mm 0 4mm; }
.g { width: 120mm; margin: 4mm auto 0; border: 1.2pt solid #23251F; } .g th { background: #F3F2EC; font-size: 7pt; text-transform: uppercase; letter-spacing: .8pt; padding: 3pt; border: .6pt solid #23251F; border-bottom: 1.2pt solid #23251F; }
.g td { border: .5pt solid #B8B6AD; padding: .8pt 4pt; text-align: center; font-size: 7.9pt; line-height: 1.05; }
.sum { width: 120mm; margin: 4mm auto 0; border: 1.2pt solid #23251F; } .sum td { border: .5pt solid #B8B6AD; padding: 2pt 6pt; }</style></head><body>
@php
    // Pomožni podatki za vse različice
    $worked = $rows->where('worked', true);
    $weekdays = ['', 'pon', 'tor', 'sre', 'čet', 'pet', 'sob', 'ned'];
    $price = $statement->price_cents ?? $rule->price_cents;
@endphp
@include('pdf._footer')
@include('pdf._header', ['docTitle' => 'OBRAČUN', 'docNumber' => $statement->number])
<table style="width: 100%;"><tr>
    <td style="vertical-align: top; font-size: 10pt;">Podjetje: <span class="b">{{ $rule->statement_label }}</span><br>Termini dela za mesec: <span class="b">{{ $month }}</span></td>
    <td class="r" style="vertical-align: top;">{{ $issuer['invoice_place'] ?? 'Ljubljana' }}, {{ d($statement->document_date) }}<br><span class="muted">Št. dokumenta:</span> {{ $statement->number }}</td>
</tr></table>
<table class="g">
    <thead><tr><th style="width: 26%;">Datum</th><th style="width: 12%;">Delal</th><th>Naloga</th></tr></thead>
    <tbody>
    @foreach ($rows as $r)
        <tr><td class="{{ $r['worked'] ? 'sb' : '' }}">{{ d($r['date']) }}</td><td class="{{ $r['worked'] ? 'b acc' : '' }}">{{ $r['worked'] ? 1 : 0 }}</td><td style="{{ $r['worked'] ? 'background: #E3EBE2;' : '' }}">{{ $r['task'] }}</td></tr>
    @endforeach
    </tbody>
</table>
<table style="width: 100%; margin-top: 4mm;"><tr>
    <td style="vertical-align: top; padding-left: 21mm;">
        <table class="sum" style="width: 78mm; margin: 0;">
            <tr><td colspan="2" class="c b" style="background: #F3F2EC; text-transform: uppercase; letter-spacing: 1pt; font-size: 7.4pt;">Obračun</td></tr>
            <tr><td class="b" style="width: 50%;">Št. dni dela</td><td class="c">{{ $statement->days_worked }}</td></tr>
            <tr><td class="b">Skupaj</td><td class="c b acc" style="font-size: 10.5pt;">{{ money($statement->total_cents) }}</td></tr>
        </table>
    </td>
    <td style="width: 55mm; vertical-align: top;">@include('pdf._signature')</td>
</tr></table>
</body></html>
