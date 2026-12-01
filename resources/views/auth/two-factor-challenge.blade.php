<x-guest-layout>
    <div x-data="{ recovery: {{ old('recovery_code') || $errors->has('recovery_code') ? 'true' : 'false' }} }">
        <form method="POST" action="{{ url('/2fa') }}" class="space-y-4">
            @csrf
            <p class="text-sm text-slate-600" x-show="!recovery">Vpiši 6-mestno kodo iz aplikacije za preverjanje (Google Authenticator, Aegis …).</p>
            <p class="text-sm text-slate-600" x-cloak x-show="recovery">Vpiši eno od obnovitvenih kod. Vsaka velja samo enkrat.</p>
            <div x-show="!recovery">
                <label class="label" for="code">Koda</label>
                <input class="input text-center text-lg tracking-widest" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" autofocus>
            </div>
            <div x-cloak x-show="recovery">
                <label class="label" for="recovery_code">Obnovitvena koda</label>
                <input class="input" id="recovery_code" name="recovery_code" autocomplete="off" x-bind:disabled="!recovery">
            </div>
            @error('code')<p class="error">{{ $message }}</p>@enderror
            <button class="btn-primary w-full">Potrdi</button>
            <button type="button" class="link text-sm" @click="recovery = !recovery"
                    x-text="recovery ? 'Uporabi kodo iz aplikacije' : 'Nimam telefona – uporabi obnovitveno kodo'"></button>
        </form>
    </div>
</x-guest-layout>
