<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Auth\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    public function __construct(private TwoFactor $twoFactor) {}

    public function setup(Request $request)
    {
        $user = $request->user();
        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('dashboard');
        }

        $secret = $request->session()->get('2fa.pending_secret');
        if (! $secret) {
            $secret = $this->twoFactor->generateSecret();
            $request->session()->put('2fa.pending_secret', $secret);
        }

        return view('auth.two-factor-setup', [
            'secret' => $secret,
            'qr' => $this->twoFactor->qrSvg($user, $secret),
        ]);
    }

    public function confirm(Request $request)
    {
        $request->validate(['code' => ['required', 'string']]);
        $user = $request->user();
        $secret = $request->session()->get('2fa.pending_secret');

        if (! $secret || ! $this->twoFactor->verify($user, $request->input('code'), $secret)) {
            throw ValidationException::withMessages(['code' => 'Koda ni pravilna. Preveri uro na telefonu in poskusi znova.']);
        }

        $codes = $this->twoFactor->generateRecoveryCodes();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $codes,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('2fa.pending_secret');
        $request->session()->regenerate();
        $request->session()->put('two_factor_passed', true);
        AuditLog::record('auth.2fa_enabled', $user);

        return view('auth.recovery-codes', ['codes' => $codes]);
    }

    public function challenge(Request $request)
    {
        if (! $request->session()->has('login.id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => ['nullable', 'string'], 'recovery_code' => ['nullable', 'string']]);

        $user = User::find($request->session()->get('login.id'));
        if (! $user) {
            return redirect()->route('login');
        }

        $key = '2fa:'.$user->id.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Preveč poskusov. Poskusi znova čez '.RateLimiter::availableIn($key).' s.']);
        }

        $usedRecovery = false;
        if ($request->filled('recovery_code')) {
            $ok = $this->twoFactor->useRecoveryCode($user, $request->input('recovery_code'));
            $usedRecovery = $ok;
        } else {
            $ok = $this->twoFactor->verify($user, (string) $request->input('code'));
        }

        if (! $ok) {
            RateLimiter::hit($key, 60);
            AuditLog::record('auth.2fa_failed', $user);
            throw ValidationException::withMessages(['code' => 'Koda ni pravilna.']);
        }

        RateLimiter::clear($key);
        $request->session()->forget('login.id');
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('two_factor_passed', true);

        AuditLog::record($usedRecovery ? 'auth.recovery_code_used' : 'auth.login', $user,
            $usedRecovery ? 'Preostalih kod: '.count($user->two_factor_recovery_codes ?? []) : null);

        return redirect()->intended(route('dashboard'));
    }
}
