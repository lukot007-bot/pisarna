<x-app-layout :title="$customer->exists ? $customer->name : 'Nov naročnik'">
    <h1 class="mb-4 text-2xl font-semibold">{{ $customer->exists ? $customer->name : 'Nov naročnik' }}</h1>
    <form method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}" class="card max-w-3xl space-y-4">
        @csrf
        @if ($customer->exists) @method('PUT') @endif
        <div>
            <label class="label">Naziv</label>
            <input class="input" name="name" value="{{ old('name', $customer->name) }}" required>
            @error('name')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-4 md:grid-cols-4">
            <div class="md:col-span-2">
                <label class="label">Naslov</label>
                <input class="input" name="address" value="{{ old('address', $customer->address) }}">
            </div>
            <div>
                <label class="label">Poštna št.</label>
                <input class="input" name="postal_code" value="{{ old('postal_code', $customer->postal_code) }}">
            </div>
            <div>
                <label class="label">Kraj</label>
                <input class="input" name="city" value="{{ old('city', $customer->city) }}">
            </div>
        </div>
        <div class="grid gap-4 md:grid-cols-4">
            <div>
                <label class="label">Država</label>
                <input class="input" name="country" value="{{ old('country', $customer->country) }}" maxlength="2">
                @error('country')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="md:col-span-2">
                <label class="label">Davčna številka (brez »SI«)</label>
                <input class="input" name="tax_number" value="{{ old('tax_number', $customer->tax_number) }}">
                @error('tax_number')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">Rok plačila (dni)</label>
                <input class="input" type="number" name="payment_days" value="{{ old('payment_days', $customer->payment_days) }}" placeholder="privzeto">
            </div>
        </div>
        <div class="flex flex-wrap gap-6 text-sm">
            <label class="flex items-center gap-2"><input type="hidden" name="is_vat_payer" value="0"><input type="checkbox" name="is_vat_payer" value="1" @checked(old('is_vat_payer', $customer->is_vat_payer))> Zavezanec za DDV (na računu »ID za DDV: SI…«)</label>
            <label class="flex items-center gap-2"><input type="hidden" name="is_natural_person" value="0"><input type="checkbox" name="is_natural_person" value="1" @checked(old('is_natural_person', $customer->is_natural_person))> Fizična oseba</label>
        </div>
        <div>
            <label class="label">E-pošta za račune</label>
            <input class="input" type="email" name="email" value="{{ old('email', $customer->email) }}">
            @error('email')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label">Opomba</label>
            <textarea class="input" name="note" rows="2">{{ old('note', $customer->note) }}</textarea>
        </div>
        <div class="flex flex-wrap gap-2">
            <button class="btn-primary">Shrani</button>
            <a href="{{ route('customers.index') }}" class="btn-secondary">Prekliči</a>
        </div>
    </form>
    @if ($customer->exists)
        <form method="POST" action="{{ route('customers.archive', $customer) }}" class="mt-4">
            @csrf<button class="link text-sm">{{ $customer->archived_at ? 'Vrni iz arhiva' : 'Arhiviraj naročnika' }}</button>
        </form>
    @endif
</x-app-layout>
