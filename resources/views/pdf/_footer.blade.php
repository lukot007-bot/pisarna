@php $ibanGrouped = trim(chunk_split(strtoupper(str_replace(' ', '', (string) $issuer['iban'])), 4, ' ')); @endphp
<div class="footer">{{ $issuer['company_name'] }} · TRR {{ $ibanGrouped }} · {{ $issuer['bank_name'] }} · BIC {{ $issuer['bic'] }}</div>
