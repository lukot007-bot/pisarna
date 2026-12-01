<x-app-layout title="Dnevnik">
    <h1 class="mb-4 text-2xl font-semibold">Revizijski dnevnik</h1>
    <form method="GET" class="mb-4">
        <select name="dejanje" class="input !w-auto" onchange="this.form.submit()">
            <option value="">Vsa dejanja</option>
            @foreach (['auth' => 'Prijave', 'invoice' => 'Računi', 'statement' => 'Obračuni', 'settings' => 'Nastavitve', 'import' => 'Uvoz', 'backup' => 'Varnostne kopije', 'user' => 'Uporabnik'] as $k => $v)
                <option value="{{ $k }}" @selected($action === $k)>{{ $v }}</option>
            @endforeach
        </select>
    </form>
    <div class="card overflow-x-auto !p-0">
        <table class="table">
            <thead><tr><th>Čas</th><th>Dejanje</th><th>Opis</th><th>IP</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="whitespace-nowrap">{{ d($log->occurred_at, 'j.n.Y H:i:s') }}</td>
                    <td class="whitespace-nowrap">{{ $log->actionLabel() }}</td>
                    <td>
                        @if ($log->subject_type === 'Invoice' && $log->subject_id)
                            <a class="link" href="{{ route('invoices.show', $log->subject_id) }}">{{ $log->summary }}</a>
                        @else
                            {{ $log->summary }}
                        @endif
                        @if ($log->action === 'settings.updated' && $log->data)
                            <details class="text-xs text-slate-500"><summary>podrobnosti</summary>
                                @foreach ($log->data as $key => $change)
                                    <div><strong>{{ $key }}</strong>: {{ is_array($change) ? json_encode($change['old'] ?? null, JSON_UNESCAPED_UNICODE).' → '.json_encode($change['new'] ?? null, JSON_UNESCAPED_UNICODE) : '' }}</div>
                                @endforeach
                            </details>
                        @endif
                    </td>
                    <td class="text-xs text-slate-500">{{ $log->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">Dnevnik je prazen.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</x-app-layout>
