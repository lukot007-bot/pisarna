<?php

/**
 * Posodobitev Pisarne iz zip paketa.
 *
 *  A) SSH:   php deploy/update.php ~/pisarna-posodobitve/pisarna-0.2.0.zip
 *  B) Brez SSH: zip naloži v ~/pisarna-posodobitve/ (File Manager) in dodaj ZAČASEN cron (vsakih 5 min):
 *            /opt/alt/php84/usr/bin/php /home/lukako13/pisarna.lukakotnik.com/deploy/update.php
 *     Skripta vzame najnovejši zip, ga namesti in premakne v ~/pisarna-posodobitve/opravljeno/.
 *     Potek: storage/logs/update.log. Po uspešni posodobitvi cron odstrani.
 *
 * Koraki: vzdrževalni način → varnostna kopija → zamenjava kode → migracije → predpomnilniki → konec vzdrževanja.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__.'/common.php';

$root = dirname(__DIR__);
$LOG = $root.'/storage/logs/update.log';
$inbox = (getenv('HOME') ?: dirname($root)).'/pisarna-posodobitve';

$zipPath = $argv[1] ?? null;
$fromInbox = false;
if (! $zipPath) {
    $candidates = glob($inbox.'/pisarna-*.zip') ?: [];
    if (! $candidates) {
        exit(0); // nič za namestiti (običajno pri cronu)
    }
    usort($candidates, fn ($a, $b) => filemtime($b) <=> filemtime($a));
    $zipPath = $candidates[0];
    $fromInbox = true;
}
if (! is_file($zipPath)) {
    fail("Paket {$zipPath} ne obstaja.");
}

$lock = acquireLock($root);
$current = trim((string) @file_get_contents($root.'/VERSION'));
out("Posodobitev iz {$zipPath} (trenutna verzija {$current})");

$release = extractRelease($zipPath, $root);
$newVersion = trim((string) file_get_contents($release.'/VERSION'));
out("Nova verzija: {$newVersion}");

artisan($root, 'down --retry=60');
out('Varnostna kopija pred posodobitvijo …');
if (artisan($root, 'pisarna:backup --no-s3', false) !== 0) {
    artisan($root, 'up', false);
    rrmdir($release);
    fail('Varnostna kopija ni uspela – posodobitev prekinjena, stara verzija še vedno teče.');
}

out('Zamenjava kode …');
swapIn($release, $root);

out('Migracije …');
artisan($root, 'migrate --force');
artisan($root, 'optimize:clear', false);
artisan($root, 'config:cache');
artisan($root, 'route:cache');
artisan($root, 'view:cache');
artisan($root, 'up');

if ($fromInbox) {
    @mkdir($inbox.'/opravljeno', 0700, true);
    rename($zipPath, $inbox.'/opravljeno/'.basename($zipPath));
}

out("OK: Pisarna {$newVersion} je nameščena. Če si uporabil začasni cron, ga zdaj odstrani.");
