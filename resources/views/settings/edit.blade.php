@php
    $groups = [
        'Podjetje' => ['company_name', 'company_address', 'company_postal_code', 'company_city', 'company_tax_number', 'company_registration_number', 'company_phone', 'company_email'],
        'Banka in UPN QR' => ['iban', 'bic', 'bank_name', 'qr_recipient_name', 'qr_purpose_code'],
        'Računi' => ['invoice_place', 'payment_days', 'invoice_start_year', 'invoice_start_seq', 'pdf_filename_pattern'],
        'Besedila na računu' => ['payment_text', 'vat_note', 'vat_statement', 'no_stamp_text'],
        'Ponudbe' => ['quote_valid_days', 'quote_filename_pattern', 'quote_terms'],
        'Pragovi (opozorila na pregledu)' => ['vat_threshold', 'vat_threshold_year', 'flat_rate_limit'],
    ];
    $textareas = ['payment_text', 'quote_terms'];
    $hints = [
        'payment_text' => 'Oznake {iban}, {bank}, {bic} se zamenjajo s podatki zgoraj.',
        'pdf_filename_pattern' => 'Oznake: {leto}, {st} (034), {stevilka} (34-2026), {zadeva}, {narocnik}. Za obvestilo o stornu se »Račun« zamenja s »Storno«.',
        'qr_recipient_name' => 'Ime imetnika računa pri banki (banke preverjajo ujemanje imena in IBAN).',
        'qr_purpose_code' => 'SCVE = plačilo storitev. Če kakšna banka zavrne, uporabi OTHR.',
        'quote_terms' => 'Vsaka vrstica je ena alineja na ponudbi. Na posamezni ponudbi jih lahko spremeniš.',
        'vat_threshold' => 'Ko prihodki v zadnjih 12 mesecih presežejo prag, se moraš identificirati za DDV. 0 = brez opozorila.',
        'vat_threshold_year' => 'Prekoračitev v tekočem letu pomeni obveznost takoj.',
        'flat_rate_limit' => 'Za normirance s polnim zavarovanjem (preveri pri računovodji, pravila se spreminjajo).',
        'invoice_start_seq' => $startLocked ? 'Zaklenjeno – v tem letu je že izdan račun.' : 'Prvi račun v Pisarni bo imel to številko. Po prvi izdaji se zaklene.',
    ];
@endphp
<x-app-layout title="Nastavitve">
    <h1 class="page mb-4">Nastavitve</h1>

    @if ($errors->any())
        <div class="mb-4 notice warn">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('settings.update') }}" class="space-y-6">
        @csrf @method('PUT')
        @foreach ($groups as $heading => $keys)
            <div class="card">
                <h2 class="sec mb-4">{{ $heading }}</h2>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach ($keys as $key)
                        @php $locked = in_array($key, ['invoice_start_year', 'invoice_start_seq']) && $startLocked; @endphp
                        <div class="{{ in_array($key, $textareas) || str_ends_with($key, '_note') || $key === 'vat_statement' ? 'md:col-span-2' : '' }}">
                            <label class="label">{{ $labels[$key] }}</label>
                            @if (in_array($key, $textareas))
                                <textarea class="input" name="{{ $key }}" rows="{{ $key === 'payment_text' ? 3 : 7 }}">{{ old($key, $values[$key]) }}</textarea>
                            @else
                                <input class="input" name="{{ $key }}" value="{{ old($key, $values[$key]) }}" @disabled($locked)>
                            @endif
                            @if (isset($hints[$key]))<p class="mt-1 text-xs text-muted">{{ $hints[$key] }}</p>@endif
                            @error($key)<p class="error">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
        <button class="btn-primary">Shrani nastavitve</button>
        <p class="text-xs text-muted">Spremembe veljajo za nove račune. Izdani računi imajo podatke zamrznjene.</p>
    </form>

    <form method="POST" action="{{ route('settings.signature') }}" enctype="multipart/form-data" class="card mt-6 space-y-3">
        @csrf
        <h2 class="sec">Podpis</h2>
        @if ($hasSignature)<img src="{{ route('settings.signature.show') }}" alt="podpis" class="h-16 rounded border border-line bg-white p-1">@endif
        <p class="text-sm text-muted">PNG s prozornim ozadjem, priporočeno vsaj 600 px širine.</p>
        <input type="file" name="signature" accept="image/png" class="block text-sm" required>
        @error('signature')<p class="error">{{ $message }}</p>@enderror
        <button class="btn-secondary">Naloži podpis</button>
    </form>
</x-app-layout>
