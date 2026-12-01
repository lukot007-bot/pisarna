<x-app-layout :title="$item->exists ? $item->name : 'Nova postavka'">
    <h1 class="mb-4 text-2xl font-semibold">{{ $item->exists ? 'Urejanje postavke' : 'Nova postavka' }}</h1>
    <form method="POST" action="{{ $item->exists ? route('price-items.update', $item) : route('price-items.store') }}" class="card max-w-2xl space-y-4">
        @csrf
        @if ($item->exists) @method('PUT') @endif
        <div>
            <label class="label">Storitev</label>
            <input class="input" name="name" value="{{ old('name', $item->name) }}" required>
            @error('name')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-4 md:grid-cols-3">
            <div>
                <label class="label">Enota</label>
                <input class="input" name="unit" value="{{ old('unit', $item->unit) }}" list="units" required>
                <datalist id="units">@foreach (['kos', 'ura', 'dan', 'termin', 'dogodek', 'fotografija', 'projekt', 'video', 'oseba'] as $u)<option value="{{ $u }}">@endforeach</datalist>
            </div>
            <div>
                <label class="label">Cena € (prazno = prosta cena)</label>
                <input class="input text-right" name="price" value="{{ old('price', $item->price_cents === null ? '' : money($item->price_cents, false)) }}" inputmode="decimal">
                @error('price')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">Kategorija</label>
                <input class="input" name="category" value="{{ old('category', $item->category) }}">
            </div>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked(old('active', $item->active))> Aktivna (prikaže se pri izbiri na računu)</label>
        <p class="text-xs text-slate-500">Sprememba cene ne vpliva na že izdane račune – cena se na računu zamrzne.</p>
        <div class="flex gap-2">
            <button class="btn-primary">Shrani</button>
            <a href="{{ route('price-items.index') }}" class="btn-secondary">Prekliči</a>
        </div>
    </form>
    @if ($item->exists)
        <form method="POST" action="{{ route('price-items.destroy', $item) }}" class="mt-4" onsubmit="return confirm('Izbrišem postavko? Raje jo označi kot neaktivno.')">
            @csrf @method('DELETE')<button class="link text-sm text-red-600">Izbriši postavko</button>
        </form>
    @endif
</x-app-layout>
