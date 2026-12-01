<html><head><meta charset="utf-8">@include('pdf.designs._base')<style>@page { margin: 16mm 17mm 22mm; }</style></head><body>
<table style="width: 100%;"><tr>
    <td style="vertical-align: top;">
        <div class="b" style="font-size: 13pt;">{{ $iss['company_name'] }}</div>
        <div class="muted" style="margin-top: 1mm;">{{ $iss['company_address'] }}, {{ $iss['company_postal_code'] }} {{ $iss['company_city'] }}<br>
            Dav. št. {{ $iss['company_tax_number'] }} · Mat. št. {{ $iss['company_registration_number'] }}<br>{{ $iss['company_phone'] }} · {{ $iss['company_email'] }}</div>
    </td>
    <td style="vertical-align: top; text-align: right; width: 38%;">
        <div class="b acc" style="font-size: 20pt; letter-spacing: 1pt;">RAČUN</div>
        <div class="b" style="font-size: 11pt;">{{ $inv->number }}</div>
    </td>
</tr></table>
<div style="height: 2pt; background: #3F5E45; margin: 5mm 0 6mm;"></div>
<table style="width: 100%;"><tr>
    <td style="vertical-align: top;">
        <div class="caps">Prejemnik</div>
        <div class="b" style="font-size: 10.5pt; margin-top: 1mm;">{{ $cust['name'] }}</div>
        <div>{{ $cust['address'] }}<br>{{ $cust['postal_code'] }} {{ $cust['city'] }}<br>{{ $taxLine }}</div>
    </td>
    <td style="vertical-align: top; width: 42%;">
        <table style="width: 100%;">
            <tr><td class="muted">Kraj in datum</td><td class="r">{{ $iss['invoice_place'] }}, {{ d($inv->issue_date) }}</td></tr>
            <tr><td class="muted">Rok plačila</td><td class="r b">{{ d($inv->due_date) }}</td></tr>
            <tr><td class="muted">Opr. storitve</td><td class="r">{{ $service }}</td></tr>
        </table>
    </td>
</tr></table>
<div style="margin: 8mm 0 3mm; font-size: 11pt;">Zadeva: <span class="b">{{ $inv->subject }}</span></div>
@include('pdf.designs._lines', ['th' => 'border-bottom: 1.2pt solid #23251F; padding: 4pt 4pt; font-size: 7pt; text-transform: uppercase; letter-spacing: .8pt;', 'td' => 'border-bottom: .6pt solid #E1DFD7; padding: 6pt 4pt;'])
<table style="width: 45%; margin-left: 55%; margin-top: 4mm;">
    <tr><td style="padding: 2pt 4pt;">Skupaj</td><td class="num" style="padding: 2pt 4pt;">{{ money($inv->subtotal_cents) }}</td></tr>
    <tr><td style="padding: 2pt 4pt;">Popust</td><td class="num" style="padding: 2pt 4pt;">{{ pct($inv->discount_bp) }}</td></tr>
    <tr><td class="b" style="padding: 5pt 4pt; border-top: 1.2pt solid #23251F; font-size: 11pt;">Za plačilo</td><td class="num b acc" style="padding: 5pt 4pt; border-top: 1.2pt solid #23251F; font-size: 11pt;">{{ money($inv->total_cents) }}</td></tr>
</table>
<table style="width: 100%; margin-top: 14mm;"><tr>
    <td style="width: 30mm; vertical-align: top;"><img src="{{ $qr }}" style="width: 27mm;"></td>
    <td style="vertical-align: top; padding-left: 3mm;">@include('pdf.designs._legal')</td>
    <td style="width: 55mm; vertical-align: bottom;">@include('pdf.designs._sign')</td>
</tr></table>
<div style="position: fixed; bottom: -12mm; left: 0; right: 0; text-align: center; font-size: 6.8pt;" class="muted">{{ $iss['company_name'] }} · {{ $iss['iban'] }} ({{ $iss['bank_name'] }}, BIC {{ $iss['bic'] }})</div>
</body></html>
