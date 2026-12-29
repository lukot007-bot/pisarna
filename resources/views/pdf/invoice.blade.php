<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <title>Račun {{ $invoice->number }}</title>
    @include('pdf._styles')
</head>
<body>
@if ($preview)<div class="watermark">OSNUTEK</div>@endif
@include('pdf._footer')

@include('pdf._header', ['docTitle' => 'RAČUN', 'docNumber' => $invoice->number ?? 'osnutek'])

@include('pdf._recipient', [
    'meta' => [
        'Kraj in datum' => ($invoice->place ?: ($issuer['invoice_place'] ?? $issuer['company_city'])).', '.d($invoice->issue_date),
        'Rok plačila' => d($invoice->due_date),
        'Opr. storitve' => $invoice->serviceText(),
    ],
    'boldMeta' => ['Rok plačila'],
])

<div style="margin: 8mm 0 3mm; font-size: 11pt;">Zadeva: <span class="b">{{ $invoice->subject }}</span></div>

@php $withDiscount = $invoice->hasLineDiscounts(); @endphp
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
    @foreach ($invoice->lines as $line)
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
    <tr><td>Skupaj</td><td class="num">{{ money($invoice->subtotal_cents) }}</td></tr>
    <tr><td>Popust</td><td class="num">{{ pct($invoice->discount_bp) }}@if ($invoice->discount_cents) (−{{ money($invoice->discount_cents) }})@endif</td></tr>
    <tr class="final"><td>Za plačilo</td><td class="num acc">{{ money($invoice->total_cents) }}</td></tr>
</table>

<table style="width: 100%; margin-top: 14mm; page-break-inside: avoid;"><tr>
    @if ($qr)
        <td style="width: 30mm; vertical-align: top;"><img src="{{ $qr }}" style="width: 27mm;"><div class="muted" style="font-size: 6.4pt;">UPN QR</div></td>
    @endif
    <td style="vertical-align: top; padding-left: {{ $qr ? 3 : 0 }}mm; font-size: 7.6pt; line-height: 1.4;">
        {{ $issuer['payment_text'] }}<br>
        @if ($invoice->rf_reference)Referenca: <span class="b">{{ $invoice->rf_reference }}</span><br>@endif
        <br><span class="muted">{{ $issuer['vat_note'] }} {{ $issuer['vat_statement'] ?? '' }}</span>
    </td>
    <td style="width: 70mm; vertical-align: bottom; padding-left: 4mm;">@include('pdf._signature')</td>
</tr></table>
</body>
</html>
