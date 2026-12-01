<div class="footer">
    {{ $issuer['company_name'] }}, {{ $issuer['company_address'] }}, {{ $issuer['company_postal_code'] }} {{ $issuer['company_city'] }}; davčna številka: {{ $issuer['company_tax_number'] }}; matična številka: {{ $issuer['company_registration_number'] }};<br>
    transakcijski račun odprt pri {{ $issuer['bank_name'] }} ({{ $issuer['iban'] }}).
</div>
