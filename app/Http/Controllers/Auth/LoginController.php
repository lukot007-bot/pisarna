<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'login:'.Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Preveč poskusov. Poskusi znova čez '.RateLimiter::availableIn($key).' s.',
            ]);
        }

        $user = User::where('email', Str::lower($data['email']))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            AuditLog::record('auth.login_failed', null, 'Neuspešna prijava: '.$data['email']);
            throw ValidationException::withMessages(['email' => 'Napačen e-naslov ali geslo.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        if ($user->hasTwoFactorEnabled()) {
            $request->session()->put('login.id', $user->id);

            return redirect()->route('two-factor.challenge');
        }

        // Prva prijava: brez 2FA je dostopna samo nastavitev 2FA.
        Auth::login($user);
        AuditLog::record('auth.login', $user, 'Prijava (nastavitev 2FA)');

        return redirect()->route('two-factor.setup');
    }

    public function destroy(Request $request)
    {
        if (Auth::check()) {
            AuditLog::record('auth.logout', $request->user());
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
