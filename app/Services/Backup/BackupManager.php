<?php

namespace App\Services\Backup;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PDO;
use RuntimeException;
use Symfony\Component\Finder\Finder;
use ZipArchive;

/**
 * Varnostna kopija = ZIP z bazo (posnetek prek VACUUM INTO) in vsemi zasebnimi datotekami (PDF-ji, podpis).
 * Po izdelavi se kopija preveri: celovitost baze, prisotnost in kontrolne vsote datotek.
 */
class BackupManager
{
    public const PREFIX = 'pisarna-';

    public function directory(): string
    {
        $dir = config('backup.path');
        File::ensureDirectoryExists($dir, 0700);

        return $dir;
    }

    /** @return array{file:string, path:string, size:int, files:int, invoices:int} */
    public function create(): array
    {
        $dir = $this->directory();
        $stamp = now()->format('Y-m-d_His');
        $zipPath = "{$dir}/".self::PREFIX."{$stamp}.zip";
        $dbCopy = "{$dir}/tmp-{$stamp}.sqlite";
        $password = config('backup.password');

        try {
            DB::statement('VACUUM INTO ?', [$dbCopy]);

            $files = $this->privateFiles();
            $manifest = [
                'app' => 'Pisarna',
                'version' => trim((string) @file_get_contents(base_path('VERSION'))),
                'created_at' => now()->toIso8601String(),
                'database_sha256' => hash_file('sha256', $dbCopy),
                'files' => [],
            ];

            $zip = new ZipArchive;
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                throw new RuntimeException("ZIP datoteke {$zipPath} ni mogoče ustvariti.");
            }
            $this->addFile($zip, $dbCopy, 'database.sqlite', $password);
            foreach ($files as $relative => $absolute) {
                $this->addFile($zip, $absolute, 'files/'.$relative, $password);
                $manifest['files'][$relative] = hash_file('sha256', $absolute);
            }
            $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            if ($password) {
                $zip->setEncryptionName('manifest.json', ZipArchive::EM_AES_256, $password);
            }
            if (! $zip->close()) {
                throw new RuntimeException('ZIP datoteke ni bilo mogoče zapisati.');
            }
            @chmod($zipPath, 0600);

            $verified = $this->verify($zipPath);
        } catch (\Throwable $e) {
            @unlink($zipPath);
            throw $e;
        } finally {
            @unlink($dbCopy);
        }

        return ['file' => basename($zipPath), 'path' => $zipPath, 'size' => filesize($zipPath)] + $verified;
    }

    /**
     * Preveri kopijo: manifest, kontrolne vsote vseh datotek, PRAGMA integrity_check
     * in ali ima vsak izdan račun v bazi svoj PDF v kopiji.
     *
     * @return array{files:int, invoices:int}
     */
    public function verify(string $zipPath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Kopije ni mogoče odpreti.');
        }
        if ($password = config('backup.password')) {
            $zip->setPassword($password);
        }

        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        if (! is_array($manifest) || ! isset($manifest['files'])) {
            throw new RuntimeException('Manjka ali je poškodovan manifest.json.');
        }

        foreach ($manifest['files'] as $relative => $sha) {
            $content = $zip->getFromName('files/'.$relative);
            if ($content === false || hash('sha256', $content) !== $sha) {
                throw new RuntimeException("Datoteka {$relative} v kopiji manjka ali je poškodovana.");
            }
        }

        $db = $zip->getFromName('database.sqlite');
        if ($db === false || hash('sha256', $db) !== $manifest['database_sha256']) {
            throw new RuntimeException('Baza v kopiji manjka ali je poškodovana.');
        }
        $zip->close();

        $tmp = tempnam(sys_get_temp_dir(), 'pisarna-verify-');
        file_put_contents($tmp, $db);
        try {
            $pdo = new PDO('sqlite:'.$tmp);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $integrity = $pdo->query('PRAGMA integrity_check')->fetchColumn();
            if ($integrity !== 'ok') {
                throw new RuntimeException('PRAGMA integrity_check: '.$integrity);
            }
            $sql = 'SELECT pdf_path FROM invoices WHERE pdf_path IS NOT NULL UNION SELECT cancel_notice_path FROM invoices WHERE cancel_notice_path IS NOT NULL';
            if ($pdo->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'statements'")->fetchColumn()) {
                $sql .= " UNION SELECT pdf_path FROM statements WHERE status = 'locked' AND pdf_path IS NOT NULL";
            }
            $paths = $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
            $pdo = null;
        } finally {
            @unlink($tmp);
        }

        foreach ($paths as $path) {
            if (! isset($manifest['files'][$path])) {
                throw new RuntimeException("PDF {$path} je v bazi, v kopiji pa ga ni.");
            }
        }

        return ['files' => count($manifest['files']), 'invoices' => count($paths)];
    }

    public function uploadToS3(string $zipPath): void
    {
        $config = config('backup.s3');
        if (! config('backup.password')) {
            throw new RuntimeException('Za kopijo na S3 mora biti nastavljen BACKUP_PASSWORD (šifriranje).');
        }
        (new S3Uploader($config))->put($zipPath, $config['prefix'].basename($zipPath));
    }

    /** Pobriše kopije, starejše od nastavljenega števila dni (vedno obdrži zadnje 3). */
    public function prune(): int
    {
        $keepDays = max(1, (int) config('backup.keep_days'));
        $deleted = 0;
        foreach ($this->list()->slice(3) as $backup) {
            if ($backup['created_at']->lt(now()->subDays($keepDays))) {
                @unlink($backup['path']);
                $deleted++;
            }
        }

        return $deleted;
    }

    /** @return Collection<int, array{file:string, path:string, size:int, created_at:Carbon}> */
    public function list()
    {
        $dir = $this->directory();

        return collect(glob($dir.'/'.self::PREFIX.'*.zip') ?: [])
            ->map(fn ($path) => [
                'file' => basename($path),
                'path' => $path,
                'size' => filesize($path),
                'created_at' => Carbon::createFromTimestamp(filemtime($path)),
            ])
            ->sortByDesc('created_at')
            ->values();
    }

    public function latest(): ?array
    {
        return $this->list()->first();
    }

    public function pathFor(string $file): ?string
    {
        if (! preg_match('/^'.preg_quote(self::PREFIX, '/').'[0-9_-]+\.zip$/', $file)) {
            return null;
        }
        $path = $this->directory().'/'.$file;

        return is_file($path) ? $path : null;
    }

    /** @return array<string, string> relativna pot => absolutna pot */
    private function privateFiles(): array
    {
        $root = rtrim(Storage::disk('local')->path(''), '/\\');
        if (! is_dir($root)) {
            return [];
        }
        $files = [];
        foreach ((new Finder)->files()->in($root)->exclude('import')->ignoreDotFiles(true)->sortByName() as $file) {
            $files[str_replace('\\', '/', $file->getRelativePathname())] = $file->getRealPath();
        }

        return $files;
    }

    private function addFile(ZipArchive $zip, string $path, string $name, ?string $password): void
    {
        if (! $zip->addFile($path, $name)) {
            throw new RuntimeException("Datoteke {$name} ni mogoče dodati v ZIP.");
        }
        if ($password) {
            $zip->setEncryptionName($name, ZipArchive::EM_AES_256, $password);
        }
    }
}
