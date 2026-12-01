{{-- $th: slog glave, $td: slog celic, $zebra: barva vsake druge vrstice --}}
<table style="width: 100%;">
    <thead><tr>
        <th style="{{ $th }} text-align: left;">Storitev</th>
        <th style="{{ $th }} text-align: left; width: 16%;">Enota</th>
        <th style="{{ $th }} text-align: right; width: 15%;">Cena</th>
        <th style="{{ $th }} text-align: right; width: 10%;">Količina</th>
        <th style="{{ $th }} text-align: right; width: 17%;">Znesek</th>
    </tr></thead>
    <tbody>
    @foreach ($inv->lines as $i => $l)
        <tr style="{{ ($zebra ?? null) && $i % 2 ? 'background: '.$zebra.';' : '' }}">
            <td style="{{ $td }}">{{ $l->description }}</td>
            <td style="{{ $td }}">{{ $l->unit }}</td>
            <td style="{{ $td }}" class="num">{{ money($l->unit_price_cents) }}</td>
            <td style="{{ $td }}" class="num">{{ qty($l->quantity_milli) }}</td>
            <td style="{{ $td }}" class="num sb">{{ money($l->amount_cents) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
