<?php

use App\Models\AuditLog;
use App\Models\BillingRule;
use App\Services\Backup\BackupManager;
use App\Services\Work\StatementService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Carbon::setTestNow('2026-12-02 10:00:00');
    config(['backup.path' => sys_get_temp_dir().'/pisarna-test-backups-'.uniqid(), 'backup.password' => 'test-geslo']);
});

afterEach(fn () => File::deleteDirectory(config('backup.path')));

it('ustvari šifrirano kopijo z bazo in PDF-ji ter jo preveri', function () {
    issuedInvoice();
    Storage::disk('local')->put('settings/signature.png', 'png');

    $this->artisan('pisarna:backup')->assertSuccessful();

    $backup = app(BackupManager::class)->latest();
    expect($backup)->not->toBeNull()
        ->and(AuditLog::where('action', 'backup.created')->count())->toBe(1);

    $zip = new ZipArchive;
    $zip->open($backup['path']);
    expect($zip->locateName('database.sqlite'))->not->toBeFalse()
        ->and($zip->locateName('files/invoices/2026/Racun_34-2026.pdf'))->not->toBeFalse()
        ->and($zip->locateName('files/settings/signature.png'))->not->toBeFalse()
        ->and($zip->getFromName('database.sqlite'))->toBeFalse(); // brez gesla ni berljivo
    $zip->close();
});

it('zazna manjkajoč PDF pri preverjanju', function () {
    $invoice = issuedInvoice();
    Storage::disk('local')->delete($invoice->pdf_path);

    $this->artisan('pisarna:backup')->assertFailed();
    expect(AuditLog::where('action', 'backup.failed')->first()->summary)->toContain('Racun_34-2026.pdf');
});

it('prenos kopije samo za prijavljene in samo veljavna imena', function () {
    $this->artisan('pisarna:backup')->assertSuccessful();
    $file = app(BackupManager::class)->latest()['file'];

    $this->get(route('backups.download', $file))->assertRedirect('/login');
    signIn();
    $this->get(route('backups.download', $file))->assertOk();
    $this->get(route('backups.download', '..%2F.env'))->assertNotFound();
});

it('ohrani zadnje kopije in pobriše stare', function () {
    $dir = app(BackupManager::class)->directory();
    foreach (range(1, 6) as $i) {
        $path = "{$dir}/pisarna-2026-11-0{$i}_023000.zip";
        file_put_contents($path, 'x');
        touch($path, now()->subDays(30 - $i)->getTimestamp());
    }

    expect(app(BackupManager::class)->prune())->toBe(3)
        ->and(app(BackupManager::class)->list())->toHaveCount(3);
});

it('kopija vsebuje PDF zaklenjenega obračuna', function () {
    $rule = BillingRule::create(BillingRule::proPlusDefaults() + ['customer_id' => proPlus()->id]);
    $service = app(StatementService::class);
    $statement = $service->forPeriod($rule, 2026, 11);
    $service->saveDays($statement, ['2026-11-03' => ['worked' => 1]]);
    $statement = $service->lock($statement);

    $this->artisan('pisarna:backup')->assertSuccessful();

    Storage::disk('local')->delete($statement->pdf_path);
    $this->artisan('pisarna:backup')->assertFailed();
});
