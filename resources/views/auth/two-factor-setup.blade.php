<x-guest-layout>
    <h2 class="mb-2 text-lg font-semibold">Nastavitev dvostopenjske prijave (2FA)</h2>
    <p class="mb-4 text-sm text-slate-600">2FA je obvezna. Z aplikacijo za preverjanje (Google Authenticator, Aegis, 1Password …) poskeniraj kodo, nato vpiši 6-mestno kodo, ki jo prikaže.</p>
    <div class="mb-4 flex justify-center rounded-md bg-white p-2">{!! $qr !!}</div>
    <p class="mb-4 text-center text-xs text-slate-500">Ročni vnos ključa: <code class="break-all font-mono text-slate-700">{{ trim(chunk_split($secret, 4, ' ')) }}</code></p>
    <form method="POST" action="{{ url('/2fa/nastavitev') }}" class="space-y-4">
        @csrf
        <div>
            <label class="label" for="code">Koda iz aplikacije</label>
            <input class="input text-center text-lg tracking-widest" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required autofocus>
            @error('code')<p class="error">{{ $message }}</p>@enderror
        </div>
        <button class="btn-primary w-full">Vklopi 2FA</button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">@csrf<button class="link text-sm">Odjava</button></form>
</x-guest-layout>
