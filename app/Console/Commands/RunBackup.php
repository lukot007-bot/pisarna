<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Services\Backup\BackupManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

class RunBackup extends Command
{
    protected $signature = 'pisarna:backup {--no-s3 : Ne pošlji kopije na S3}';

    protected $description = 'Izdela, preveri in (opcijsko) na S3 pošlje varnostno kopijo baze in PDF-jev.';

    public function handle(BackupManager $backups): int
    {
        try {
            $result = $backups->create();
            $note = "{$result['file']}: ".plural($result['files'], 'datoteka', 'datoteki', 'datoteke', 'datotek')
                .", preverjeni PDF-ji računov: {$result['invoices']}";

            if (config('backup.s3.enabled') && ! $this->option('no-s3')) {
                $backups->uploadToS3($result['path']);
                $note .= ', poslano na S3';
            }

            $pruned = $backups->prune();
            $this->cleanupImports();

            AuditLog::record('backup.created', null, $note, ['size' => $result['size'], 'pruned' => $pruned]);
            $this->info("Kopija OK – {$note}.");

            return self::SUCCESS;
        } catch (Throwable $e) {
            Log::error('Varnostna kopija ni uspela', ['exception' => $e]);
            AuditLog::record('backup.failed', null, mb_substr($e->getMessage(), 0, 250));
            $this->sendAlert($e->getMessage());
            $this->error('Kopija NI uspela: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    private function sendAlert(string $message): void
    {
        $to = config('backup.alert_email');
        if (! $to) {
            return;
        }
        try {
            Mail::raw("Nočna varnostna kopija Pisarne ni uspela.\n\nNapaka: {$message}\n\nČas: ".now()->format('j.n.Y H:i'),
                fn ($m) => $m->to($to)->subject('Pisarna: varnostna kopija NI uspela'));
        } catch (Throwable $e) {
            Log::error('Opozorila o kopiji ni bilo mogoče poslati', ['exception' => $e]);
        }
    }

    private function cleanupImports(): void
    {
        foreach (Storage::disk('local')->files('import') as $file) {
            if (Storage::disk('local')->lastModified($file) < now()->subDay()->getTimestamp()) {
                Storage::disk('local')->delete($file);
            }
        }
    }
}
