<div style="text-align: {{ $align ?? 'right' }}; page-break-inside: avoid;">
    <div class="sb" style="font-size: 9pt; white-space: nowrap;">{{ $issuer['company_name'] }}</div>
    @if (! empty($issuer['no_stamp_text']))<div class="muted" style="font-size: 7pt;">{{ $issuer['no_stamp_text'] }}</div>@endif
    @if ($signature)<img src="{{ $signature }}" style="height: 13mm; margin-top: 1mm;">@endif
</div>
