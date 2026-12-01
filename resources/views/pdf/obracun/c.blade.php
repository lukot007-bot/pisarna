<!DOCTYPE html><html lang="sl"><head><meta charset="utf-8">@include('pdf._styles')
<style>@page { margin: 13mm 17mm 18mm; } .footer { bottom: -10mm; } .rule { margin: 3mm 0 4mm; }
.wk td { padding: 1.3pt 4pt; font-size: 8pt; line-height: 1.1; } .wk tr.h td { background: #F3F2EC; font-size: 6.8pt; font-weight: bold; letter-spacing: .8pt; text-transform: uppercase; color: #3F5E45; padding: 2.5pt 4pt; }
.wk tr.s td { border-bottom: .8pt solid #E1DFD7; font-size: 7pt; color: #64665D; padding-bottom: 3pt; }</style></head><body>
@php
    // Pomožni podatki za vse različice
    $worked = $rows->where('worked', true);
    $weekdays = ['', 'pon', 'tor', 'sre', 'čet', 'pet', 'sob', 'ned'];
    $price = $statement->price_cents ?? $rule->price_cents;
@endphp
@include('pdf._footer')
@include('pdf._header', ['docTitle' => 'OBRAČUN', 'docNumber' => $statement->number])
@include('pdf._recipient', ['recipientLabel' => 'Podjetje', 'customer' => ['name' => $rule->statement_label], 'meta' => [
    'Termini dela za mesec' => $month, 'Obdobje' => d($statement->period_from).' – '.d($statement->period_to),
    'Kraj in datum' => ($issuer['invoice_place'] ?? 'Ljubljana').', '.d($statement->document_date)], 'boldMeta' => ['Termini dela za mesec']])
@php $weeks = $rows->groupBy(fn ($r) => $r['date']->copy()->startOfWeek()->toDateString()); @endphp
<table style="width: 100%; margin-top: 4mm;"><tr>
    <td style="width: 64%; vertical-align: top;">
        <table class="wk" style="width: 100%;">
            @foreach ($weeks as $monday => $days)
                <tr class="h"><td colspan="3">Teden od {{ \Illuminate\Support\Carbon::parse($monday)->format('j.n.') }} · {{ $days->first()['rota_position'] }}. mesto v vrsti</td></tr>
                @foreach ($days as $r)
                    <tr><td style="width: 12%;" class="muted">{{ $weekdays[$r['date']->isoWeekday()] }}</td><td style="width: 22%;" class="{{ $r['worked'] ? 'sb' : 'muted' }}">{{ d($r['date']) }}</td>
                        <td>@if ($r['worked'])<span class="acc b">●</span> {{ $r['description'] }}@else<span class="muted">–</span>@endif</td></tr>
                @endforeach
                <tr class="s"><td colspan="3" style="text-align: right;">{{ $days->where('worked', true)->count() }} {{ $days->where('worked', true)->count() === 1 ? 'termin' : 'terminov' }}</td></tr>
            @endforeach
        </table>
    </td>
    <td style="vertical-align: top; padding-left: 8mm;">
        <div style="background: #E3EBE2; border-radius: 6pt; padding: 4mm;">
            <div class="caps">Obračun</div>
            <div class="b acc" style="font-size: 22pt; margin-top: 1mm;">{{ money($statement->total_cents) }}</div>
            <div>{{ $statement->days_worked }} × {{ money($price) }} / {{ $rule->unit }}</div>
        </div>
        <div style="margin-top: 16mm;">@include('pdf._signature')</div>
    </td>
</tr></table>
</body></html>
