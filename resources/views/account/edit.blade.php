<x-app-layout title="Moj profil">
    <h1 class="page mb-4">Moj profil</h1>
    <div class="grid max-w-xl gap-6">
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
    </div>
</x-app-layout>
