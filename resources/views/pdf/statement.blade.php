<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <title>{{ $statement->number }}</title>
    @include('pdf._styles')
    <style>
        @page { margin: 13mm 17mm 18mm; }
        .footer { bottom: -10mm; }
        .rule { margin: 3mm 0 4mm; }
        .days td { padding: 1.2pt 4pt; font-size: 8pt; line-height: 1.12; }
        .days th { padding: 2pt 4pt; }
    </style>
</head>
<body>
@include('pdf._footer')

@include('pdf._header', ['docTitle' => 'OBRAČUN', 'docNumber' => $statement->number])

<table style="width: 100%;"><tr>
    <td style="vertical-align: top;">
        <div class="caps">Podjetje</div>
        <div class="b" style="font-size: 10.5pt; margin-top: 1mm;">{{ $rule->statement_label }}</div>
        <div>Termini dela za mesec <span class="b">{{ $month }}</span></div>
    </td>
    <td style="vertical-align: top; width: 45%;">
        <table class="meta" style="width: 100%;">
            <tr><td class="muted">Kraj in datum</td><td class="r">{{ $issuer['invoice_place'] ?? $issuer['company_city'] }}, {{ d($statement->document_date) }}</td></tr>
            <tr><td class="muted">Obdobje</td><td class="r">{{ d($statement->period_from) }} – {{ d($statement->period_to) }}</td></tr>
        </table>
    </td>
</tr></table>

<table style="width: 100%; margin-top: 4mm;"><tr>
    <td style="width: 62%; vertical-align: top;">
        <table class="lines days">
            <thead><tr><th style="width: 30%;">Datum</th><th style="width: 13%; text-align: center;">Delal</th><th>Naloga</th></tr></thead>
            <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td class="{{ $row['worked'] ? 'sb' : 'muted' }}">{{ d($row['date']) }}</td>
                    <td class="c {{ $row['worked'] ? 'b acc' : 'muted' }}">{{ $row['worked'] ? 1 : 0 }}</td>
                    <td class="{{ $row['worked'] ? '' : 'muted' }}">{{ $row['task'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </td>
    <td style="vertical-align: top; padding-left: 8mm;">
        <div class="caps">Obračun</div>
        <table style="width: 100%; margin-top: 2mm;">
            <tr><td style="padding: 2pt 0;">Št. dni dela</td><td class="num b" style="padding: 2pt 0;">{{ $statement->days_worked }}</td></tr>
            <tr><td style="padding: 2pt 0;">Cena na {{ $rule->unit }}</td><td class="num" style="padding: 2pt 0;">{{ money($statement->price_cents ?? $rule->price_cents) }}</td></tr>
            <tr><td class="b" style="padding: 5pt 0; border-top: 1.2pt solid #23251F; font-size: 11pt;">Skupaj</td><td class="num b acc" style="padding: 5pt 0; border-top: 1.2pt solid #23251F; font-size: 11pt;">{{ money($statement->total_cents) }}</td></tr>
        </table>
        <div style="margin-top: 20mm;">@include('pdf._signature')</div>
    </td>
</tr></table>
</body>
</html>
