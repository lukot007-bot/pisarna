<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <title>{{ $statement->number }}</title>
    @include('pdf._styles')
    <style>
        .days { width: 104mm; margin-top: 8mm; border: 1.4pt solid #000; }
        .days th { font-size: 7.6pt; font-weight: bold; border: 0.7pt solid #000; border-bottom: 1.4pt solid #000; padding: 3pt; text-align: center; }
        .days td { border: 0.7pt solid #000; padding: 0.6pt 3pt; text-align: center; font-size: 8.4pt; }
        .sum { width: 104mm; margin-top: 7mm; border: 1.4pt solid #000; }
        .sum td { border: 0.7pt solid #000; padding: 1.5pt 3pt; text-align: center; font-size: 8.4pt; }
    </style>
</head>
<body>
@include('pdf._footer')

<table style="width: 100%;">
    <tr>
        <td style="vertical-align: top; font-size: 11pt;">
            Podjetje: <span class="b">{{ $rule->statement_label }}</span><br>
            Termini dela za mesec: <span class="b">{{ $month }}</span>
        </td>
        <td style="vertical-align: top; text-align: right;">
            {{ $issuer['invoice_place'] ?? $issuer['company_city'] }}, {{ d($statement->document_date) }}<br>
            Št. dokumenta: {{ $statement->number }}
        </td>
    </tr>
</table>

<table class="days">
    <thead><tr><th style="width: 24%;">Datum</th><th style="width: 10%;">Delal</th><th>Naloga</th></tr></thead>
    <tbody>
    @foreach ($rows as $row)
        <tr>
            <td>{{ d($row['date']) }}</td>
            <td>{{ $row['worked'] ? 1 : 0 }}</td>
            <td>{{ $row['task'] }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<table class="sum">
    <tr><td colspan="2" class="b">Obračun</td></tr>
    <tr><td class="b" style="width: 39%;">Št. dni dela:</td><td>{{ $statement->days_worked }}</td></tr>
    <tr><td class="b">Skupaj eur:</td><td>{{ money($statement->total_cents) }}</td></tr>
</table>

@include('pdf._signature')
</body>
</html>
