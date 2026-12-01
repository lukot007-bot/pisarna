<html><head><meta charset="utf-8">@include('pdf.designs._base')<style>@page { margin: 14mm 16mm 0; } .slip td { padding: 1.2mm 0; vertical-align: top; }</style></head><body>
<table style="width: 100%;"><tr>
    <td style="vertical-align: top;"><div class="b" style="font-size: 11pt;">{{ $iss['company_name'] }}</div><div class="muted" style="font-size: 7.8pt;">{{ $iss['company_address'] }}, {{ $iss['company_postal_code'] }} {{ $iss['company_city'] }}<br>Dav. št. {{ $iss['company_tax_number'] }} · Mat. št. {{ $iss['company_registration_number'] }}<br>{{ $iss['company_phone'] }} · {{ $iss['company_email'] }}</div></td>
    <td class="r" style="vertical-align: top;"><div class="b acc" style="font-size: 18pt;">RAČUN {{ $inv->number }}</div><div>{{ $iss['invoice_place'] }}, {{ d($inv->issue_date) }}</div><div class="muted">Opr. storitve {{ $service }}</div></td>
</tr></table>
<div style="margin-top: 7mm;"><div class="caps">Prejemnik</div><div class="b" style="font-size: 10.5pt;">{{ $cust['name'] }}</div><div>{{ $cust['address'] }}, {{ $cust['postal_code'] }} {{ $cust['city'] }} · {{ $taxLine }}</div></div>
<div style="margin: 6mm 0 2mm;">Zadeva: <span class="b">{{ $inv->subject }}</span></div>
@include('pdf.designs._lines', ['th' => 'padding: 4pt 4pt; font-size: 7pt; text-transform: uppercase; letter-spacing: .8pt; color: #2C4532; background: #E3EBE2;', 'td' => 'padding: 5pt 4pt; border-bottom: .6pt solid #E1DFD7;'])
<table style="width: 45%; margin-left: 55%; margin-top: 3mm;">
    <tr><td>Skupaj</td><td class="num">{{ money($inv->subtotal_cents) }}</td></tr>
    <tr><td>Popust</td><td class="num">{{ pct($inv->discount_bp) }}</td></tr>
    <tr><td class="b" style="border-top: 1pt solid #23251F; padding-top: 3pt;">Končni znesek</td><td class="num b" style="border-top: 1pt solid #23251F; padding-top: 3pt;">{{ money($inv->total_cents) }}</td></tr>
</table>
<table style="width: 100%; margin-top: 8mm;"><tr>
    <td class="muted" style="vertical-align: top; font-size: 7.4pt;">{{ $iss['vat_note'] }} {{ $iss['vat_statement'] }}<br>{{ $iss['payment_text'] }}</td>
    <td style="width: 55mm; vertical-align: top;">@include('pdf.designs._sign')</td>
</tr></table>
<div style="position: fixed; bottom: 0; left: -16mm; right: -16mm; height: 84mm; background: #F3F2EC; border-top: 1pt dashed #64665D; padding: 6mm 16mm 0;">
    <div class="caps" style="margin-bottom: 3mm;">✂ Plačilni nalog · UPN QR</div>
    <table style="width: 100%;"><tr>
        <td style="width: 42mm; vertical-align: top;"><div style="background: #fff; padding: 2mm; width: 38mm;"><img src="{{ $qr }}" style="width: 38mm;"></div></td>
        <td style="vertical-align: top; padding-left: 6mm;">
            <table class="slip" style="width: 100%;">
                <tr><td class="muted" style="width: 30mm;">Znesek</td><td class="b" style="font-size: 16pt;">{{ money($inv->total_cents) }}</td></tr>
                <tr><td class="muted">Rok plačila</td><td class="b">{{ d($inv->due_date) }}</td></tr>
                <tr><td class="muted">Prejemnik</td><td>{{ $iss['qr_recipient_name'] }}, {{ $iss['company_address'] }}, {{ $iss['company_postal_code'] }} {{ $iss['company_city'] }}</td></tr>
                <tr><td class="muted">IBAN</td><td class="b">{{ $iss['iban'] }}</td></tr>
                <tr><td class="muted">BIC / banka</td><td>{{ $iss['bic'] }} · {{ $iss['bank_name'] }}</td></tr>
                <tr><td class="muted">Referenca</td><td class="b">{{ $inv->rf_reference }}</td></tr>
                <tr><td class="muted">Namen</td><td>Račun {{ $inv->number }}</td></tr>
            </table>
        </td>
    </tr></table>
</div>
</body></html>
