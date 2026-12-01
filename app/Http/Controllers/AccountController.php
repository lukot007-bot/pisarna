<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\Auth\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function edit(Request $request)
    {
        return view('account.edit', ['user' => $request->user()]);
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        $request->user()->forceFill(['password' => Hash::make($data['password'])])->save();
        AuditLog::record('auth.password_changed', $request->user());

        return back()->with('status', 'Geslo je spremenjeno.');
    }

    public function regenerateRecoveryCodes(Request $request, TwoFactor $twoFactor)
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        $codes = $twoFactor->generateRecoveryCodes();
        $request->user()->forceFill(['two_factor_recovery_codes' => $codes])->save();
        AuditLog::record('user.2fa_reset', $request->user(), 'Nove obnovitvene kode');

        return view('auth.recovery-codes', ['codes' => $codes]);
    }
}
