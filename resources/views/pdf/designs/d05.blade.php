<html><head><meta charset="utf-8">@include('pdf.designs._base')<style>@page { margin: 0; }
.sidebg { position: fixed; top: 0; bottom: 0; left: 0; width: 58mm; background: #E3EBE2; }
.side { position: fixed; top: 15mm; left: 9mm; width: 42mm; font-size: 7.6pt; line-height: 1.45; }
.main { margin: 15mm 15mm 12mm 68mm; }</style></head><body>
<div class="sidebg"></div>
<div class="side">
        <div class="b acc" style="font-size: 12pt; line-height: 1.15; letter-spacing: .5pt;">FOTO IN VIDEO STORITVE</div>
        <div class="sb">Luka Kotnik s.p.</div>
        <div style="margin-top: 5mm;">{{ $iss['company_address'] }}<br>{{ $iss['company_postal_code'] }} {{ $iss['company_city'] }}</div>
        <div style="margin-top: 3mm;">Dav. št. {{ $iss['company_tax_number'] }}<br>Mat. št. {{ $iss['company_registration_number'] }}</div>
        <div style="margin-top: 3mm;">{{ $iss['company_phone'] }}<br>{{ $iss['company_email'] }}</div>
        <div class="caps acc" style="margin-top: 10mm;">Plačilo</div>
        <div style="margin-top: 1mm;">TRR {{ $iss['iban'] }}<br>{{ $iss['bank_name'] }}<br>BIC {{ $iss['bic'] }}<br>Referenca <span class="b">{{ $inv->rf_reference }}</span></div>
        <div style="margin-top: 5mm; background: #fff; padding: 2mm; width: 30mm;"><img src="{{ $qr }}" style="width: 30mm;"></div>
        <div class="muted" style="margin-top: 1mm; font-size: 6.6pt;">Skeniraj z mobilno banko</div>
        <div class="muted" style="margin-top: 10mm; font-size: 6.8pt;">{{ $iss['vat_note'] }} {{ $iss['vat_statement'] }}</div>
    </div>
<div class="main">
        <div class="caps">Račun</div><div class="b" style="font-size: 26pt; line-height: 1.05;">{{ $inv->number }}</div>
        <table style="width: 100%; margin-top: 7mm;"><tr>
            <td style="vertical-align: top;"><div class="caps">Prejemnik</div><div class="b" style="font-size: 10.5pt;">{{ $cust['name'] }}</div><div>{{ $cust['address'] }}<br>{{ $cust['postal_code'] }} {{ $cust['city'] }}<br>{{ $taxLine }}</div></td>
            <td style="vertical-align: top; width: 45%;"><table style="width: 100%;">
                <tr><td class="muted">Datum</td><td class="r">{{ $iss['invoice_place'] }}, {{ d($inv->issue_date) }}</td></tr>
                <tr><td class="muted">Rok plačila</td><td class="r b">{{ d($inv->due_date) }}</td></tr>
                <tr><td class="muted">Opr. storitve</td><td class="r">{{ $service }}</td></tr></table></td>
        </tr></table>
        <div style="margin: 9mm 0 3mm;">Zadeva: <span class="b">{{ $inv->subject }}</span></div>
        @include('pdf.designs._lines', ['th' => 'padding: 4pt 3pt; font-size: 7pt; text-transform: uppercase; letter-spacing: .8pt; color: #2C4532; border-bottom: 1.2pt solid #3F5E45;', 'td' => 'padding: 6pt 3pt; border-bottom: .6pt solid #E1DFD7;'])
        <table style="width: 55%; margin-left: 45%; margin-top: 4mm;">
            <tr><td>Skupaj</td><td class="num">{{ money($inv->subtotal_cents) }}</td></tr>
            <tr><td>Popust</td><td class="num">{{ pct($inv->discount_bp) }}</td></tr>
            <tr><td class="b" style="padding-top: 4pt; border-top: 1.2pt solid #3F5E45; font-size: 12pt;">Za plačilo</td><td class="num b acc" style="padding-top: 4pt; border-top: 1.2pt solid #3F5E45; font-size: 12pt;">{{ money($inv->total_cents) }}</td></tr>
        </table>
        <div style="margin-top: 12mm; font-size: 7.6pt;">{{ $iss['payment_text'] }}</div>
        <div style="margin-top: 14mm;">@include('pdf.designs._sign')</div>
</div>
</body></html>
