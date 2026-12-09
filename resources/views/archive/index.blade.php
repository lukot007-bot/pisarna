<x-app-layout title="Arhiv">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="page">Letni arhiv</h1>
        <a href="{{ route('archive.import') }}" class="btn-secondary"><x-icon name="upload" /> Uvoz preteklih računov</a>
    </div>
    <p class="mb-4 max-w-3xl text-sm text-muted">Za vsako leto lahko preneseš <strong>knjigo izdanih računov</strong> (Excel) ali <strong>celoten arhiv</strong> (ZIP s knjigo,
        PDF-ji računov, obvestili o stornu ter obračuni PRO PLUS in Astera). Arhiv shrani na varno mesto – račune je treba hraniti 10 let.</p>

    <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($years as $y)
            <section class="card">
                <div class="mb-2 flex items-start justify-between gap-2">
                    <h2 class="sec">{{ $y['year'] }}</h2>
                    @if ($y['exported'])
                        <span class="badge t-ok">izvoženo {{ d($y['exported']) }}</span>
                    @elseif ($y['app'] && $y['year'] < now()->year)
                        <span class="badge t-warn">ni izvoženo</span>
                    @endif
                </div>
                <ul class="mb-4 space-y-0.5 text-sm text-muted">
                    <li>{{ plural($y['app'] + $y['past'], 'račun', 'računa', 'računi', 'računov') }}@if ($y['past']) <span class="text-xs">(od tega {{ $y['past'] }} iz Excela)</span>@endif</li>
                    @if ($y['files']['invoices'])<li>{{ $y['files']['invoices'] }} PDF računov{{ $y['files']['cancel'] ? ', '.$y['files']['cancel'].' storno' : '' }}</li>@endif
                    @if ($y['files']['statements'])<li>{{ plural($y['files']['statements'], 'obračun', 'obračuna', 'obračuni', 'obračunov') }} PRO PLUS</li>@endif
                    @if ($y['files']['settlements'])<li>{{ plural($y['files']['settlements'], 'obračun', 'obračuna', 'obračuni', 'obračunov') }} Astera</li>@endif
                </ul>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('archive.book', $y['year']) }}" class="btn-secondary"><x-icon name="download" /> Knjiga (Excel)</a>
                    @if ($y['app'])
                        <a href="{{ route('archive.zip', $y['year']) }}" class="btn-primary"><x-icon name="archive" /> Arhiv ZIP</a>
                    @endif
                </div>
            </section>
        @endforeach
    </div>

    <p class="mt-6 text-xs text-muted">
        @if ($pastCount)
            Uvoženih preteklih računov: {{ $pastCount }}. Štejejo se v prihodke, pragove in knjigo; ponovni uvoz jih posodobi.
        @else
            Račune, izdane pred Pisarno, lahko uvoziš iz Excelove evidence prihodkov – potem so pragovi in letni pregledi popolni.
        @endif
    </p>
</x-app-layout>
