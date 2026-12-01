<x-app-layout title="Test UPN QR">
    <h1 class="mb-4 text-2xl font-semibold">Test UPN QR</h1>
    <div class="grid gap-6 md:grid-cols-2">
        <div class="card text-center">
            <img src="{{ route('qr-test.image') }}" alt="UPN QR" class="mx-auto w-64">
            <p class="mt-2 text-sm text-slate-600">1,00 € → {{ $qr->recipientName }}, {{ $qr->recipientIban }}</p>
            <p class="text-xs text-slate-500">Referenca {{ $qr->reference }} · koda namena {{ $qr->purposeCode }}</p>
        </div>
        <div class="card space-y-3 text-sm">
            <p>Pred prvim pravim računom poskeniraj to kodo z <strong>vsaj tremi slovenskimi bančnimi aplikacijami</strong> (npr. NLB Klik, OTP, Intesa, Delavska hranilnica, N26 …).
                IBAN je nemški, zato preveri:</p>
            <ul class="list-inside list-disc text-slate-600">
                <li>ali aplikacija kodo sploh sprejme,</li>
                <li>ali pravilno izpolni prejemnika, IBAN, znesek, referenco in namen,</li>
                <li>ali preverjanje imena (VoP) potrdi ujemanje »{{ $qr->recipientName }}«.</li>
            </ul>
            <p class="text-slate-600">Plačilo lahko tudi izvedeš (1 €) in preveriš, da prispe na N26.</p>
            <pre class="overflow-x-auto rounded bg-slate-50 p-2 text-xs">{{ $qr->payload() }}</pre>
        </div>
    </div>

    <form method="POST" action="{{ route('qr-test.store') }}" class="card mt-6 grid gap-3 md:grid-cols-5 md:items-end">
        @csrf
        <div class="md:col-span-2"><label class="label">Banka / aplikacija</label><input class="input" name="bank" required></div>
        <div><label class="label">Datum</label><input class="input" type="date" name="tested_on" value="{{ today()->format('Y-m-d') }}" required></div>
        <div><label class="label">Rezultat</label>
            <select class="input" name="success"><option value="1">deluje</option><option value="0">ne deluje</option></select></div>
        <button class="btn-primary">Zapiši</button>
        <div class="md:col-span-5"><label class="label">Opomba</label><input class="input" name="note"></div>
    </form>

    <div class="card mt-6 overflow-x-auto !p-0">
        <table class="table">
            <thead><tr><th>Datum</th><th>Banka</th><th>Rezultat</th><th>Opomba</th></tr></thead>
            <tbody>
            @forelse ($tests as $t)
                <tr><td>{{ d($t->tested_on) }}</td><td>{{ $t->bank }}</td>
                    <td class="{{ $t->success ? 'text-green-700' : 'text-red-700' }}">{{ $t->success ? 'deluje' : 'ne deluje' }}</td><td>{{ $t->note }}</td></tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center text-slate-500">Še ni preizkusov.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
