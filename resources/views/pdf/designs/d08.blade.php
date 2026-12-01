<html><head><meta charset="utf-8">@include('pdf.designs._base')<style>@page { margin: 10mm; } .frame { position: fixed; top: 0; bottom: 0; left: 0; right: 0; border: .8pt solid #3F5E45; } .in { padding: 12mm 14mm; }</style></head><body>
<div class="frame"></div>
<div class="in">
    <div class="c"><div class="b" style="font-size: 15pt; letter-spacing: 6pt;">LUKA KOTNIK</div>
        <div class="acc" style="font-size: 7.4pt; letter-spacing: 3pt; margin-top: 1mm;">FOTO · VIDEO</div>
        <div class="muted" style="font-size: 7.2pt; margin-top: 2mm;">{{ $iss['company_name'] }} · {{ $iss['company_address'] }}, {{ $iss['company_postal_code'] }} {{ $iss['company_city'] }} · Dav. št. {{ $iss['company_tax_number'] }} · Mat. št. {{ $iss['company_registration_number'] }}</div></div>
    <div style="width: 20mm; height: .8pt; background: #3F5E45; margin: 7mm auto;"></div>
    <div class="c" style="font-size: 9pt; letter-spacing: 4pt;" >RAČUN</div>
    <div class="c b" style="font-size: 20pt;">{{ $inv->number }}</div>
    <div class="c muted">{{ $inv->subject }}</div>
    <table style="width: 100%; margin-top: 9mm;"><tr>
        <td style="width: 50%; vertical-align: top;"><div class="caps">Prejemnik</div><div class="b" style="font-size: 10pt;">{{ $cust['name'] }}</div><div>{{ $cust['address'] }}<br>{{ $cust['postal_code'] }} {{ $cust['city'] }}<br>{{ $taxLine }}</div></td>
        <td class="r" style="vertical-align: top;"><div class="caps">Kraj in datum</div><div>{{ $iss['invoice_place'] }}, {{ d($inv->issue_date) }}</div>
            <div class="caps" style="margin-top: 2mm;">Rok plačila</div><div class="b">{{ d($inv->due_date) }}</div>
            <div class="caps" style="margin-top: 2mm;">Opr. storitve</div><div>{{ $service }}</div></td>
    </tr></table>
    <div style="margin-top: 8mm;">@include('pdf.designs._lines', ['th' => 'padding: 4pt 3pt; font-size: 6.8pt; font-weight: normal; letter-spacing: 1.5pt; text-transform: uppercase; color: #3F5E45; border-top: .6pt solid #3F5E45; border-bottom: .6pt solid #3F5E45;', 'td' => 'padding: 7pt 3pt; border-bottom: .4pt dotted #B8B6AD;'])</div>
    <table style="width: 46%; margin-left: 54%; margin-top: 4mm;">
        <tr><td>Skupaj</td><td class="num">{{ money($inv->subtotal_cents) }}</td></tr>
        <tr><td>Popust</td><td class="num">{{ pct($inv->discount_bp) }}</td></tr>
        <tr><td class="b" style="padding-top: 4pt; font-size: 11pt;">Za plačilo</td><td class="num b acc" style="padding-top: 4pt; font-size: 11pt;">{{ money($inv->total_cents) }}</td></tr>
    </table>
    <table style="width: 100%; margin-top: 14mm;"><tr>
        <td style="width: 29mm; vertical-align: top;"><img src="{{ $qr }}" style="width: 25mm;"></td>
        <td style="vertical-align: top; padding-left: 2mm;">@include('pdf.designs._legal')</td>
        <td style="width: 50mm; vertical-align: bottom;">@include('pdf.designs._sign', ['align' => 'center'])</td>
    </tr></table>
</div>
<div style="position: fixed; bottom: 4mm; left: 0; right: 0; text-align: center; font-size: 6.6pt; letter-spacing: 1pt;" class="muted">{{ $iss['company_phone'] }} · {{ $iss['company_email'] }} · TRR {{ $iss['iban'] }} ({{ $iss['bank_name'] }}, BIC {{ $iss['bic'] }})</div>
</body></html>
