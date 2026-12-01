@php use App\Models\WorkEvent; @endphp
<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <title>Astera – evidenca dogodkov</title>
    @include('pdf._styles')
    <style>
        @page { margin: 12mm 12mm 18mm 12mm; }
        .ev { width: 100%; margin-top: 5mm; }
        .ev th { font-size: 6.6pt; font-weight: bold; border: 0.6pt solid #9a9a9a; background: #ededed; padding: 3pt 3pt; text-align: left; }
        .ev td { font-size: 7.6pt; border: 0.6pt solid #cfcfcf; padding: 2.5pt 3pt; vertical-align: top; }
        .ev tr.m td { background: #f4f4f4; font-weight: bold; font-size: 7pt; }
        .footer { bottom: -12mm; }
    </style>
</head>
<body>
@include('pdf._footer')

<table style="width: 100%;">
    <tr>
        <td style="vertical-align: top;">
            <div class="b" style="font-size: 13pt;">Astera foto agencija – tabela dogodkov</div>
            <div>Fotograf: Luka Kotnik · {{ $issuer['company_name'] }}</div>
        </td>
        <td style="vertical-align: top; text-align: right;">
            <div>Obdobje: <span class="b">{{ d($from) }} – {{ d($to) }}</span></div>
            <div>Izpisano: {{ d(today()) }}</div>
        </td>
    </tr>
</table>

<table class="ev">
    <thead><tr>
        <th style="width: 9%;">ID</th><th style="width: 7%;">Datum</th><th style="width: 7%;">Tip</th><th style="width: 9%;">Šport</th><th>Ime dogodka</th><th style="width: 13%;">Kraj</th>
        <th style="width: 5%;">Začetek</th><th style="width: 5%;">Konec</th><th style="width: 4.5%;">Ure</th><th style="width: 6%;">Prevoz</th><th style="width: 4%;">Km</th><th style="width: 9%;">Opomba</th>
    </tr></thead>
    <tbody>
    @php $month = null; @endphp
    @forelse ($events as $e)
        @if ($month !== $e->date->format('Y-m'))
            @php $month = $e->date->format('Y-m'); @endphp
            <tr class="m"><td colspan="12">{{ $e->monthLabel() }} {{ $e->date->format('Y') }}</td></tr>
        @endif
        <tr>
            <td>{{ $e->code }}</td><td>{{ d($e->date) }}</td><td>{{ $e->type }}</td><td>{{ $e->sport }}</td><td>{{ $e->name }}</td><td>{{ $e->location }}</td>
            <td>{{ $e->starts_at }}</td><td>{{ $e->ends_at }}</td><td style="text-align: right;">{{ WorkEvent::hours($e->minutes) }}</td><td>{{ $e->transport }}</td>
            <td style="text-align: right;">{{ $e->km ?: '' }}</td><td>{{ $e->note }}</td>
        </tr>
    @empty
        <tr><td colspan="12" style="text-align: center;">V obdobju ni dogodkov.</td></tr>
    @endforelse
    </tbody>
</table>

<table style="margin-top: 5mm; border: 1pt solid #333;">
    <tr><td style="padding: 2pt 8pt; border: .6pt solid #999;" class="b">Št. dogodkov</td><td style="padding: 2pt 8pt; border: .6pt solid #999; text-align: right;">{{ $totals['count'] }}</td></tr>
    <tr><td style="padding: 2pt 8pt; border: .6pt solid #999;" class="b">Ure skupaj</td><td style="padding: 2pt 8pt; border: .6pt solid #999; text-align: right;">{{ WorkEvent::hours($totals['minutes']) }}</td></tr>
    <tr><td style="padding: 2pt 8pt; border: .6pt solid #999;" class="b">Km skupaj</td><td style="padding: 2pt 8pt; border: .6pt solid #999; text-align: right;">{{ $totals['km'] }}</td></tr>
</table>

@include('pdf._signature')
</body>
</html>
