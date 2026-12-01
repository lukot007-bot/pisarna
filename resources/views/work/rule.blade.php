<x-app-layout title="Pravilo obračuna">
    <h1 class="mb-4 text-2xl font-semibold">{{ $rule->exists ? 'Pravilo: '.$rule->name : 'Novo pravilo obračuna' }}</h1>
    @if ($errors->any())
        <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="POST" action="{{ $rule->exists ? route('work.rules.update', $rule) : route('work.rules.store') }}" class="card max-w-3xl space-y-4">
        @csrf
        @if ($rule->exists) @method('PUT') @endif
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="label">Naročnik</label>
                <select class="input" name="customer_id" required>
                    <option value="">— izberi —</option>
                    @foreach ($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id', $rule->customer_id) == $c->id)>{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div><label class="label">Ime pravila</label><input class="input" name="name" value="{{ old('name', $rule->name) }}" required></div>
            <div><label class="label">Ime podjetja na obračunu</label><input class="input" name="statement_label" value="{{ old('statement_label', $rule->statement_label) }}" required></div>
            <div><label class="label">Številka obračuna ({MM}, {YYYY})</label><input class="input" name="number_pattern" value="{{ old('number_pattern', $rule->number_pattern) }}" required></div>
            <div><label class="label">Obdobje se začne na dan</label><input class="input" type="number" name="period_start_day" min="1" max="28" value="{{ old('period_start_day', $rule->period_start_day) }}" required></div>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="label">Cena €</label><input class="input text-right" name="price" value="{{ old('price', $rule->price_cents !== null ? money($rule->price_cents, false) : '') }}" required></div>
                <div><label class="label">Enota</label><input class="input" name="unit" value="{{ old('unit', $rule->unit) }}" required></div>
            </div>
            <div class="md:col-span-2"><label class="label">Vrstica na računu</label><input class="input" name="line_description" value="{{ old('line_description', $rule->line_description) }}" required></div>
        </div>
        <fieldset class="rounded-md border border-slate-200 p-4">
            <legend class="px-1 text-sm font-semibold">Dežurstvo (mesto v vrsti, menja se vsak ponedeljek)</legend>
            <label class="mb-3 flex items-center gap-2 text-sm"><input type="hidden" name="rota_enabled" value="0"><input type="checkbox" name="rota_enabled" value="1" @checked(old('rota_enabled', $rule->rota_enabled))> Predizpolni mesto v vrsti</label>
            <div class="grid gap-4 md:grid-cols-3">
                <div><label class="label">Zaporedje</label><input class="input" name="rota_sequence" value="{{ old('rota_sequence', $rule->rota_sequence) }}" placeholder="3,2,1"></div>
                <div><label class="label">Sidro: teden od</label><input class="input" type="date" name="rota_anchor_date" value="{{ old('rota_anchor_date', $rule->rota_anchor_date?->format('Y-m-d')) }}"></div>
                <div><label class="label">je bil na mestu</label><input class="input" type="number" min="1" max="9" name="rota_anchor_position" value="{{ old('rota_anchor_position', $rule->rota_anchor_position) }}"></div>
            </div>
        </fieldset>
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="show_zero_days" value="0"><input type="checkbox" name="show_zero_days" value="1" @checked(old('show_zero_days', $rule->show_zero_days))> Na obračunu izpiši tudi dneve z 0</label>
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked(old('active', $rule->active))> Aktivno</label>
        <p class="text-xs text-slate-500">Sprememba cene velja za obračune, ki še niso zaklenjeni.</p>
        <div class="flex gap-2"><button class="btn-primary">Shrani</button><a class="btn-secondary" href="{{ route('work.index') }}">Prekliči</a></div>
    </form>
</x-app-layout>
