<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PriceItemController;
use App\Http\Controllers\QrTestController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:20,1');
    Route::get('/2fa', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('/2fa', [TwoFactorController::class, 'verify'])->middleware('throttle:20,1');
});

Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/2fa/nastavitev', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('/2fa/nastavitev', [TwoFactorController::class, 'confirm'])->middleware('throttle:20,1');
});

Route::middleware(['auth', 'two-factor'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/racuni', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/racuni/nov', [InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/racuni', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('/racuni/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/racuni/{invoice}/uredi', [InvoiceController::class, 'edit'])->name('invoices.edit');
    Route::put('/racuni/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
    Route::delete('/racuni/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy');
    Route::get('/racuni/{invoice}/predogled', [InvoiceController::class, 'preview'])->name('invoices.preview');
    Route::post('/racuni/{invoice}/izdaj', [InvoiceController::class, 'issue'])->name('invoices.issue');
    Route::get('/racuni/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
    Route::get('/racuni/{invoice}/storno-pdf', [InvoiceController::class, 'cancelNoticePdf'])->name('invoices.cancel-notice');
    Route::post('/racuni/{invoice}/placan', [InvoiceController::class, 'markPaid'])->name('invoices.paid');
    Route::post('/racuni/{invoice}/neplacan', [InvoiceController::class, 'markUnpaid'])->name('invoices.unpaid');
    Route::post('/racuni/{invoice}/storno', [InvoiceController::class, 'cancel'])->name('invoices.cancel');
    Route::post('/racuni/{invoice}/kopija', [InvoiceController::class, 'duplicate'])->name('invoices.duplicate');
    Route::get('/racuni/{invoice}/poslji', [InvoiceController::class, 'emailForm'])->name('invoices.email');
    Route::post('/racuni/{invoice}/poslji', [InvoiceController::class, 'sendEmail'])->name('invoices.send');

    Route::resource('narocniki', CustomerController::class)
        ->parameters(['narocniki' => 'customer'])->names('customers')->except(['show', 'destroy']);
    Route::post('/narocniki/{customer}/arhiv', [CustomerController::class, 'toggleArchive'])->name('customers.archive');

    Route::resource('cenik', PriceItemController::class)
        ->parameters(['cenik' => 'priceItem'])->names('price-items')->except(['show']);

    Route::get('/uvoz', [ImportController::class, 'create'])->name('import.create');
    Route::post('/uvoz', [ImportController::class, 'upload'])->name('import.upload');
    Route::get('/uvoz/predogled', [ImportController::class, 'preview'])->name('import.preview');
    Route::post('/uvoz/potrdi', [ImportController::class, 'confirm'])->name('import.confirm');

    Route::get('/nastavitve', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/nastavitve', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/nastavitve/podpis', [SettingsController::class, 'uploadSignature'])->name('settings.signature');
    Route::get('/nastavitve/podpis', [SettingsController::class, 'signature'])->name('settings.signature.show');

    Route::get('/profil', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/profil/geslo', [AccountController::class, 'updatePassword'])->name('account.password');
    Route::post('/profil/obnovitvene-kode', [AccountController::class, 'regenerateRecoveryCodes'])->name('account.recovery-codes');

    Route::get('/dnevnik', AuditLogController::class)->name('audit.index');

    Route::get('/kopije', [BackupController::class, 'index'])->name('backups.index');
    Route::post('/kopije', [BackupController::class, 'store'])->name('backups.store');
    Route::get('/kopije/{file}', [BackupController::class, 'download'])->name('backups.download')
        ->where('file', '[A-Za-z0-9_.-]+');

    Route::get('/qr-test', [QrTestController::class, 'index'])->name('qr-test.index');
    Route::get('/qr-test/slika', [QrTestController::class, 'image'])->name('qr-test.image');
    Route::post('/qr-test', [QrTestController::class, 'store'])->name('qr-test.store');

    Route::get('/pomoc', HelpController::class)->name('help');
});
