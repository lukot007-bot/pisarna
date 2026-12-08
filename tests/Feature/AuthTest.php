<?php

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;

it('gosta preusmeri na prijavo', function () {
    $this->get('/')->assertRedirect('/login');
    $this->get('/racuni')->assertRedirect('/login');
    $this->get('/astera')->assertRedirect('/login');
});

it('prijava z e-naslovom in geslom, brez 2FA', function () {
    $user = User::factory()->create(['email' => 'luka@example.com', 'password' => 'dolgo-geslo-123']);

    $this->post('/login', ['email' => 'luka@example.com', 'password' => 'dolgo-geslo-123'])
        ->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
    $this->get('/')->assertOk();
    expect(AuditLog::where('action', 'auth.login')->count())->toBe(1);

    $this->get('/2fa')->assertNotFound();

    $this->post('/logout')->assertRedirect('/login');
    $this->assertGuest();
});

it('prijava preusmeri na želeno stran', function () {
    User::factory()->create(['email' => 'luka@example.com', 'password' => 'dolgo-geslo-123']);
    $this->get('/astera')->assertRedirect('/login');
    $this->post('/login', ['email' => 'luka@example.com', 'password' => 'dolgo-geslo-123'])->assertRedirect('/astera');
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

it('migracija izbriše shranjene podatke 2FA', function () {
    $user = User::factory()->create();
    DB::table('users')->where('id', $user->id)->update(['two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()]);

    (require database_path('migrations/2026_12_08_000001_clear_two_factor_data.php'))->up();

    $row = DB::table('users')->find($user->id);
    expect($row->two_factor_secret)->toBeNull()->and($row->two_factor_confirmed_at)->toBeNull();
});
