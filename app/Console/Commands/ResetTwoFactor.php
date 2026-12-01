<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ResetTwoFactor extends Command
{
    protected $signature = 'pisarna:reset-2fa {email}';

    protected $description = 'Izklopi 2FA (npr. ob izgubi telefona). Ob naslednji prijavi jo je treba nastaviti znova.';

    public function handle(): int
    {
        $user = User::where('email', strtolower($this->argument('email')))->first();
        if (! $user) {
            $this->error('Uporabnik ne obstaja.');

            return self::FAILURE;
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_timestep' => null,
        ])->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        AuditLog::record('user.2fa_reset', $user, 'Ponastavitev 2FA prek konzole');
        $this->info('2FA je ponastavljena, vse seje so odjavljene.');

        return self::SUCCESS;
    }
}
