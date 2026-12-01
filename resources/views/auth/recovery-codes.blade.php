<x-guest-layout>
    <h2 class="mb-2 text-lg font-semibold">Obnovitvene kode</h2>
    <p class="mb-4 text-sm text-slate-600">Shrani jih na varno (npr. natisni ali v upravitelj gesel). Prikazane so <strong>samo zdaj</strong>. Vsaka koda omogoči eno prijavo brez telefona.</p>
    <ul class="mb-4 grid grid-cols-2 gap-2 rounded-md bg-slate-50 p-4 font-mono text-sm">
        @foreach ($codes as $code)<li>{{ $code }}</li>@endforeach
    </ul>
    <a href="{{ route('dashboard') }}" class="btn-primary w-full">Shranil sem kode – naprej</a>
</x-guest-layout>
