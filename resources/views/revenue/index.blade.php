<x-app-layout title="Prihodki">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="page">Prihodki {{ $year }}</h1>
        <form method="GET">
            <select name="leto" class="input !w-auto" onchange="this.form.submit()">
                @foreach ($years as $y)<option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>@endforeach
            </select>
        </form>
    </div>
    <p class="mb-4 text-sm text-muted">Izdani in plačani računi po datumu izdaje (brez osnutkov in storniranih). Zneski brez DDV (nisi zavezanec).
        @if ($pastCount) Vključenih je {{ $pastCount }} preteklih računov iz Excela (štejejo se kot plačani).@endif
        <a href="{{ route('archive.index') }}" class="underline">Knjiga izdanih računov in arhiv →</a></p>

    <div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-3">
        <div class="card !p-4"><div class="text-xs text-muted">Skupaj izdano</div><div class="text-lg font-semibold">{{ money($total) }}</div></div>
        <div class="card !p-4"><div class="text-xs text-muted">Od tega plačano</div><div class="text-lg font-semibold text-ok">{{ money($paid) }}</div></div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="card overflow-x-auto !p-0 lg:col-span-2">
            <table class="table">
                <thead><tr><th>Naročnik</th><th class="text-right">Računov</th><th class="text-right">Izdano</th><th class="text-right">Plačano</th><th class="text-right">Delež</th></tr></thead>
                <tbody>
                @forelse ($byCustomer as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td>
                        <td class="text-right">{{ $row['count'] }}</td>
                        <td class="text-right tabular-nums">{{ money($row['total']) }}</td>
                        <td class="text-right tabular-nums">{{ money($row['paid']) }}</td>
                        <td class="text-right">{{ $total ? number_format($row['total'] / $total * 100, 1, ',', '') : 0 }} %</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-muted">V tem letu ni izdanih računov.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card text-sm">
            <h2 class="sec mb-2">Po mesecih</h2>
            @php $max = max(1, $byMonth->max()); @endphp
            @foreach ($byMonth as $m => $sum)
                <div class="mb-1 flex items-center gap-2">
                    <span class="w-10 text-muted">{{ mb_substr(\App\Support\SlovenianDate::MONTHS[$m], 0, 3) }}</span>
                    <div class="h-3 rounded bg-accent" style="width: {{ round($sum / $max * 60) }}%"></div>
                    <span class="ml-auto tabular-nums text-ink">{{ $sum ? money($sum) : '' }}</span>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
