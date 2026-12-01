{{-- Glava: izdajatelj levo, vrsta in številka dokumenta desno. $docTitle, $docNumber --}}
<table style="width: 100%;"><tr>
    <td style="vertical-align: top;">
        <div class="b" style="font-size: 13pt;">{{ $issuer['company_name'] }}</div>
        <div class="muted" style="margin-top: 1mm;">{{ $issuer['company_address'] }}, {{ $issuer['company_postal_code'] }} {{ $issuer['company_city'] }}<br>
            Dav. št. {{ $issuer['company_tax_number'] }} · Mat. št. {{ $issuer['company_registration_number'] }}<br>
            {{ collect([$issuer['company_phone'] ?? null, $issuer['company_email'] ?? null])->filter()->implode(' · ') }}</div>
    </td>
    <td style="vertical-align: top; text-align: right; width: 42%;">
        <div class="b acc" style="font-size: 20pt; letter-spacing: 1pt;">{{ $docTitle }}</div>
        @if (! empty($docNumber))<div class="b" style="font-size: 11pt;">{{ $docNumber }}</div>@endif
    </td>
</tr></table>
<div class="rule"></div>
