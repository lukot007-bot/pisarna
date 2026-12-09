@php
    $keep = array_filter(['neaktivne' => $inactive ? 1 : null, 'q' => $q ?: null]);
    $units = ['kos', 'ura', 'dan', 'termin', 'dogodek', 'fotografija', 'projekt', 'video', 'oseba'];
    $editRow = old('row_id');
@endphp
<x-app-layout title="Cenik">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="page">Cenik</h1>
        <div class="flex gap-1 rounded-xl border border-line bg-white p-1 text-sm font-semibold">
            <a href="{{ route('price-items.index', array_filter(['q' => $q ?: null])) }}" class="rounded-lg px-3 py-1.5 {{ $inactive ? 'text-muted hover:text-ink' : 'bg-accent text-white' }}">Aktivne ({{ $counts['active'] }})</a>
            <a href="{{ route('price-items.index', array_filter(['neaktivne' => 1, 'q' => $q ?: null])) }}" class="rounded-lg px-3 py-1.5 {{ $inactive ? 'bg-accent text-white' : 'text-muted hover:text-ink' }}">Neaktivne ({{ $counts['inactive'] }})</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="notice warn mb-4" role="alert">
            @if ($editRow)<strong>Postavka ni shranjena.</strong> @endif
            {{ implode(' ', $errors->all()) }}
        </div>
    @endif

    <datalist id="units">@foreach ($units as $u)<option value="{{ $u }}">@endforeach</datalist>
    <datalist id="categories">@foreach ($categories as $c)<option value="{{ $c }}">@endforeach</datalist>

    {{-- Hitro dodajanje --}}
    <div x-data="{ open: @js($errors->any() && ! $editRow) }">
    <button type="button" class="btn-primary mb-4 w-full md:hidden" x-show="!open" @click="open = true; $nextTick(() => $refs.addName.focus())"><x-icon name="plus" /> Nova postavka</button>
    <form method="POST" action="{{ route('price-items.store', $keep) }}" :class="open ? 'grid' : 'hidden md:grid'" class="card mb-4 grid-cols-2 gap-3 md:grid-cols-[minmax(0,1fr)_7rem_8rem_11rem_auto] md:items-end">
        @csrf
        <input type="hidden" name="active" value="1">
        <div class="col-span-2 md:col-span-1">
            <label class="label" for="add-name">Nova postavka</label>
            <input class="input" id="add-name" x-ref="addName" name="name" value="{{ ! $editRow ? old('name') : '' }}" placeholder="npr. Fotografiranje – dogodek" required>
        </div>
        <div>
            <label class="label" for="add-unit">Enota</label>
            <input class="input" id="add-unit" name="unit" value="{{ ! $editRow ? old('unit', 'kos') : 'kos' }}" list="units" required>
        </div>
        <div>
            <label class="label" for="add-price">Cena €</label>
            <input class="input text-right" id="add-price" name="price" value="{{ ! $editRow ? old('price') : '' }}" inputmode="decimal" placeholder="prosta">
        </div>
        <div class="col-span-2 md:col-span-1">
            <label class="label" for="add-cat">Kategorija</label>
            <input class="input" id="add-cat" name="category" value="{{ ! $editRow ? old('category') : '' }}" list="categories">
        </div>
        <button class="btn-primary col-span-2 md:col-span-1"><x-icon name="plus" /> Dodaj</button>
    </form>
    </div>

    <div x-data="{ selected: [], ids: @js($items->pluck('id')), get allOn() { return this.ids.length && this.selected.length === this.ids.length }, toggleAll() { this.selected = this.allOn ? [] : [...this.ids] } }">
        <div class="mb-3 flex flex-wrap items-center gap-3">
            <form method="GET" class="min-w-0 flex-1">
                @if ($inactive)<input type="hidden" name="neaktivne" value="1">@endif
                <input class="input md:max-w-sm" name="q" value="{{ $q }}" placeholder="Išči po imenu ali kategoriji …">
            </form>
            {{-- Skupna dejanja --}}
            <form method="POST" action="{{ route('price-items.bulk', $keep) }}" x-show="selected.length" x-cloak class="flex flex-wrap items-center gap-2"
                  @submit="if ($event.submitter?.value === 'delete' && !confirm('Izbrišem izbrane postavke? Tiste na izdanih računih se samo deaktivirajo.')) $event.preventDefault()">
                @csrf
                <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
                <span class="text-sm font-semibold" x-text="'Izbrane: ' + selected.length"></span>
                @if ($inactive)
                    <button name="action" value="activate" class="btn-secondary">Aktiviraj</button>
                @else
                    <button name="action" value="deactivate" class="btn-secondary">Deaktiviraj</button>
                @endif
                <button name="action" value="delete" class="btn-quiet text-warn">Izbriši</button>
            </form>
        </div>

        <div class="card !p-0">
            <div class="hidden grid-cols-[2rem_minmax(0,1fr)_6rem_7rem_10rem_9.5rem] gap-3 border-b border-line px-5 py-3 text-[.72rem] font-bold tracking-[.08em] text-muted uppercase md:grid">
                <label class="flex items-center"><input type="checkbox" class="h-4 w-4" :checked="allOn" @change="toggleAll()" aria-label="Izberi vse"></label>
                <span>Storitev</span><span>Enota</span><span class="text-right">Cena</span><span>Kategorija</span><span></span>
            </div>

            @forelse ($items as $item)
                @php $isEdit = (string) $editRow === (string) $item->id; $isLocked = in_array($item->id, $locked, true); @endphp
                <div class="border-b border-line-soft last:border-0" x-data="{ edit: @js($isEdit) }">
                    {{-- Prikaz --}}
                    <div x-show="!edit" class="grid grid-cols-[2rem_minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1 px-4 py-3 md:grid-cols-[2rem_minmax(0,1fr)_6rem_7rem_10rem_9.5rem] md:px-5 md:py-2.5">
                        <label class="row-span-2 flex items-center md:row-span-1"><input type="checkbox" class="h-4 w-4" value="{{ $item->id }}" x-model.number="selected" aria-label="Izberi {{ $item->name }}"></label>
                        <button type="button" class="min-w-0 text-left font-medium hover:text-accent" @click="edit = true" title="Uredi">
                            <span class="block truncate">{{ $item->name }}</span>
                            <span class="block text-xs font-normal text-muted md:hidden">{{ $item->unit }}{{ $item->category ? ' · '.$item->category : '' }}</span>
                        </button>
                        <span class="hidden text-sm md:block">{{ $item->unit }}</span>
                        <span class="text-right text-sm tabular-nums {{ $item->hasFreePrice() ? 'text-muted' : 'font-semibold md:font-normal' }}">{{ $item->hasFreePrice() ? 'prosta cena' : money($item->price_cents) }}</span>
                        <span class="hidden truncate text-sm text-muted md:block">{{ $item->category }}</span>
                        <div class="col-span-2 col-start-2 flex items-center gap-3 text-sm md:col-span-1 md:col-start-auto md:justify-end">
                            <button type="button" class="link" @click="edit = true">Uredi</button>
                            <form method="POST" action="{{ route('price-items.toggle', [$item] + $keep) }}">@csrf @method('PATCH')
                                <button class="link">{{ $item->active ? 'Deaktiviraj' : 'Aktiviraj' }}</button></form>
                            @if ($isLocked)
                                <span class="text-muted" title="Postavka je na izdanih računih – lahko jo samo deaktiviraš."><x-icon name="lock" size="15" /></span>
                            @else
                                <form method="POST" action="{{ route('price-items.destroy', [$item] + $keep) }}" onsubmit="return confirm('Izbrišem postavko {{ addslashes($item->name) }}?')">@csrf @method('DELETE')
                                    <button class="text-muted hover:text-warn" title="Izbriši" aria-label="Izbriši {{ $item->name }}"><x-icon name="trash" size="16" /></button></form>
                            @endif
                        </div>
                    </div>

                    {{-- Urejanje v vrstici --}}
                    <form x-show="edit" x-cloak method="POST" action="{{ route('price-items.update', $item) }}" class="grid grid-cols-2 gap-3 bg-accent-soft/40 px-4 py-3 md:grid-cols-[2rem_minmax(0,1fr)_6rem_7rem_10rem_9.5rem] md:items-center md:px-5"
                          @keydown.escape="edit = false">
                        @csrf @method('PUT')
                        <input type="hidden" name="row_id" value="{{ $item->id }}">
                        <input type="hidden" name="active" value="{{ $item->active ? 1 : 0 }}">
                        @if ($inactive)<input type="hidden" name="neaktivne" value="1">@endif
                        @if ($q)<input type="hidden" name="q" value="{{ $q }}">@endif
                        <span class="hidden md:block"></span>
                        <div class="col-span-2 md:col-span-1"><label class="label md:sr-only">Storitev</label>
                            <input class="input" name="name" value="{{ $isEdit ? old('name') : $item->name }}" required></div>
                        <div><label class="label md:sr-only">Enota</label>
                            <input class="input" name="unit" value="{{ $isEdit ? old('unit') : $item->unit }}" list="units" required></div>
                        <div><label class="label md:sr-only">Cena €</label>
                            <input class="input text-right" name="price" value="{{ $isEdit ? old('price') : ($item->price_cents === null ? '' : money($item->price_cents, false)) }}" inputmode="decimal" placeholder="prosta"></div>
                        <div class="col-span-2 md:col-span-1"><label class="label md:sr-only">Kategorija</label>
                            <input class="input" name="category" value="{{ $isEdit ? old('category') : $item->category }}" list="categories"></div>
                        <div class="col-span-2 flex items-center gap-2 md:col-span-1 md:justify-end">
                            <button class="btn-primary !px-3 !py-1.5">Shrani</button>
                            <button type="button" class="btn-quiet !px-2 !py-1.5" @click="edit = false">Prekliči</button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="py-10 text-center text-muted">
                    @if ($q) Ni zadetkov za »{{ $q }}«.
                    @elseif ($inactive) Ni neaktivnih postavk.
                    @else Ni postavk. Dodaj prvo zgoraj ali jo <a class="link" href="{{ route('import.create') }}">uvozi iz Excela</a>.
                    @endif
                </div>
            @endforelse
        </div>
        <p class="mt-3 text-xs text-muted">Klik na ime odpre urejanje. Sprememba cene ne vpliva na že izdane račune. Postavk z izdanih računov (označene s ključavnico) ni mogoče izbrisati, lahko jih deaktiviraš.</p>
    </div>
</x-app-layout>
