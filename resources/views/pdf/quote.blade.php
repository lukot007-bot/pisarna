<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <title>Ponudba {{ $quote->number }}</title>
    @include('pdf._styles')
</head>
<body>
@include('pdf._footer')

@include('pdf._header', ['docTitle' => 'PONUDBA', 'docNumber' => $quote->number])

@include('pdf._recipient', ['recipientLabel' => 'Prejemnik ponudbe', 'meta' => [
    'Kraj in datum' => ($issuer['invoice_place'] ?? $issuer['company_city']).', '.d($quote->issue_date),
    'Velja do' => d($quote->valid_until),
], 'boldMeta' => ['Velja do']])

<div style="margin: 8mm 0 3mm; font-size: 11pt;">Zadeva: <span class="b">{{ $quote->subject }}</span></div>

@php $withDiscount = $quote->hasLineDiscounts(); @endphp
<table class="lines">
    <thead><tr>
        <th>Storitev</th>
        <th style="width: 13%;">Enota</th>
        <th style="width: 15%; text-align: right;">Cena</th>
        <th style="width: 10%; text-align: right;">Količina</th>
        @if ($withDiscount)<th style="width: 9%; text-align: right;">Popust</th>@endif
        <th style="width: 16%; text-align: right;">Znesek</th>
    </tr></thead>
    <tbody>
    @foreach ($quote->lines as $line)
        <tr>
            <td>{{ $line->description }}</td>
            <td>{{ $line->unit }}</td>
            <td class="num">{{ money($line->unit_price_cents) }}</td>
            <td class="num">{{ qty($line->quantity_milli) }}</td>
            @if ($withDiscount)<td class="num">{{ $line->discount_bp ? pct($line->discount_bp) : '' }}</td>@endif
            <td class="num sb">{{ money($line->amount_cents) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<table class="totals">
    <tr><td>Skupaj</td><td class="num">{{ money($quote->subtotal_cents) }}</td></tr>
    <tr><td>Popust</td><td class="num">{{ pct($quote->discount_bp) }}@if ($quote->discount_cents) (−{{ money($quote->discount_cents) }})@endif</td></tr>
    <tr class="final"><td>Končni znesek</td><td class="num acc">{{ money($quote->total_cents) }}</td></tr>
</table>

@if ($quote->note)
    <div style="margin-top: 9mm; page-break-inside: avoid;">
        <div class="caps">Opomba</div>
        <div style="white-space: pre-line; margin-top: 1mm;">{{ $quote->note }}</div>
    </div>
@endif

@php $terms = collect(preg_split('/\R/', (string) $quote->terms))->map(fn ($t) => trim($t))->filter(); @endphp
@if ($terms->isNotEmpty())
    <div style="margin-top: 6mm; page-break-inside: avoid;">
        <div class="caps">Pogoji</div>
        <ul style="margin: 1mm 0 0 4mm; padding: 0; font-size: 7.8pt; line-height: 1.45;">
            @foreach ($terms as $t)<li>{{ $t }}</li>@endforeach
        </ul>
    </div>
@endif

<table style="width: 100%; margin-top: 10mm; page-break-inside: avoid;"><tr>
    <td style="vertical-align: bottom;" class="muted small">{{ $issuer['vat_note'] }} {{ $issuer['vat_statement'] ?? '' }}</td>
    <td style="width: 55mm; vertical-align: bottom;">@include('pdf._signature')</td>
</tr></table>
</body>
</html>
