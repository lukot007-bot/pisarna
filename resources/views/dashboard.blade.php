<x-app-layout title="Pregled">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Pregled</h1>
        <a href="{{ route('invoices.create') }}" class="btn-primary">+ Nov račun</a>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-4">
        <div class="card !p-4"><div class="text-xs text-slate-500">Izdano {{ $year }} ({{ $issuedCount }})</div><div class="text-lg font-semibold">{{ money($issuedSum) }}</div></div>
        <div class="card !p-4"><div class="text-xs text-slate-500">Plačano {{ $year }}</div><div class="text-lg font-semibold text-green-700">{{ money($paidSum) }}</div></div>
        <div class="card !p-4"><div class="text-xs text-slate-500">Zapadli računi</div><div class="text-lg font-semibold {{ $overdue->isNotEmpty() ? 'text-red-700' : '' }}">{{ $overdue->count() }} · {{ money($overdue->sum('total_cents')) }}</div></div>
        <div class="card !p-4">
            <div class="text-xs text-slate-500">Zadnja varnostna kopija</div>
            @if ($lastBackup)
                <div class="text-lg font-semibold {{ $lastBackup['created_at']->lt(now()->subHours(36)) ? 'text-red-700' : '' }}">{{ $lastBackup['created_at']->diffForHumans() }}</div>
            @else
                <div class="text-lg font-semibold text-red-700">še nobene</div>
            @endif
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        @foreach ([['Zapadli računi', $overdue, 'Ni zapadlih računov. 👍'], ['Odprti računi (v roku)', $open, 'Ni odprtih računov.']] as [$heading, $list, $empty])
            <div class="card">
                <h2 class="mb-3 font-semibold">{{ $heading }}</h2>
                @forelse ($list as $inv)
                    <a href="{{ route('invoices.show', $inv) }}" class="flex justify-between border-b border-slate-100 py-2 text-sm hover:bg-slate-50">
                        <span><span class="font-medium">{{ $inv->number }}</span> · {{ $inv->customerName() }}</span>
                        <span class="tabular-nums">{{ money($inv->total_cents) }} · rok {{ d($inv->due_date) }}</span>
                    </a>
                @empty
                    <p class="text-sm text-slate-500">{{ $empty }}</p>
                @endforelse
            </div>
        @endforeach

        @if ($drafts->isNotEmpty())
            <div class="card">
                <h2 class="mb-3 font-semibold">Osnutki</h2>
                @foreach ($drafts as $inv)
                    <a href="{{ route('invoices.show', $inv) }}" class="flex justify-between border-b border-slate-100 py-2 text-sm hover:bg-slate-50">
                        <span>{{ $inv->customerName() }} · {{ $inv->subject }}</span>
                        <span class="tabular-nums">{{ money($inv->total_cents) }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>
