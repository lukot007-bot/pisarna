<html><head><meta charset="utf-8">@include('pdf.designs._base')<style>@page { margin: 12mm 14mm 16mm; } body { font-size: 8.2pt; } .k { font-size: 6.6pt; color: #9A9C92; text-transform: uppercase; letter-spacing: 1pt; }</style></head><body>
<div style="background: #23251F; color: #fff; padding: 4mm 5mm; border-radius: 4pt;">
    <table style="width: 100%;"><tr>
        <td><span class="b" style="font-size: 12pt; letter-spacing: 2pt;">RAČUN {{ $inv->number }}</span></td>
        <td class="r" style="font-size: 7.6pt;"><span style="color: #B9C9B8;">Za plačilo</span> <span class="b" style="font-size: 12pt;">{{ money($inv->total_cents) }}</span> <span style="color: #B9C9B8;">do {{ d($inv->due_date) }}</span></td>
    </tr></table>
</div>
<table style="width: 100%; margin-top: 4mm;"><tr>
    <td style="width: 34%; vertical-align: top; padding-right: 3mm; border-right: .6pt solid #E1DFD7;"><div class="k">Izdajatelj</div><div class="sb">{{ $iss['company_name'] }}</div>{{ $iss['company_address'] }}, {{ $iss['company_postal_code'] }} {{ $iss['company_city'] }}<br>DŠ {{ $iss['company_tax_number'] }} · MŠ {{ $iss['company_registration_number'] }}<br>{{ $iss['company_email'] }}</td>
    <td style="width: 34%; vertical-align: top; padding: 0 3mm; border-right: .6pt solid #E1DFD7;"><div class="k">Prejemnik</div><div class="sb">{{ $cust['name'] }}</div>{{ $cust['address'] }}, {{ $cust['postal_code'] }} {{ $cust['city'] }}<br>{{ $taxLine }}</td>
    <td style="vertical-align: top; padding-left: 3mm;"><div class="k">Podatki</div>{{ $iss['invoice_place'] }}, {{ d($inv->issue_date) }}<br>Rok: <span class="b">{{ d($inv->due_date) }}</span><br>Storitev: {{ $service }}<br>Ref.: {{ $inv->rf_reference }}</td>
</tr></table>
<div style="margin: 5mm 0 2mm;"><span class="k">Zadeva</span> <span class="b">{{ $inv->subject }}</span></div>
@include('pdf.designs._lines', ['th' => 'padding: 3pt 3pt; font-size: 6.6pt; text-transform: uppercase; letter-spacing: 1pt; color: #64665D; border-bottom: .8pt solid #23251F;', 'td' => 'padding: 4pt 3pt; border-bottom: .4pt solid #ECEBE5;'])
<table style="width: 100%; margin-top: 3mm;"><tr>
    <td style="vertical-align: top; width: 27mm;"><img src="{{ $qr }}" style="width: 24mm;"></td>
    <td style="vertical-align: top; padding: 0 4mm; font-size: 7.2pt;">@include('pdf.designs._legal')</td>
    <td style="width: 52mm; vertical-align: top;">
        <table style="width: 100%;">
            <tr><td>Skupaj</td><td class="num">{{ money($inv->subtotal_cents) }}</td></tr>
            <tr><td>Popust</td><td class="num">{{ pct($inv->discount_bp) }}</td></tr>
            <tr><td class="b" style="border-top: 1pt solid #23251F; padding-top: 2pt; font-size: 10pt;">Za plačilo</td><td class="num b acc" style="border-top: 1pt solid #23251F; padding-top: 2pt; font-size: 10pt;">{{ money($inv->total_cents) }}</td></tr>
        </table>
        <div style="margin-top: 8mm;">@include('pdf.designs._sign')</div>
    </td>
</tr></table>
<div style="position: fixed; bottom: -9mm; left: 0; right: 0; font-size: 6.6pt;" class="muted">TRR {{ $iss['iban'] }} · {{ $iss['bank_name'] }} · BIC {{ $iss['bic'] }} · {{ $iss['company_phone'] }}</div>
</body></html>
