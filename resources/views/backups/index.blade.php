<x-app-layout title="Varnostne kopije">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Varnostne kopije</h1>
        <form method="POST" action="{{ route('backups.store') }}">@csrf<button class="btn-primary">Ustvari kopijo zdaj</button></form>
    </div>
    <div class="card mb-6 text-sm text-slate-600 space-y-1">
        <p>Kopija se ustvari vsako noč ob 2.30 (cron). Vsebuje bazo in vse shranjene PDF-je ter podpis, po izdelavi se preveri.</p>
        <p>Šifriranje (AES-256): <strong class="{{ $encrypted ? 'text-green-700' : 'text-amber-700' }}">{{ $encrypted ? 'vklopljeno' : 'izklopljeno – nastavi BACKUP_PASSWORD v .env' }}</strong>
            · Kopija na S3: <strong>{{ $s3 ? 'vklopljena' : 'izklopljena' }}</strong></p>
    </div>
    <div class="card overflow-x-auto !p-0">
        <table class="table">
            <thead><tr><th>Datoteka</th><th>Čas</th><th class="text-right">Velikost</th><th></th></tr></thead>
            <tbody>
            @forelse ($backups as $b)
                <tr>
                    <td class="font-mono text-xs">{{ $b['file'] }}</td>
                    <td>{{ d($b['created_at'], 'j.n.Y H:i') }}</td>
                    <td class="text-right">{{ number_format($b['size'] / 1024 / 1024, 2, ',', '.') }} MB</td>
                    <td class="text-right"><a class="link" href="{{ route('backups.download', $b['file']) }}">Prenesi</a></td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">Še ni kopij.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($log->isNotEmpty())
        <div class="card mt-6 text-sm">
            <h2 class="mb-2 font-semibold">Zadnji zagoni</h2>
            <ul class="space-y-1">@foreach ($log as $l)<li class="{{ $l->action === 'backup.failed' ? 'text-red-700' : '' }}">{{ d($l->occurred_at, 'j.n.Y H:i') }} · {{ $l->actionLabel() }} · {{ $l->summary }}</li>@endforeach</ul>
        </div>
    @endif
</x-app-layout>
