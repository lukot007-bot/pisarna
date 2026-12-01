<html><head><meta charset="utf-8">@include('pdf.designs._base')<style>@page { margin: 0; } .pad { padding: 0 17mm; }</style></head><body>
<div style="background: #3F5E45; color: #fff; padding: 12mm 17mm 16mm;">
    <table style="width: 100%;"><tr>
        <td style="vertical-align: top;"><div class="b" style="font-size: 12pt; letter-spacing: 2pt;">FOTO IN VIDEO STORITVE</div><div style="opacity: .85;">Luka Kotnik s.p.</div></td>
        <td class="r" style="vertical-align: top; font-size: 7.6pt; line-height: 1.45; opacity: .9;">{{ $iss['company_address'] }}, {{ $iss['company_postal_code'] }} {{ $iss['company_city'] }}<br>Dav. št. {{ $iss['company_tax_number'] }} · Mat. št. {{ $iss['company_registration_number'] }}<br>{{ $iss['company_email'] }} · {{ $iss['company_phone'] }}</td>
    </tr></table>
    <div class="b" style="font-size: 30pt; margin-top: 9mm; letter-spacing: 1pt;">RAČUN {{ $inv->number }}</div>
    <div style="opacity: .9;">{{ $inv->subject }}</div>
</div>
<div class="pad" style="margin-top: -8mm;">
    <table style="width: 100%;"><tr>
        @foreach ([['Kraj in datum', $iss['invoice_place'].', '.d($inv->issue_date)], ['Rok plačila', d($inv->due_date)], ['Opr. storitve', str_replace(' - ', ' – ', $service)], ['Za plačilo', money($inv->total_cents)]] as [$k, $v])
            <td style="width: 25%; padding-right: {{ $loop->last ? 0 : 2.5 }}mm;"><div style="background: #fff; border-radius: 4pt; padding: 3mm 3.5mm; border: .6pt solid #E1DFD7;">
                <div class="caps">{{ $k }}</div><div class="b" style="font-size: {{ $loop->last ? 12 : 8.6 }}pt; white-space: nowrap; {{ $loop->last ? 'color: #3F5E45;' : '' }}">{{ $v }}</div></div></td>
        @endforeach
    </tr></table>
    <div style="margin-top: 8mm;"><div class="caps">Prejemnik</div><div class="b" style="font-size: 11pt;">{{ $cust['name'] }}</div><div>{{ $cust['address'] }}, {{ $cust['postal_code'] }} {{ $cust['city'] }} · {{ $taxLine }}</div></div>
    <div style="margin-top: 7mm;">@include('pdf.designs._lines', ['th' => 'background: #E3EBE2; color: #2C4532; padding: 5pt 5pt; font-size: 7pt; text-transform: uppercase; letter-spacing: .8pt;', 'td' => 'border-bottom: .6pt solid #E1DFD7; padding: 6pt 5pt;'])</div>
    <table style="width: 46%; margin-left: 54%; margin-top: 3mm;">
        <tr><td style="padding: 2pt 5pt;">Skupaj</td><td class="num" style="padding: 2pt 5pt;">{{ money($inv->subtotal_cents) }}</td></tr>
        <tr><td style="padding: 2pt 5pt;">Popust</td><td class="num" style="padding: 2pt 5pt;">{{ pct($inv->discount_bp) }}</td></tr>
        <tr style="background: #3F5E45; color: #fff;"><td class="b" style="padding: 6pt 5pt; font-size: 11pt;">Za plačilo</td><td class="num b" style="padding: 6pt 5pt; font-size: 11pt;">{{ money($inv->total_cents) }}</td></tr>
    </table>
    <table style="width: 100%; margin-top: 12mm;"><tr>
        <td style="vertical-align: top;">@include('pdf.designs._legal')</td>
        <td style="width: 30mm; vertical-align: top; text-align: right;"><img src="{{ $qr }}" style="width: 27mm;"></td>
    </tr></table>
    <div style="margin-top: 6mm;">@include('pdf.designs._sign')</div>
</div>
<div style="position: fixed; bottom: 0; left: 0; right: 0; background: #F3F2EC; padding: 3mm 17mm; font-size: 6.8pt;" class="muted">TRR {{ $iss['iban'] }} · {{ $iss['bank_name'] }} · BIC {{ $iss['bic'] }}</div>
</body></html>
