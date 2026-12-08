<!DOCTYPE html>
<html lang="sl">
<head>
<meta charset="utf-8">
<title>{{ $statement->number }}</title>
@include('pdf._styles')
<style>@page { margin: 13mm 17mm 18mm; } .footer { bottom: -10mm; } .rule { margin: 3mm 0 4mm; }
.box { border: .8pt solid #E1DFD7; border-radius: 5pt; padding: 2mm 4mm; } .box .v { font-size: 14pt; font-weight: bold; }
.z td { padding: .9pt 5pt; font-size: 7.9pt; line-height: 1.05; border-bottom: 0; } .z tr.odd td { background: #F7F6F2; }</style></head><body>
@php
    // Pomožni podatki za vse različice
    $worked = $rows->where('worked', true);
    $weekdays = ['', 'pon', 'tor', 'sre', 'čet', 'pet', 'sob', 'ned'];
    $price = $statement->price_cents ?? $rule->price_cents;
@endphp
@include('pdf._footer')
@include('pdf._header', ['docTitle' => 'OBRAČUN', 'docNumber' => $statement->number])
<table style="width: 100%;"><tr>
    <td style="vertical-align: top;"><div class="caps">Podjetje</div><div class="b" style="font-size: 10.5pt;">{{ $rule->statement_label }}</div>
        <div>Termini dela za mesec <span class="b">{{ $month }}</span> · {{ d($statement->period_from) }} – {{ d($statement->period_to) }}</div></td>
    <td class="r muted" style="vertical-align: top;">{{ $issuer['invoice_place'] ?? 'Ljubljana' }}, {{ d($statement->document_date) }}</td>
</tr></table>
<table style="width: 100%; margin-top: 4mm;"><tr>
    <td style="width: 33%; padding-right: 2mm; vertical-align: middle;"><div class="box" style="padding: 1.4mm 3mm;"><span class="caps">Dni dela</span> <span class="sb" style="font-size: 10pt; margin-left: 2mm;">{{ $statement->days_worked }}</span></div></td>
    <td style="vertical-align: middle; padding-left: 4mm;">
        {{-- Cena in znesek sta namenoma manjša in umirjena – poudarek je na dnevih dela --}}
        <table style="width: 62mm; margin-left: auto;">
            <tr><td class="muted" style="font-size: 8pt; padding: .6pt 0;">Cena na {{ $rule->unit }}</td><td class="r muted" style="font-size: 8pt; padding: .6pt 0;">{{ money($price) }}</td></tr>
            <tr><td style="font-size: 8.8pt; padding: 1.2pt 0 0; border-top: .6pt solid #E1DFD7;">Skupaj</td><td class="r sb" style="font-size: 8.8pt; padding: 1.2pt 0 0; border-top: .6pt solid #E1DFD7;">{{ money($statement->total_cents) }}</td></tr>
        </table>
    </td>
</tr></table>
<table class="lines z" style="margin-top: 4mm;">
    <thead><tr><th style="width: 16%;">Datum</th><th style="width: 8%;">Dan</th><th style="width: 9%; text-align: center;">Delal</th><th style="width: 9%; text-align: center;">Mesto</th><th>Naloga</th></tr></thead>
    <tbody>
    @foreach ($rows as $i => $r)
        <tr class="{{ $i % 2 ? 'odd' : '' }}">
            <td class="{{ $r['worked'] ? 'sb' : 'muted' }}">{{ d($r['date']) }}</td><td class="muted">{{ $weekdays[$r['date']->isoWeekday()] }}</td>
            <td class="c {{ $r['worked'] ? 'b acc' : 'muted' }}">{{ $r['worked'] ? '1' : '0' }}</td><td class="c muted">{{ $r['rota_position'] }}.</td>
            <td>{{ $r['description'] }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
<div style="margin-top: 2mm;">@include('pdf._signature')</div>
</body></html>
