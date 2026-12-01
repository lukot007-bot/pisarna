{{-- Izdajatelj levo, podatki dokumenta desno ($meta = [oznaka => vrednost]) --}}
<table class="head" style="width: 100%;">
    <tr>
        <td style="width: 58%;">
            <div class="company-name">{{ $issuer['company_name'] }}</div>
            <div>{{ $issuer['company_address'] }}</div>
            <div>{{ $issuer['company_postal_code'] }} {{ $issuer['company_city'] }}</div>
            <div>Dav. št.: {{ $issuer['company_tax_number'] }} ; Matična št.: {{ $issuer['company_registration_number'] }}</div>
            <div>Št. TRR: {{ $issuer['iban'] }}</div>
            <div>({{ $issuer['bank_name'] }}, BIC: {{ $issuer['bic'] }})</div>
            <div>{{ collect([$issuer['company_phone'] ?? null, $issuer['company_email'] ?? null])->filter()->implode(', ') }}</div>
        </td>
        <td style="width: 42%;">
            @foreach ($meta as $label => $value)
                <div><span class="b">{{ $label }}:</span> {{ $value }}</div>
            @endforeach
        </td>
    </tr>
</table>
