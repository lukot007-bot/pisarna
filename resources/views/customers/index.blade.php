<x-app-layout title="Naročniki">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Naročniki {{ $archived ? '(arhiv)' : '' }}</h1>
        <div class="flex gap-2">
            <a href="{{ route('customers.index', $archived ? [] : ['arhiv' => 1]) }}" class="btn-secondary">{{ $archived ? 'Aktivni' : 'Arhiv' }}</a>
            <a href="{{ route('customers.create') }}" class="btn-primary">+ Nov naročnik</a>
        </div>
    </div>
    <form method="GET" class="mb-4">
        @if ($archived)<input type="hidden" name="arhiv" value="1">@endif
        <input class="input max-w-sm" name="q" value="{{ $q }}" placeholder="Išči po nazivu, davčni, kraju …">
    </form>
    <div class="card overflow-x-auto !p-0">
        <table class="table">
            <thead><tr><th>Naziv</th><th>Naslov</th><th>Davčna</th><th>E-pošta</th><th class="text-right">Računov</th><th></th></tr></thead>
            <tbody>
            @forelse ($customers as $c)
                <tr class="hover:bg-slate-50">
                    <td class="font-medium"><a class="link" href="{{ route('customers.edit', $c) }}">{{ $c->name }}</a></td>
                    <td>{{ $c->address }}, {{ $c->post() }}</td>
                    <td class="whitespace-nowrap">{{ $c->taxLine() }}</td>
                    <td>{{ $c->email }}</td>
                    <td class="text-right">{{ $c->invoices_count }}</td>
                    <td class="whitespace-nowrap text-right"><a class="link text-sm" href="{{ route('invoices.create', ['narocnik' => $c->id]) }}">+ račun</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">Ni naročnikov. <a class="link" href="{{ route('import.create') }}">Uvozi iz Excela</a>.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
