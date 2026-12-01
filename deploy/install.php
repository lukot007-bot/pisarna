<?php

/**
 * Prva namestitev (enkrat). Razpakiran paket mora biti že v mapi aplikacije.
 *
 *  A) SSH:      php deploy/install.php luka@lukakotnik.com
 *  B) Brez SSH: ZAČASEN cron (enkrat, npr. čez 2 minuti):
 *               /opt/alt/php84/usr/bin/php /home/lukako13/pisarna.lukakotnik.com/deploy/install.php luka@lukakotnik.com
 *
 * Naredi: .env (iz .env.example) z novim APP_KEY, bazo SQLite, migracije, predpomnilnike in uporabnika
 * z naključnim geslom, ki ga zapiše v storage/app/ZACETNO-GESLO.txt (preberi v File Managerju in datoteko IZBRIŠI).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__.'/common.php';

$root = dirname(__DIR__);
@mkdir($root.'/storage/logs', 0775, true);
$LOG = $root.'/storage/logs/install.log';
$email = strtolower(trim($argv[1] ?? ''));
if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fail('Uporaba: php deploy/install.php tvoj@email.si');
}

foreach (['pdo_sqlite', 'gd', 'zip', 'mbstring', 'openssl', 'intl', 'fileinfo'] as $ext) {
    if (! extension_loaded($ext)) {
        fail("Manjka PHP razširitev {$ext} (cPanel → Select PHP Version).");
    }
}
if (PHP_VERSION_ID < 80300) {
    fail('Potreben je PHP 8.3 ali novejši, teče '.PHP_VERSION.'.');
}

$lock = acquireLock($root);

if (! file_exists($root.'/.env')) {
    $env = file_get_contents($root.'/.env.example');
    $env = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=base64:'.base64_encode(random_bytes(32)), $env);
    file_put_contents($root.'/.env', $env);
    chmod($root.'/.env', 0600);
    out('.env je ustvarjen (nastavi še MAIL_PASSWORD, BACKUP_PASSWORD, BACKUP_ALERT_EMAIL).');
} else {
    out('.env že obstaja – ga ne spreminjam.');
}

foreach (['app/private', 'app/backups', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $d) {
    @mkdir("{$root}/storage/{$d}", 0775, true);
}
if (! file_exists($root.'/database/database.sqlite')) {
    touch($root.'/database/database.sqlite');
    chmod($root.'/database/database.sqlite', 0600);
    out('Baza database/database.sqlite je ustvarjena.');
}

artisan($root, 'migrate --force');
artisan($root, 'config:cache');
artisan($root, 'route:cache');
artisan($root, 'view:cache');

$password = rtrim(strtr(base64_encode(random_bytes(15)), '+/', 'Kx'), '=');
// Ukaz pisarna:user je interaktiven (cron nima terminala), zato uporabnika ustvarimo neposredno.
$php = <<<'PHP'
require $argv[1].'/vendor/autoload.php';
$app = require $argv[1].'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$u = App\Models\User::firstOrNew(['email' => $argv[2]]);
$u->name = $u->name ?: 'Luka Kotnik';
$u->password = $argv[3];
$u->save();
App\Models\AuditLog::record('user.created', $u, 'Prva namestitev');
echo "ok";
PHP;
$cmd = escapeshellarg(PHP_BINARY).' -r '.escapeshellarg($php).' '.escapeshellarg($root).' '.escapeshellarg($email).' '.escapeshellarg($password);
exec($cmd.' 2>&1', $o, $c);
if ($c !== 0) {
    fail('Uporabnika ni bilo mogoče ustvariti: '.implode(' ', $o));
}

$file = $root.'/storage/app/ZACETNO-GESLO.txt';
file_put_contents($file, "Pisarna – začetna prijava\nE-naslov: {$email}\nGeslo: {$password}\n\nPo prvi prijavi nastavi 2FA, v Mojem profilu zamenjaj geslo in TO DATOTEKO IZBRIŠI.\n");
chmod($file, 0600);

out("OK: namestitev končana. Geslo za {$email} je v storage/app/ZACETNO-GESLO.txt. Odstrani začasni cron in dodaj stalnega za schedule:run.");
