@php use App\Models\WorkEvent; @endphp
<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <title>Astera – evidenca dogodkov</title>
    @include('pdf._styles')
    <style>
        @page { margin: 12mm 14mm 18mm; }
        .footer { bottom: -10mm; }
        .ev td { padding: 3pt 3pt; font-size: 7.8pt; }
        .ev th { padding: 3pt 3pt; font-size: 6.6pt; }
        .ev tr.m td { background: #F3F2EC; font-weight: bold; font-size: 7pt; text-transform: uppercase; letter-spacing: 1pt; color: #64665D; padding: 3pt 3pt; }
    </style>
</head>
<body>
@include('pdf._footer')

@include('pdf._header', ['docTitle' => 'EVIDENCA DOGODKOV', 'docNumber' => null])

<table style="width: 100%;"><tr>
    <td style="vertical-align: top;">
        <div class="caps">Naročnik</div>
        <div class="b" style="font-size: 10.5pt; margin-top: 1mm;">Astera foto agencija – tabela dogodkov</div>
        <div>Fotograf: Luka Kotnik</div>
    </td>
    <td style="vertical-align: top; width: 35%;">
        <table class="meta" style="width: 100%;">
            <tr><td class="muted">Obdobje</td><td class="r b">{{ d($from) }} – {{ d($to) }}</td></tr>
            <tr><td class="muted">Izpisano</td><td class="r">{{ d(today()) }}</td></tr>
        </table>
    </td>
</tr></table>

<table class="lines ev" style="margin-top: 5mm;">
    <thead><tr>
        <th style="width: 9%;">ID</th><th style="width: 7%;">Datum</th><th style="width: 6%;">Tip</th><th style="width: 9%;">Šport</th><th>Ime dogodka</th><th style="width: 12%;">Kraj</th>
        <th style="width: 5%;">Začetek</th><th style="width: 5%;">Konec</th><th style="width: 4.5%; text-align: right;">Ure</th><th style="width: 6%;">Prevoz</th><th style="width: 4%; text-align: right;">Km</th><th style="width: 9%;">Opomba</th>
    </tr></thead>
    <tbody>
    @php $month = null; @endphp
    @forelse ($events as $e)
        @if ($month !== $e->date->format('Y-m'))
            @php $month = $e->date->format('Y-m'); @endphp
            <tr class="m"><td colspan="12">{{ $e->monthLabel() }} {{ $e->date->format('Y') }}</td></tr>
        @endif
        <tr>
            <td class="muted">{{ $e->code }}</td><td>{{ d($e->date) }}</td><td>{{ $e->type }}</td><td>{{ $e->sport }}</td><td class="sb">{{ $e->name }}</td><td>{{ $e->location }}</td>
            <td>{{ $e->starts_at }}</td><td>{{ $e->ends_at }}</td><td class="num">{{ WorkEvent::hours($e->minutes) }}</td><td>{{ $e->transport }}</td>
            <td class="num">{{ $e->km ?: '' }}</td><td>{{ $e->note }}</td>
        </tr>
    @empty
        <tr><td colspan="12" class="c muted">V obdobju ni dogodkov.</td></tr>
    @endforelse
    </tbody>
</table>

<table style="width: 100%; margin-top: 6mm; page-break-inside: avoid;"><tr>
    <td style="vertical-align: top;">
        <table style="width: 70mm;">
            <tr><td style="padding: 2pt 0;">Št. dogodkov</td><td class="num b" style="padding: 2pt 0;">{{ $totals['count'] }}</td></tr>
            <tr><td style="padding: 2pt 0;">Ure skupaj</td><td class="num b" style="padding: 2pt 0;">{{ WorkEvent::hours($totals['minutes']) }}</td></tr>
            <tr><td style="padding: 2pt 0; border-top: 1.2pt solid #23251F;">Km skupaj</td><td class="num b" style="padding: 2pt 0; border-top: 1.2pt solid #23251F;">{{ $totals['km'] }}</td></tr>
        </table>
    </td>
    <td style="width: 70mm; vertical-align: bottom; padding-left: 4mm;">@include('pdf._signature')</td>
</tr></table>
</body>
</html>
