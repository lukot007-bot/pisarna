<?php

/**
 * Skupne funkcije za install.php in update.php. Brez Laravela, da delujejo tudi med zamenjavo kode.
 */
const PISARNA_PROTECTED = ['.env', 'database/database.sqlite', 'database/database.sqlite-wal', 'database/database.sqlite-shm', 'storage'];

function out(string $line): void
{
    global $LOG;
    $line = '['.date('Y-m-d H:i:s').'] '.$line;
    echo $line.PHP_EOL;
    if ($LOG) {
        file_put_contents($LOG, $line.PHP_EOL, FILE_APPEND);
    }
}

function fail(string $message): never
{
    out('NAPAKA: '.$message);
    exit(1);
}

function artisan(string $root, string $args, bool $mustSucceed = true): int
{
    $cmd = escapeshellarg(PHP_BINARY).' '.escapeshellarg($root.'/artisan').' '.$args.' --no-interaction 2>&1';
    exec($cmd, $output, $code);
    foreach ($output as $l) {
        out('  '.$l);
    }
    if ($code !== 0 && $mustSucceed) {
        fail("artisan {$args} (koda {$code})");
    }

    return $code;
}

function rrmdir(string $dir): void
{
    if (! is_dir($dir) || is_link($dir)) {
        @unlink($dir);

        return;
    }
    foreach (scandir($dir) as $f) {
        if ($f !== '.' && $f !== '..') {
            rrmdir($dir.'/'.$f);
        }
    }
    @rmdir($dir);
}

function acquireLock(string $root)
{
    $lock = fopen($root.'/storage/framework/pisarna-deploy.lock', 'c');
    if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
        fail('Druga namestitev že teče.');
    }

    return $lock;
}

/** Razpakira zip v začasno mapo in vrne pot. */
function extractRelease(string $zipPath, string $root): string
{
    $zip = new ZipArchive;
    if ($zip->open($zipPath) !== true) {
        fail("Ne morem odpreti {$zipPath}.");
    }
    if ($zip->locateName('artisan') === false || $zip->locateName('VERSION') === false || $zip->locateName('vendor/autoload.php') === false) {
        fail('To ni namestitveni paket Pisarne (manjka artisan, VERSION ali vendor).');
    }
    $tmp = $root.'/.release-'.date('YmdHis');
    if (! $zip->extractTo($tmp)) {
        fail('Razpakiranje ni uspelo (prostor na disku?).');
    }
    $zip->close();

    return $tmp;
}

/**
 * Zamenja kodo z novo: vsako vrhnjo mapo/datoteko iz paketa premakne na mesto stare.
 * .env, baza in storage/ ostanejo nedotaknjeni.
 */
function swapIn(string $release, string $root): void
{
    $stamp = date('YmdHis');
    $old = [];
    foreach (scandir($release) as $entry) {
        if ($entry === '.' || $entry === '..' || $entry === 'storage' || $entry === '.env') {
            continue;
        }
        if ($entry === 'database') {
            // database/: zamenjaj samo podmape s kodo, baze ne.
            foreach (['migrations', 'factories', 'seeders'] as $sub) {
                if (is_dir("{$release}/database/{$sub}")) {
                    if (file_exists("{$root}/database/{$sub}")) {
                        rename("{$root}/database/{$sub}", $old[] = "{$root}/database/{$sub}.old-{$stamp}");
                    }
                    @mkdir("{$root}/database", 0755, true);
                    rename("{$release}/database/{$sub}", "{$root}/database/{$sub}");
                }
            }

            continue;
        }
        if (file_exists("{$root}/{$entry}")) {
            rename("{$root}/{$entry}", $old[] = "{$root}/{$entry}.old-{$stamp}");
        }
        rename("{$release}/{$entry}", "{$root}/{$entry}");
    }

    // Mape v storage, ki jih nova verzija morda potrebuje
    foreach (['app/private', 'app/backups', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $d) {
        @mkdir("{$root}/storage/{$d}", 0775, true);
    }

    foreach ($old as $path) {
        rrmdir($path);
    }
    rrmdir($release);
}
