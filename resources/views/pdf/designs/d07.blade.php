<html><head><meta charset="utf-8">@include('pdf.designs._base')<style>@page { margin: 14mm 16mm 20mm; } .pill { display: inline-block; background: #F3F2EC; border-radius: 9pt; padding: 2pt 7pt; margin: 0 2pt 2pt 0; } h2 { font-size: 7.4pt; letter-spacing: 1.6pt; text-transform: uppercase; font-weight: bold; margin: 0 0 1.5mm; color: #23251F; }</style></head><body>
<table style="width: 100%; border-bottom: 2.5pt solid #23251F;"><tr>
    <td style="padding-bottom: 3mm;"><div class="b" style="font-size: 17pt; letter-spacing: 3.5pt;">LUKA KOTNIK</div><div class="caps" style="letter-spacing: 2pt;">Foto in video storitve s.p.</div></td>
    <td class="r" style="padding-bottom: 3mm; vertical-align: bottom;"><div class="b" style="font-size: 17pt; letter-spacing: 2pt;">RAČUN {{ $inv->number }}</div></td>
</tr></table>
<div style="margin-top: 3mm;">
    <span class="pill">{{ $iss['invoice_place'] }}, {{ d($inv->issue_date) }}</span><span class="pill" style="background: #F7EDD4; color: #87580A;">Rok plačila <span class="b">{{ d($inv->due_date) }}</span></span><span class="pill">Opr. storitve {{ $service }}</span><span class="pill">Ref. {{ $inv->rf_reference }}</span>
</div>
<table style="width: 100%; margin-top: 7mm;"><tr>
    <td style="width: 50%; vertical-align: top;"><h2>Izdajatelj</h2><div class="sb">{{ $iss['company_name'] }}</div><div class="muted">{{ $iss['company_address'] }}, {{ $iss['company_postal_code'] }} {{ $iss['company_city'] }}<br>Dav. št. {{ $iss['company_tax_number'] }} · Mat. št. {{ $iss['company_registration_number'] }}<br>{{ $iss['company_phone'] }} · {{ $iss['company_email'] }}</div></td>
    <td style="vertical-align: top;"><h2>Prejemnik</h2><div class="b" style="font-size: 10pt;">{{ $cust['name'] }}</div><div>{{ $cust['address'] }}, {{ $cust['postal_code'] }} {{ $cust['city'] }}<br>{{ $taxLine }}</div></td>
</tr></table>
<h2 style="margin-top: 8mm;">Zadeva · {{ $inv->subject }}</h2>
@include('pdf.designs._lines', ['th' => 'padding: 5pt 5pt; font-size: 6.8pt; text-transform: uppercase; letter-spacing: 1.2pt; background: #23251F; color: #fff;', 'td' => 'padding: 6pt 5pt;', 'zebra' => '#F3F2EC'])
<table style="width: 100%; margin-top: 4mm;"><tr>
    <td style="vertical-align: top;"><span class="pill">Skupaj {{ money($inv->subtotal_cents) }}</span><span class="pill">Popust {{ pct($inv->discount_bp) }}</span></td>
    <td class="r" style="width: 60mm;"><div class="caps">Za plačilo</div><div class="b" style="font-size: 20pt; letter-spacing: .5pt;">{{ money($inv->total_cents) }}</div></td>
</tr></table>
<table style="width: 100%; margin-top: 12mm; border-top: .8pt solid #E1DFD7;"><tr>
    <td style="width: 30mm; padding-top: 4mm; vertical-align: top;"><img src="{{ $qr }}" style="width: 26mm;"></td>
    <td style="padding: 4mm 3mm 0; vertical-align: top;"><h2>Plačilo</h2>@include('pdf.designs._legal')</td>
    <td style="width: 52mm; padding-top: 4mm; vertical-align: top;">@include('pdf.designs._sign')</td>
</tr></table>
<div style="position: fixed; bottom: -11mm; left: 0; right: 0; font-size: 6.6pt; letter-spacing: 1pt; text-transform: uppercase;" class="muted">TRR {{ $iss['iban'] }} · {{ $iss['bank_name'] }} · BIC {{ $iss['bic'] }}</div>
</body></html>
