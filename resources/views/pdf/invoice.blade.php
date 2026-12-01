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

@include('pdf._header', ['meta' => array_filter([
    'Račun št.' => $invoice->number ?? '—',
    'Kraj in datum' => ($invoice->place ?: ($issuer['invoice_place'] ?? $issuer['company_city'])).', '.d($invoice->issue_date),
    'Rok plačila' => d($invoice->due_date),
    'Opr. storitve' => $invoice->serviceText(),
])])

@include('pdf._recipient')

<div style="margin-top: 7mm; font-size: 11pt;">Zadeva: <span class="b">{{ $invoice->subject }}</span></div>

@php $withDiscount = $invoice->hasLineDiscounts(); @endphp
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
    @foreach ($invoice->lines as $line)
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
    <tr><td class="lbl">Skupni znesek:</td><td class="num">{{ money($invoice->subtotal_cents) }}</td></tr>
    <tr><td class="lbl">Popust:</td><td class="num">{{ pct($invoice->discount_bp) }}@if ($invoice->discount_cents) (−{{ money($invoice->discount_cents) }})@endif</td></tr>
    <tr class="final"><td class="lbl">Končni znesek:</td><td class="num">{{ money($invoice->total_cents) }}</td></tr>
</table>

<div style="margin-top: 22mm; page-break-inside: avoid;">
    <table style="width: 100%;">
        <tr>
            <td style="vertical-align: top; padding-right: 6mm;">
                <div class="small i">{{ $issuer['payment_text'] }}</div>
                @if ($invoice->rf_reference)<div class="small i" style="margin-top: 2mm;">Pri plačilu navedite referenco: <span class="b">{{ $invoice->rf_reference }}</span></div>@endif
                <div class="small i" style="margin-top: 4mm;">{{ $issuer['vat_note'] }}</div>
                @if (! empty($issuer['vat_statement']))<div class="small i">{{ $issuer['vat_statement'] }}</div>@endif
            </td>
            @if ($qr)
                <td style="width: 34mm; vertical-align: top; text-align: center;">
                    <img src="{{ $qr }}" style="width: 32mm; height: 32mm;">
                    <div class="small muted">UPN QR – plačilo z mobilno banko</div>
                </td>
            @endif
        </tr>
    </table>
</div>

@include('pdf._signature')
</body>
</html>
