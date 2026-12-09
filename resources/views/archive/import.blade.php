<x-app-layout title="Uvoz preteklih računov">
    <h1 class="page mb-4">Uvoz preteklih računov</h1>
    @if (! isset($parsed))
        <form method="POST" action="{{ route('archive.import.upload') }}" enctype="multipart/form-data" class="card max-w-2xl space-y-4">
            @csrf
            <p class="text-sm text-muted">Naloži Excelovo <strong>evidenco prihodkov</strong> (listi po letih, stolpci Zap. št., Št. listine, Datum listine, Datum opravljene storitve,
                Opis dogodka, Naziv stranke, Skupni znesek prihodkov). Prebrani bodo vsi listi.</p>
            <p class="text-sm text-muted">Pretekli računi se štejejo v prihodke, pragove (DDV, normiranec) in knjigo izdanih računov. Niso pravi računi v Pisarni –
                ne vplivajo na številčenje. Računi, ki so že izdani v Pisarni, se preskočijo; ponovni uvoz posodobi obstoječe.</p>
            <input type="file" name="file" accept=".xlsx" class="block text-sm" required>
            @error('file')<p class="error">{{ $message }}</p>@enderror
            <button class="btn-primary"><x-icon name="upload" /> Preberi datoteko</button>
        </form>
    @else
        <div class="card mb-4 space-y-3 text-sm">
            <p><strong>{{ count($parsed['rows']) }}</strong> računov · listi: {{ implode(', ', $parsed['sheets']) }}</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($byYear as $y => $s)<span class="badge t-ink">{{ $y }}: {{ $s['n'] }} · {{ money($s['total']) }}</span>@endforeach
            </div>
            @if ($inApp)<p class="text-muted">Preskočeni (že izdani v Pisarni): {{ implode(', ', $inApp) }}</p>@endif
            @foreach ($parsed['problems'] as $p)<p class="notice warn">{{ $p }}</p>@endforeach
        </div>
        <div class="card mb-4 hidden overflow-x-auto !p-0 md:block">
            <table class="table">
                <thead><tr><th>Št.</th><th>Datum</th><th>Storitev</th><th>Opis</th><th>Kupec</th><th class="text-right">Znesek</th><th></th></tr></thead>
                <tbody>
                @foreach ($parsed['rows'] as $r)
                    <tr @class(['text-muted' => in_array($r['number'], $inApp)])>
                        <td class="whitespace-nowrap">{{ $r['number'] }}</td><td class="whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($r['issue_date'])->format('j.n.Y') }}</td>
                        <td class="text-xs">{{ $r['service_period'] }}</td><td>{{ $r['description'] }}</td><td>{{ $r['customer_name'] }}</td>
                        <td class="text-right tabular-nums">{{ money($r['amount_cents']) }}</td>
                        <td>@if (in_array($r['number'], $inApp))<span class="badge t-grey">v Pisarni</span>@elseif (in_array($r['number'], $existing))<span class="badge t-grey">posodobi</span>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <form method="POST" action="{{ route('archive.import.confirm') }}" class="flex gap-2">
            @csrf
            <button class="btn-primary"><x-icon name="check" /> Potrdi uvoz</button>
            <a href="{{ route('archive.import') }}" class="btn-quiet">Prekliči</a>
        </form>
    @endif
</x-app-layout>
