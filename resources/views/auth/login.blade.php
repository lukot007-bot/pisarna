<x-guest-layout>
    <form method="POST" action="{{ url('/login') }}" class="space-y-4">
        @csrf
        <div>
            <label class="label" for="email">E-naslov</label>
            <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            @error('email')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password">Geslo</label>
            <input class="input" id="password" type="password" name="password" required autocomplete="current-password">
        </div>
        <button class="btn-primary w-full">Prijava</button>
    </form>
</x-guest-layout>
