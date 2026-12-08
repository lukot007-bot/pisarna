@php use App\Models\WorkEvent; $isEdit = $event->exists; @endphp
<x-app-layout :title="$isEdit ? 'Dogodek '.$code : 'Nov dogodek'">
    <h1 class="page mb-1">{{ $isEdit ? 'Dogodek' : 'Nov dogodek' }}</h1>
    <p class="mb-4 text-sm text-muted">Astera · ID {{ $code }}{{ $isEdit ? '' : ' (dodeli se ob shranjevanju)' }}</p>

    @if ($errors->any())
        <div class="notice warn mb-4"><ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ $isEdit ? route('astera.update', $event) : route('astera.store') }}" class="space-y-4"
          x-data="{ s: @js(old('starts_at', $event->starts_at)), e: @js(old('ends_at', $event->ends_at)), k1: @js(old('km_start', $event->km_start)), k2: @js(old('km_end', $event->km_end)),
                    mins() { if (!/^\d{1,2}:\d{2}$/.test(this.s || '') || !/^\d{1,2}:\d{2}$/.test(this.e || '')) return null; const [a,b] = this.s.split(':').map(Number), [c,d] = this.e.split(':').map(Number); let m = c*60+d-(a*60+b); if (m < 0) m += 1440; return m; },
                    hrs() { const m = this.mins(); return m === null ? '–' : Math.floor(m/60) + ':' + String(m%60).padStart(2,'0'); },
                    km() { const a = parseInt(this.k1 || 0), b = parseInt(this.k2 || 0); return Math.max(0, b - a); } }">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="card grid grid-cols-1 gap-4 md:grid-cols-4">
            <div><label class="label" for="date">Datum</label><input class="input" type="date" id="date" name="date" value="{{ old('date', $event->date?->toDateString()) }}" required></div>
            <div>
                <label class="label" for="type">Tip dogodka</label>
                <input class="input" id="type" name="type" list="types" value="{{ old('type', $event->type) }}" required>
                <datalist id="types">@foreach ($types as $t)<option value="{{ $t }}">@endforeach</datalist>
            </div>
            <div class="md:col-span-2">
                <label class="label" for="sport">Šport</label>
                <input class="input" id="sport" name="sport" list="sports" value="{{ old('sport', $event->sport) }}">
                <datalist id="sports">@foreach ($sports as $t)<option value="{{ $t }}">@endforeach</datalist>
            </div>
            <div class="md:col-span-2"><label class="label" for="name">Ime dogodka</label><input class="input" id="name" name="name" value="{{ old('name', $event->name) }}" required placeholder="npr. PLT NK Olimpija - NK Maribor"></div>
            <div class="md:col-span-2">
                <label class="label" for="location">Kraj dogodka</label>
                <input class="input" id="location" name="location" list="locations" value="{{ old('location', $event->location) }}">
                <datalist id="locations">@foreach ($locations as $t)<option value="{{ $t }}">@endforeach</datalist>
            </div>
        </div>

        <div class="card grid grid-cols-2 gap-4 md:grid-cols-6">
            <div><label class="label" for="starts_at">Ura začetka</label><input class="input" type="time" id="starts_at" name="starts_at" x-model="s"></div>
            <div><label class="label" for="ends_at">Ura konca</label><input class="input" type="time" id="ends_at" name="ends_at" x-model="e"></div>
            <div class="col-span-2 flex items-end md:col-span-1"><p class="pb-2 text-sm">Skupaj <strong class="text-lg" x-text="hrs()"></strong> h</p></div>
            <div class="col-span-2 md:col-span-3">
                <label class="label" for="transport">Prevoz</label>
                <select class="input" id="transport" name="transport">
                    @foreach (WorkEvent::TRANSPORTS as $t)<option value="{{ $t }}" @selected(old('transport', $event->transport) === $t)>{{ $t }}</option>@endforeach
                </select>
            </div>
            <div><label class="label" for="km_start">Začetni km</label><input class="input" type="number" min="0" id="km_start" name="km_start" x-model="k1" inputmode="numeric"></div>
            <div><label class="label" for="km_end">Končni km</label><input class="input" type="number" min="0" id="km_end" name="km_end" x-model="k2" inputmode="numeric"></div>
            <div class="col-span-2 flex items-end md:col-span-1"><p class="pb-2 text-sm">Skupaj <strong class="text-lg" x-text="km()"></strong> km</p></div>
            <div class="col-span-2 md:col-span-3">
                <label class="label" for="note">Opomba</label>
                <input class="input" id="note" name="note" list="notes" value="{{ old('note', $event->note) }}" placeholder="npr. skonto poptv">
                <datalist id="notes">@foreach ($notes as $t)<option value="{{ $t }}">@endforeach</datalist>
            </div>
        </div>

        <div class="sticky bottom-[4.6rem] z-10 -mx-4 flex flex-wrap items-center gap-2 border-t border-line bg-white/95 px-4 py-3 md:static md:mx-0 md:border-0 md:bg-transparent md:p-0">
            <button class="btn-primary"><x-icon name="check" /> Shrani</button>
            @unless ($isEdit)<button class="btn-secondary" name="naslednji" value="1">Shrani in dodaj naslednjega</button>@endunless
            <a href="{{ route('astera.index') }}" class="btn-quiet hidden md:inline-flex">Prekliči</a>
        </div>
    </form>

    @if ($isEdit)
        <form method="POST" action="{{ route('astera.destroy', $event) }}" class="mt-4" onsubmit="return confirm('Izbrišem dogodek {{ $code }}?')">
            @csrf @method('DELETE')<button class="link flex items-center gap-1 text-sm text-warn"><x-icon name="trash" size="16" /> Izbriši dogodek</button>
        </form>
    @endif
</x-app-layout>
