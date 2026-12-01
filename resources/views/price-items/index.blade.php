<x-app-layout title="Cenik">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Cenik {{ $inactive ? '(neaktivne / arhiv)' : '' }}</h1>
        <div class="flex gap-2">
            <a href="{{ route('price-items.index', $inactive ? [] : ['neaktivne' => 1]) }}" class="btn-secondary">{{ $inactive ? 'Aktivne' : 'Neaktivne' }}</a>
            <a href="{{ route('price-items.create') }}" class="btn-primary">+ Nova postavka</a>
        </div>
    </div>
    <form method="GET" class="mb-4">
        @if ($inactive)<input type="hidden" name="neaktivne" value="1">@endif
        <input class="input max-w-sm" name="q" value="{{ $q }}" placeholder="Išči …">
    </form>
    <div class="card overflow-x-auto !p-0">
        <table class="table">
            <thead><tr><th>Storitev</th><th>Enota</th><th class="text-right">Cena</th><th>Kategorija</th></tr></thead>
            <tbody>
            @forelse ($items as $item)
                <tr class="hover:bg-slate-50">
                    <td><a class="link" href="{{ route('price-items.edit', $item) }}">{{ $item->name }}</a></td>
                    <td>{{ $item->unit }}</td>
                    <td class="text-right tabular-nums">{{ $item->hasFreePrice() ? 'prosta cena' : money($item->price_cents) }}</td>
                    <td class="text-slate-500">{{ $item->category }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">Ni postavk. <a class="link" href="{{ route('import.create') }}">Uvozi iz Excela</a>.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
