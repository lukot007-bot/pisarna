<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <title>Ponudba {{ $quote->number }}</title>
    @include('pdf._styles')
</head>
<body>
@include('pdf._footer')

@include('pdf._header', ['meta' => [
    'Ponudba št.' => $quote->number,
    'Kraj in datum' => ($issuer['invoice_place'] ?? $issuer['company_city']).', '.d($quote->issue_date),
    'Velja do' => d($quote->valid_until),
]])

@include('pdf._recipient', ['recipientLabel' => 'Prejemnik ponudbe:'])

<div style="margin-top: 7mm; font-size: 11pt;">Zadeva: <span class="b">{{ $quote->subject }}</span></div>

@php $withDiscount = $quote->hasLineDiscounts(); @endphp
<table class="lines">
    <thead>
    <tr>
        <th style="width: {{ $withDiscount ? 34 : 40 }}%;">Storitev</th>
        <th>Enota</th>
        <th>Cena na enoto v EUR</th>
        <th>Št. enot</th>
        @if ($withDiscount)<th>Popust</th>@endif
        <th>Cena skupaj</th>
    </tr>
    </thead>
    <tbody>
    @foreach ($quote->lines as $line)
        <tr>
            <td style="text-align: center; font-size: 9pt;">{{ $line->description }}</td>
            <td style="text-align: center;">{{ $line->unit }}</td>
            <td class="num">{{ money($line->unit_price_cents) }}</td>
            <td class="num">{{ qty($line->quantity_milli) }}</td>
            @if ($withDiscount)<td class="num">{{ $line->discount_bp ? pct($line->discount_bp) : '' }}</td>@endif
            <td class="num" style="font-size: 9pt;">{{ money($line->amount_cents) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<table class="totals">
    <tr><td class="lbl">Skupni znesek:</td><td class="num">{{ money($quote->subtotal_cents) }}</td></tr>
    <tr><td class="lbl">Popust:</td><td class="num">{{ pct($quote->discount_bp) }}@if ($quote->discount_cents) (−{{ money($quote->discount_cents) }})@endif</td></tr>
    <tr class="final"><td class="lbl">Končni znesek:</td><td class="num">{{ money($quote->total_cents) }}</td></tr>
</table>

@if ($quote->note)
    <div style="margin-top: 8mm; page-break-inside: avoid;">
        <div class="b">Opomba</div>
        <div style="white-space: pre-line;">{{ $quote->note }}</div>
    </div>
@endif

@php $terms = collect(preg_split('/\R/', (string) $quote->terms))->map(fn ($t) => trim($t))->filter(); @endphp
@if ($terms->isNotEmpty())
    <div style="margin-top: 6mm; page-break-inside: avoid;">
        <div class="b">Pogoji</div>
        <ul style="margin: 1mm 0 0 4mm; padding: 0;" class="small">
            @foreach ($terms as $t)<li>{{ $t }}</li>@endforeach
        </ul>
    </div>
@endif

<div style="margin-top: 6mm;">
    <div class="small i">{{ $issuer['vat_note'] }}</div>
    @if (! empty($issuer['vat_statement']))<div class="small i">{{ $issuer['vat_statement'] }}</div>@endif
</div>

@include('pdf._signature')
</body>
</html>
