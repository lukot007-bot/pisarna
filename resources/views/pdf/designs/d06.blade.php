<html><head><meta charset="utf-8">@include('pdf.designs._base')<style>@page { margin: 15mm 16mm 20mm; }</style></head><body>
<table style="width: 100%;"><tr>
    <td style="vertical-align: top;">
        <div class="b" style="font-size: 11pt;">{{ $iss['company_name'] }}</div>
        <div class="muted" style="font-size: 7.8pt;">{{ $iss['company_address'] }}, {{ $iss['company_postal_code'] }} {{ $iss['company_city'] }} · Dav. št. {{ $iss['company_tax_number'] }} · Mat. št. {{ $iss['company_registration_number'] }}<br>{{ $iss['company_phone'] }} · {{ $iss['company_email'] }}</div>
        <div class="b" style="font-size: 22pt; margin-top: 8mm;">Račun {{ $inv->number }}</div>
        <div>{{ $inv->subject }}</div>
        <div style="margin-top: 7mm;"><div class="caps">Prejemnik</div><div class="b" style="font-size: 10.5pt;">{{ $cust['name'] }}</div><div>{{ $cust['address'] }}, {{ $cust['postal_code'] }} {{ $cust['city'] }}<br>{{ $taxLine }}</div></div>
    </td>
    <td style="width: 70mm; vertical-align: top;">
        <div style="background: #3F5E45; color: #fff; border-radius: 8pt; padding: 5mm;">
            <div style="font-size: 7pt; letter-spacing: 1.2pt; text-transform: uppercase; opacity: .85;">Za plačilo</div>
            <div class="b" style="font-size: 22pt; line-height: 1.1;">{{ money($inv->total_cents) }}</div>
            <div style="margin-top: 1mm;">do <span class="b">{{ d($inv->due_date) }}</span></div>
            <table style="width: 100%; margin-top: 4mm;"><tr>
                <td style="width: 27mm;"><div style="background: #fff; padding: 1.5mm; border-radius: 3pt;"><img src="{{ $qr }}" style="width: 24mm;"></div></td>
                <td style="vertical-align: top; padding-left: 3mm; font-size: 7pt; line-height: 1.45;">TRR<br><span class="b">{{ $iss['iban'] }}</span><br>Referenca<br><span class="b">{{ $inv->rf_reference }}</span><br>Prejemnik<br>{{ $iss['qr_recipient_name'] }}</td>
            </tr></table>
        </div>
        <table style="width: 100%; margin-top: 3mm; font-size: 7.8pt;">
            <tr><td class="muted">Kraj in datum</td><td class="r">{{ $iss['invoice_place'] }}, {{ d($inv->issue_date) }}</td></tr>
            <tr><td class="muted">Opr. storitve</td><td class="r">{{ $service }}</td></tr>
        </table>
    </td>
</tr></table>
<div style="margin-top: 10mm;">@include('pdf.designs._lines', ['th' => 'padding: 4pt 4pt; font-size: 7pt; text-transform: uppercase; letter-spacing: .8pt; color: #64665D; border-bottom: .8pt solid #23251F;', 'td' => 'padding: 6pt 4pt; border-bottom: .6pt solid #E1DFD7;'])</div>
<table style="width: 45%; margin-left: 55%; margin-top: 3mm;">
    <tr><td style="padding: 2pt 4pt;">Skupaj</td><td class="num" style="padding: 2pt 4pt;">{{ money($inv->subtotal_cents) }}</td></tr>
    <tr><td style="padding: 2pt 4pt;">Popust</td><td class="num" style="padding: 2pt 4pt;">{{ pct($inv->discount_bp) }}</td></tr>
    <tr><td class="b" style="padding: 4pt; border-top: 1pt solid #23251F;">Končni znesek</td><td class="num b" style="padding: 4pt; border-top: 1pt solid #23251F;">{{ money($inv->total_cents) }}</td></tr>
</table>
<table style="width: 100%; margin-top: 14mm;"><tr>
    <td style="vertical-align: top;">@include('pdf.designs._legal')</td>
    <td style="width: 55mm; vertical-align: bottom;">@include('pdf.designs._sign')</td>
</tr></table>
<div style="position: fixed; bottom: -11mm; left: 0; right: 0; text-align: center; font-size: 6.8pt;" class="muted">{{ $iss['company_name'] }} · {{ $iss['bank_name'] }} · BIC {{ $iss['bic'] }}</div>
</body></html>
