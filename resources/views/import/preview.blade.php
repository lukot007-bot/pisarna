<x-app-layout title="Predogled uvoza">
    <h1 class="mb-2 text-2xl font-semibold">Predogled uvoza</h1>
    <p class="mb-4 text-sm text-slate-600">Preglej predloge. Pri ceniku lahko postavko preimenuješ, spremeniš enoto ali izbereš, ali jo uvoziš kot aktivno, kot neaktivno (arhiv) ali sploh ne. Kombinacija <em>ime + enota</em> mora biti enolična.</p>

    @if ($errors->any())
        <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('import.confirm') }}" class="space-y-6">
        @csrf
        <div class="card overflow-x-auto !p-0">
            <h2 class="px-4 pt-4 font-semibold">Naročniki ({{ count($parsed['customers']) }})</h2>
            <table class="table">
                <thead><tr><th>Uvozi</th><th>Naziv</th><th>Naslov</th><th>Davčna</th><th>Zavezanec</th><th>Opombe</th></tr></thead>
                <tbody>
                @foreach ($parsed['customers'] as $i => $c)
                    @php $action = old("customers.$i.action", $c['action']); @endphp
                    <tr class="{{ $c['hints'] ? 'bg-amber-50' : '' }}">
                        <td>
                            <input type="hidden" name="customers[{{ $i }}][action]" value="skip">
                            <input type="checkbox" name="customers[{{ $i }}][action]" value="import" @checked($action === 'import')>
                        </td>
                        <td class="font-medium">{{ $c['name'] }}</td>
                        <td>{{ $c['address'] }}, {{ $c['postal_code'] }} {{ $c['city'] }}</td>
                        <td>{{ $c['tax_number'] }}</td>
                        <td>
                            <input type="hidden" name="customers[{{ $i }}][is_vat_payer]" value="0">
                            <input type="checkbox" name="customers[{{ $i }}][is_vat_payer]" value="1" @checked(old("customers.$i.is_vat_payer", $c['is_vat_payer']))>
                        </td>
                        <td class="text-xs text-amber-800">{{ implode(' ', $c['hints']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="card overflow-x-auto !p-0">
            <h2 class="px-4 pt-4 font-semibold">Cenik ({{ count($parsed['price_items']) }})</h2>
            <table class="table min-w-[60rem]">
                <thead><tr><th class="w-12">Vrst.</th><th>Ime</th><th class="w-32">Enota</th><th class="w-28 text-right">Cena</th><th class="w-40">Uvoz</th><th>Opombe</th></tr></thead>
                <tbody>
                @foreach ($parsed['price_items'] as $i => $p)
                    @php $action = old("price_items.$i.action", $p['action']); @endphp
                    <tr class="{{ $p['group'] ? 'bg-amber-50' : ($p['row'] === null ? 'bg-sky-50' : '') }}">
                        <td class="text-slate-500">{{ $p['row'] ?? 'nova' }}@if ($p['group'])<br><span class="text-xs text-amber-700">skupina {{ $p['group'] }}</span>@endif</td>
                        <td>
                            <input class="input" name="price_items[{{ $i }}][name]" value="{{ old("price_items.$i.name", $p['name']) }}">
                            @error("price_items.$i.name")<p class="error">{{ $message }}</p>@enderror
                        </td>
                        <td><input class="input" name="price_items[{{ $i }}][unit]" value="{{ old("price_items.$i.unit", $p['unit']) }}"></td>
                        <td class="text-right tabular-nums">{{ $p['price_cents'] === null ? 'prosta' : money($p['price_cents']) }}</td>
                        <td>
                            <select class="input" name="price_items[{{ $i }}][action]">
                                <option value="active" @selected($action === 'active')>aktivno</option>
                                <option value="inactive" @selected($action === 'inactive')>neaktivno (arhiv)</option>
                                <option value="skip" @selected($action === 'skip')>ne uvozi</option>
                            </select>
                        </td>
                        <td class="text-xs text-amber-800">{{ implode(' ', $p['hints']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex gap-2">
            <button class="btn-primary">Potrdi uvoz</button>
            <a href="{{ route('import.create') }}" class="btn-secondary">Prekliči</a>
        </div>
    </form>
</x-app-layout>
