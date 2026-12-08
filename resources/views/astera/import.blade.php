<x-app-layout title="Uvoz evidence Astera">
    <h1 class="page mb-4">Uvoz evidence Astera</h1>
    @if (! isset($parsed))
        <form method="POST" action="{{ route('astera.import.upload') }}" enctype="multipart/form-data" class="card max-w-2xl space-y-4">
            @csrf
            <p class="text-sm text-muted">Naloži Excel s tabelo dogodkov (stolpci ID, Mesec, Datum, Tip dogodka, Šport, Ime dogodka, Kraj, Ura začetka, Ura konca, …, Št. računa).
                Dogodki z isto številko računa (združene celice) postanejo pretekli obračuni. Ponovni uvoz ne podvoji dogodkov.</p>
            <input type="file" name="file" accept=".xlsx" class="block text-sm" required>
            @error('file')<p class="error">{{ $message }}</p>@enderror
            <button class="btn-primary"><x-icon name="upload" /> Preberi datoteko</button>
        </form>
    @else
        <div class="card mb-4 space-y-2 text-sm">
            <p><strong>{{ count($parsed['events']) }}</strong> dogodkov ({{ count($parsed['events']) - count($existing) }} novih), <strong>{{ count($parsed['settlements']) }}</strong> preteklih obračunov.</p>
            <ul class="list-inside list-disc">
                @foreach ($parsed['settlements'] as $s)<li>Račun {{ $s['invoice_number'] }}: {{ \Illuminate\Support\Carbon::parse($s['period_from'])->format('j.n.Y') }} – {{ \Illuminate\Support\Carbon::parse($s['period_to'])->format('j.n.Y') }} ({{ plural(count($s['codes']), 'dogodek', 'dogodka', 'dogodki', 'dogodkov') }})</li>@endforeach
            </ul>
            @foreach ($parsed['problems'] as $p)<p class="notice warn">{{ $p }}</p>@endforeach
        </div>
        <div class="card mb-4 hidden overflow-x-auto !p-0 md:block">
            <table class="table">
                <thead><tr><th>ID</th><th>Datum</th><th>Tip</th><th>Šport</th><th>Ime</th><th>Kraj</th><th>Ura</th><th>Km</th><th>Opomba</th><th></th></tr></thead>
                <tbody>
                @foreach ($parsed['events'] as $e)
                    <tr><td class="text-xs">{{ $e['code'] }}</td><td>{{ \Illuminate\Support\Carbon::parse($e['date'])->format('j.n.Y') }}</td><td>{{ $e['type'] }}</td><td>{{ $e['sport'] }}</td><td>{{ $e['name'] }}</td><td>{{ $e['location'] }}</td>
                        <td class="whitespace-nowrap">{{ $e['starts_at'] }}–{{ $e['ends_at'] }}</td><td>{{ ($e['km_end'] ?? 0) - ($e['km_start'] ?? 0) ?: '' }}</td><td class="text-xs">{{ $e['note'] }}</td>
                        <td>@if (in_array($e['code'], $existing))<span class="badge t-grey">že obstaja</span>@endif</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <form method="POST" action="{{ route('astera.import.confirm') }}" class="flex gap-2">
            @csrf
            <button class="btn-primary"><x-icon name="check" /> Potrdi uvoz</button>
            <a href="{{ route('astera.import') }}" class="btn-quiet">Prekliči</a>
        </form>
    @endif
</x-app-layout>
