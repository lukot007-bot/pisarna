<div style="margin-top: 9mm;">
    <div class="small">{{ $recipientLabel ?? 'Prejemnik računa:' }}</div>
    <div class="b" style="font-size: 10.5pt;">{{ $customer['name'] ?? '' }}</div>
    <div>{{ $customer['address'] ?? '' }}</div>
    <div>{{ trim(($customer['postal_code'] ?? '').' '.($customer['city'] ?? '')) }}</div>
    @php $taxLine = \App\Models\Customer::taxLineFor($customer['tax_number'] ?? null, (bool) ($customer['is_vat_payer'] ?? false), $customer['country'] ?? 'SI'); @endphp
    @if ($taxLine)<div>{{ $taxLine }}</div>@endif
</div>
