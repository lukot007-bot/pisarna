<div style="text-align: {{ $align ?? 'right' }};">
    <div class="sb" style="font-size: 9pt;">{{ $iss['company_name'] }}</div>
    <div class="muted" style="font-size: 7pt;">{{ $iss['no_stamp_text'] }}</div>
    @if ($sig)<img src="{{ $sig }}" style="height: 13mm; margin-top: 1mm;">@endif
</div>
