<html><head><meta charset="utf-8">@include('pdf.designs._base')<style>@page { margin: 20mm 22mm 22mm; } body { font-size: 8.6pt; }</style></head><body>
<div style="font-size: 38pt; letter-spacing: -1pt; line-height: 1;">Račun</div>
<div style="font-size: 11pt; margin-top: 2mm;"><span class="muted">št.</span> {{ $inv->number }} <span style="color: #3F5E45;">●</span></div>
<table style="width: 100%; margin-top: 14mm;"><tr>
    <td style="width: 33%; vertical-align: top;"><div class="muted" style="font-size: 7pt;">Od</div><div class="sb">{{ $iss['company_name'] }}</div><div class="muted">{{ $iss['company_address'] }}<br>{{ $iss['company_postal_code'] }} {{ $iss['company_city'] }}<br>Dav. št. {{ $iss['company_tax_number'] }}<br>Mat. št. {{ $iss['company_registration_number'] }}</div></td>
    <td style="width: 33%; vertical-align: top;"><div class="muted" style="font-size: 7pt;">Za</div><div class="sb">{{ $cust['name'] }}</div><div class="muted">{{ $cust['address'] }}<br>{{ $cust['postal_code'] }} {{ $cust['city'] }}<br>{{ $taxLine }}</div></td>
    <td style="vertical-align: top;"><div class="muted" style="font-size: 7pt;">Datum</div><div>{{ $iss['invoice_place'] }}, {{ d($inv->issue_date) }}</div>
        <div class="muted" style="font-size: 7pt; margin-top: 2mm;">Rok plačila</div><div>{{ d($inv->due_date) }}</div>
        <div class="muted" style="font-size: 7pt; margin-top: 2mm;">Opr. storitve</div><div>{{ $service }}</div></td>
</tr></table>
<div style="margin-top: 14mm;" class="muted">{{ $inv->subject }}</div>
<div style="margin-top: 2mm;">@include('pdf.designs._lines', ['th' => 'padding: 4pt 0; font-size: 7pt; color: #64665D; font-weight: normal; border-bottom: .4pt solid #23251F;', 'td' => 'padding: 7pt 0; border-bottom: .4pt solid #E1DFD7;'])</div>
<table style="width: 100%; margin-top: 10mm;"><tr>
    <td class="muted" style="vertical-align: bottom;">Skupaj {{ money($inv->subtotal_cents) }} · popust {{ pct($inv->discount_bp) }}</td>
    <td class="r" style="vertical-align: bottom;"><div class="muted" style="font-size: 7pt;">Za plačilo</div><div style="font-size: 26pt; line-height: 1;">{{ money($inv->total_cents) }}</div></td>
</tr></table>
<table style="width: 100%; margin-top: 18mm;"><tr>
    <td style="width: 28mm; vertical-align: top;"><img src="{{ $qr }}" style="width: 24mm;"></td>
    <td style="vertical-align: top; padding-left: 3mm;" class="muted">@include('pdf.designs._legal')</td>
    <td style="width: 50mm; vertical-align: bottom;">@include('pdf.designs._sign')</td>
</tr></table>
<div style="position: fixed; bottom: -12mm; left: 0; right: 0; font-size: 6.8pt;" class="muted">{{ $iss['iban'] }} · {{ $iss['bank_name'] }} · BIC {{ $iss['bic'] }} · {{ $iss['company_phone'] }} · {{ $iss['company_email'] }}</div>
</body></html>
