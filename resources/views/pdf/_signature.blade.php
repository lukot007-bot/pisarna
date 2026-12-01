<div style="text-align: right; margin-top: 10mm; page-break-inside: avoid;">
    <div style="font-size: 10pt;">{{ $issuer['company_name'] }}</div>
    @if (! empty($issuer['no_stamp_text']))<div class="small muted">{{ $issuer['no_stamp_text'] }}</div>@endif
    @if ($signature)<img src="{{ $signature }}" style="height: 15mm; margin-top: 1mm;">@endif
</div>
