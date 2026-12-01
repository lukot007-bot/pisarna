<x-app-layout title="Pošiljanje">
    <h1 class="mb-4 text-2xl font-semibold">{{ $kind === 'storno' ? 'Obvestilo o stornu' : 'Pošiljanje računa' }} {{ $invoice->number }}</h1>

    @if ($kind === 'invoice' && ! ($invoice->customerData()['is_natural_person'] ?? false) && today()->gte('2028-01-01'))
        <div class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Od 1. 1. 2028 računov podjetjem ni dovoljeno pošiljati kot PDF po e-pošti (ZIERDED) – potreben je e-račun.
        </div>
    @endif

    <form method="POST" action="{{ route('invoices.send', $invoice) }}" class="card max-w-2xl space-y-4">
        @csrf
        <input type="hidden" name="kind" value="{{ $kind }}">
        <div>
            <label class="label">Prejemnik</label>
            <input class="input" type="email" name="to" value="{{ old('to', $to) }}" required>
            @error('to')<p class="error">{{ $message }}</p>@enderror
            @if (! $to)<p class="mt-1 text-xs text-amber-700">Naročnik nima vpisanega e-naslova za račune.</p>@endif
        </div>
        <div>
            <label class="label">Skrita kopija (BCC)</label>
            <input class="input" type="email" name="bcc" value="{{ old('bcc', $bcc) }}">
        </div>
        <div>
            <label class="label">Zadeva</label>
            <input class="input" name="subject" value="{{ old('subject', $subject) }}" required>
        </div>
        <div>
            <label class="label">Besedilo</label>
            <textarea class="input" name="body" rows="8" required>{{ old('body', $body) }}</textarea>
        </div>
        <p class="text-sm text-slate-600">Priloga: {{ $kind === 'storno' ? basename($invoice->cancel_notice_path) : $invoice->pdfFileName() }}</p>
        <div class="flex gap-2">
            <button class="btn-primary">Pošlji</button>
            <a href="{{ route('invoices.show', $invoice) }}" class="btn-secondary">Prekliči</a>
        </div>
    </form>
</x-app-layout>
