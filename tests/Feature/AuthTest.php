<?php

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Schedule;
use PragmaRX\Google2FA\Google2FA;

it('gosta preusmeri na prijavo', function () {
    $this->get('/')->assertRedirect('/login');
    $this->get('/racuni')->assertRedirect('/login');
});

it('ob prvi prijavi zahteva nastavitev 2FA in jo vklopi', function () {
    $user = User::factory()->create(['email' => 'luka@example.com', 'password' => 'dolgo-geslo-123']);

    $this->post('/login', ['email' => 'luka@example.com', 'password' => 'dolgo-geslo-123'])
        ->assertRedirect(route('two-factor.setup'));

    // Brez 2FA ni dostopa do aplikacije.
    $this->get('/')->assertRedirect(route('two-factor.setup'));

    $this->get(route('two-factor.setup'))->assertOk()->assertSee('Nastavitev dvostopenjske prijave');
    $secret = session('2fa.pending_secret');

    $this->post('/2fa/nastavitev', ['code' => '000000'])->assertSessionHasErrors('code');
    $this->post('/2fa/nastavitev', ['code' => (new Google2FA)->getCurrentOtp($secret)])
        ->assertOk()->assertSee('Obnovitvene kode');

    expect($user->fresh()->hasTwoFactorEnabled())->toBeTrue()
        ->and($user->fresh()->two_factor_recovery_codes)->toHaveCount(8);
    $this->get('/')->assertOk();
});

it('prijava z 2FA: geslo, nato koda; koda velja samo enkrat', function () {
    $secret = (new Google2FA)->generateSecretKey(32);
    $user = User::factory()->create([
        'email' => 'luka@example.com', 'password' => 'dolgo-geslo-123',
        'two_factor_secret' => $secret, 'two_factor_confirmed_at' => now(),
    ]);

    $this->post('/login', ['email' => 'luka@example.com', 'password' => 'dolgo-geslo-123'])
        ->assertRedirect(route('two-factor.challenge'));
    $this->assertGuest();

    $code = (new Google2FA)->getCurrentOtp($secret);
    $this->post('/2fa', ['code' => $code])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);

    // Ista koda drugič ne deluje.
    $this->post('/logout');
    $this->post('/login', ['email' => 'luka@example.com', 'password' => 'dolgo-geslo-123']);
    $this->post('/2fa', ['code' => $code])->assertSessionHasErrors('code');
    $this->assertGuest();
});

it('sprejme obnovitveno kodo samo enkrat', function () {
    $user = User::factory()->create([
        'email' => 'luka@example.com', 'password' => 'dolgo-geslo-123',
        'two_factor_secret' => (new Google2FA)->generateSecretKey(32), 'two_factor_confirmed_at' => now(),
        'two_factor_recovery_codes' => ['abcde-fghij', 'klmno-pqrst'],
    ]);

    $this->post('/login', ['email' => 'luka@example.com', 'password' => 'dolgo-geslo-123']);
    $this->post('/2fa', ['recovery_code' => 'abcde-fghij'])->assertRedirect(route('dashboard'));
    expect($user->fresh()->two_factor_recovery_codes)->toBe(['klmno-pqrst']);
    expect(AuditLog::where('action', 'auth.recovery_code_used')->exists())->toBeTrue();
});

it('zabeleži neuspešne prijave in jih omeji', function () {
    User::factory()->create(['email' => 'luka@example.com', 'password' => 'dolgo-geslo-123']);

    foreach (range(1, 5) as $i) {
        $this->post('/login', ['email' => 'luka@example.com', 'password' => 'narobe'])->assertSessionHasErrors('email');
    }
    $this->post('/login', ['email' => 'luka@example.com', 'password' => 'dolgo-geslo-123'])
        ->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toStartWith('Preveč poskusov.');
    $this->assertGuest();

    expect(AuditLog::where('action', 'auth.login_failed')->count())->toBe(5);
});

it('nastavi varne lastnosti piškotka seje', function () {
    expect(config('session.cookie'))->toBe('pisarna_session')
        ->and(config('session.domain'))->toBeEmpty()
        ->and(config('session.http_only'))->toBeTrue();
});

it('ukaz pisarna:user ustvari uporabnika', function () {
    $this->artisan('pisarna:user', ['email' => 'Luka@Example.com', '--name' => 'Luka'])
        ->expectsQuestion('Geslo (najmanj 12 znakov)', 'zelo-dolgo-geslo')
        ->expectsQuestion('Ponovi geslo', 'zelo-dolgo-geslo')
        ->assertSuccessful();

    expect(User::where('email', 'luka@example.com')->exists())->toBeTrue();
});

it('ukaz pisarna:user --generate ustvari uporabnika z naključnim geslom', function () {
    $this->artisan('pisarna:user', ['email' => 'luka@example.com', '--generate' => true])->assertSuccessful();

    expect(User::where('email', 'luka@example.com')->first()->name)->toBe('Luka Kotnik');
});

it('nočna kopija je razporejena brez ločenega procesa', function () {
    $events = app(Schedule::class)->events();

    expect($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(CallbackEvent::class)
        ->and($events[0]->expression)->toBe('30 2 * * *');
});
