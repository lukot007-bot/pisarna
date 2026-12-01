<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <title>Storno računa {{ $invoice->number }}</title>
    @include('pdf._styles')
</head>
<body>
@include('pdf._footer')

@include('pdf._header', ['docTitle' => 'STORNO', 'docNumber' => 'računa '.$invoice->number])

@include('pdf._recipient', ['meta' => [
    'Kraj in datum' => ($invoice->place ?: $issuer['company_city']).', '.d($invoice->cancelled_at),
    'Storniran račun' => $invoice->number,
    'Datum računa' => d($invoice->issue_date),
], 'boldMeta' => ['Storniran račun']])

<div style="margin-top: 10mm; font-size: 13pt;" class="b">Obvestilo o stornu računa št. {{ $invoice->number }}</div>

<p style="margin-top: 5mm; font-size: 9.6pt; line-height: 1.5;">
    Račun št. <span class="b">{{ $invoice->number }}</span> z dne {{ d($invoice->issue_date) }} v znesku
    <span class="b">{{ money($invoice->total_cents) }}</span> (zadeva: {{ $invoice->subject }}) je storniran in ne velja.
    Prosim, da ga ne plačate oziroma ga izločite iz svoje evidence.
</p>
<p style="font-size: 9.6pt;"><span class="muted">Razlog:</span> {{ $invoice->cancel_reason }}</p>

<p class="muted small" style="margin-top: 8mm;">{{ $issuer['vat_note'] }}</p>

<div style="margin-top: 12mm;">@include('pdf._signature')</div>
</body>
</html>
