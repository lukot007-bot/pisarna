<x-app-layout title="Moj profil">
    <h1 class="page mb-4">Moj profil</h1>
    <div class="grid gap-6 md:grid-cols-2">
        <form method="POST" action="{{ route('account.password') }}" class="card space-y-4">
            @csrf @method('PUT')
            <h2 class="sec">Sprememba gesla</h2>
            <p class="text-sm text-muted">{{ $user->email }}</p>
            <div>
                <label class="label">Trenutno geslo</label>
                <input class="input" type="password" name="current_password" required autocomplete="current-password">
                @error('current_password')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">Novo geslo (najmanj 12 znakov)</label>
                <input class="input" type="password" name="password" required autocomplete="new-password">
                @error('password')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">Ponovi novo geslo</label>
                <input class="input" type="password" name="password_confirmation" required autocomplete="new-password">
            </div>
            <button class="btn-primary">Shrani geslo</button>
        </form>
        <form method="POST" action="{{ route('account.recovery-codes') }}" class="card space-y-4">
            @csrf
            <h2 class="sec">Dvostopenjska prijava</h2>
            <p class="text-sm text-muted">2FA je vklopljena od {{ $user->two_factor_confirmed_at?->format('j.n.Y') }}. Preostalih obnovitvenih kod: <strong>{{ count($user->two_factor_recovery_codes ?? []) }}</strong>.</p>
            <p class="text-sm text-muted">Ob izgubi telefona: na strežniku zaženi <code>php artisan pisarna:reset-2fa {{ $user->email }}</code>.</p>
            <div>
                <label class="label">Trenutno geslo</label>
                <input class="input" type="password" name="current_password" required autocomplete="current-password">
            </div>
            <button class="btn-secondary">Ustvari nove obnovitvene kode</button>
        </form>
    </div>
</x-app-layout>
