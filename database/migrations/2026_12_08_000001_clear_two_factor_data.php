<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 2FA je odstranjena (lastnik, 8. 12. 2026). Shranjene ključe in obnovitvene kode izbrišemo;
 * stolpci ostanejo (varna migracija, morebitna ponovna uvedba).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->update([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_timestep' => null,
        ]);
    }

    public function down(): void {}
};
