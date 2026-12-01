<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateUser extends Command
{
    protected $signature = 'pisarna:user {email?} {--name=}';

    protected $description = 'Ustvari uporabnika ali mu nastavi novo geslo (registracije v aplikaciji ni).';

    public function handle(): int
    {
        $email = Str::lower($this->argument('email') ?? text('E-naslov', required: true));
        $user = User::where('email', $email)->first();
        $name = $this->option('name') ?? ($user?->name ?? text('Ime', default: 'Luka Kotnik', required: true));
        $pass = password('Geslo (najmanj 12 znakov)', required: true);
        $confirm = password('Ponovi geslo', required: true);

        $validator = Validator::make(
            ['email' => $email, 'password' => $pass, 'password_confirmation' => $confirm],
            ['email' => ['required', 'email'], 'password' => ['required', 'confirmed', Password::min(12)]],
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if ($user) {
            $user->forceFill(['name' => $name, 'password' => Hash::make($pass)])->save();
            AuditLog::record('auth.password_changed', $user, 'Geslo nastavljeno prek konzole');
            $this->info("Geslo za {$email} je posodobljeno.");
        } else {
            $user = User::create(['name' => $name, 'email' => $email, 'password' => $pass]);
            AuditLog::record('user.created', $user, $email);
            $this->info("Uporabnik {$email} je ustvarjen. Ob prvi prijavi nastavi 2FA.");
        }

        return self::SUCCESS;
    }
}
