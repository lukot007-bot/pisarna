{{-- Prejemnik levo, podatki dokumenta desno ($meta = [oznaka => vrednost]; vrednost v **…** je krepka) --}}
<table style="width: 100%;"><tr>
    <td style="vertical-align: top;">
        <div class="caps">{{ $recipientLabel ?? 'Prejemnik' }}</div>
        <div class="b" style="font-size: 10.5pt; margin-top: 1mm;">{{ $customer['name'] ?? '' }}</div>
        <div>
            @if (! empty($customer['address'])){{ $customer['address'] }}<br>@endif
            {{ trim(($customer['postal_code'] ?? '').' '.($customer['city'] ?? '')) }}
            @php $taxLine = \App\Models\Customer::taxLineFor($customer['tax_number'] ?? null, (bool) ($customer['is_vat_payer'] ?? false), $customer['country'] ?? 'SI'); @endphp
            @if ($taxLine)<br>{{ $taxLine }}@endif
        </div>
    </td>
    <td style="vertical-align: top; width: 45%;">
        <table class="meta" style="width: 100%;">
            @foreach (array_filter($meta, fn ($v) => $v !== null && $v !== '') as $label => $value)
                <tr><td class="muted">{{ $label }}</td><td class="r {{ in_array($label, $boldMeta ?? [], true) ? 'b' : '' }}">{{ $value }}</td></tr>
            @endforeach
        </table>
    </td>
</tr></table>
