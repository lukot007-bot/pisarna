<html><head><meta charset="utf-8">@include('pdf.designs._base')<style>@page { margin: 14mm 15mm 20mm; } .card { background: #F5F4EF; border-radius: 6pt; padding: 4mm 5mm; }</style></head><body>
<table style="width: 100%;"><tr>
    <td><span class="b" style="font-size: 15pt; letter-spacing: 3pt;">RAČUN</span> <span class="b acc" style="font-size: 15pt;">{{ $inv->number }}</span></td>
    <td class="r muted">{{ $iss['invoice_place'] }}, {{ d($inv->issue_date) }}</td>
</tr></table>
<table style="width: 100%; margin-top: 5mm;"><tr>
    <td style="width: 33%; padding-right: 2mm; vertical-align: top;"><div class="card" style="height: 30mm;">
        <div class="caps">Izdajatelj</div><div class="b" style="margin-top: 1mm;">{{ $iss['company_name'] }}</div>
        <div class="muted" style="font-size: 7.6pt;">{{ $iss['company_address'] }}, {{ $iss['company_postal_code'] }} {{ $iss['company_city'] }}<br>Dav. št. {{ $iss['company_tax_number'] }}<br>Mat. št. {{ $iss['company_registration_number'] }}<br>{{ $iss['company_email'] }}</div></div></td>
    <td style="width: 34%; padding: 0 1mm; vertical-align: top;"><div class="card" style="height: 30mm;">
        <div class="caps">Prejemnik</div><div class="b" style="margin-top: 1mm; font-size: 10pt;">{{ $cust['name'] }}</div>
        <div>{{ $cust['address'] }}<br>{{ $cust['postal_code'] }} {{ $cust['city'] }}<br>{{ $taxLine }}</div></div></td>
    <td style="width: 33%; padding-left: 2mm; vertical-align: top;"><div class="card" style="height: 30mm; background: #E3EBE2;">
        <div class="caps">Za plačilo</div><div class="b acc" style="font-size: 17pt; margin-top: 1mm;">{{ money($inv->total_cents) }}</div>
        <div style="margin-top: 1mm;">Rok plačila <span class="b">{{ d($inv->due_date) }}</span><br>Opr. storitve {{ $service }}</div></div></td>
</tr></table>
<div class="card" style="margin-top: 4mm;">
    <div style="font-size: 10.5pt; margin-bottom: 3mm;">Zadeva: <span class="b">{{ $inv->subject }}</span></div>
    @include('pdf.designs._lines', ['th' => 'padding: 3pt 3pt 5pt; font-size: 7pt; color: #64665D; text-transform: uppercase; letter-spacing: .8pt; border-bottom: .8pt solid #E1DFD7;', 'td' => 'padding: 6pt 3pt; border-bottom: .6pt solid #ECEBE5;'])
    <table style="width: 46%; margin-left: 54%; margin-top: 3mm;">
        <tr><td style="padding: 2pt 3pt;">Skupaj</td><td class="num" style="padding: 2pt 3pt;">{{ money($inv->subtotal_cents) }}</td></tr>
        <tr><td style="padding: 2pt 3pt;">Popust</td><td class="num" style="padding: 2pt 3pt;">{{ pct($inv->discount_bp) }}</td></tr>
        <tr><td colspan="2" style="padding-top: 3pt;"><div style="background: #3F5E45; color: #fff; border-radius: 12pt; padding: 5pt 9pt;"><table style="width: 100%;"><tr><td class="b">Za plačilo</td><td class="num b" style="font-size: 11pt;">{{ money($inv->total_cents) }}</td></tr></table></div></td></tr>
    </table>
</div>
<table style="width: 100%; margin-top: 4mm;"><tr>
    <td style="vertical-align: top; padding-right: 2mm;"><div class="card"><table style="width: 100%;"><tr>
        <td style="width: 28mm;"><img src="{{ $qr }}" style="width: 25mm;"></td>
        <td style="vertical-align: top; padding-left: 2mm;"><div class="caps">Plačilo</div>@include('pdf.designs._legal')</td></tr></table></div></td>
    <td style="width: 55mm; vertical-align: top;"><div class="card" style="height: 25mm;">@include('pdf.designs._sign')</div></td>
</tr></table>
<div style="position: fixed; bottom: -10mm; left: 0; right: 0; text-align: center; font-size: 6.8pt;" class="muted">TRR {{ $iss['iban'] }} · {{ $iss['bank_name'] }} · BIC {{ $iss['bic'] }}</div>
</body></html>
