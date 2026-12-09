<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AsteraController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\MoreController;
use App\Http\Controllers\PriceItemController;
use App\Http\Controllers\QrTestController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\RevenueController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\WorkController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:20,1');
});

Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

Route::middleware('auth')->group(function () {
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

    Route::resource('narocniki', CustomerController::class)
        ->parameters(['narocniki' => 'customer'])->names('customers')->except(['show', 'destroy']);
    Route::post('/narocniki/{customer}/arhiv', [CustomerController::class, 'toggleArchive'])->name('customers.archive');

    Route::post('/cenik/skupno', [PriceItemController::class, 'bulk'])->name('price-items.bulk');
    Route::patch('/cenik/{priceItem}/stanje', [PriceItemController::class, 'toggle'])->name('price-items.toggle');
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

    Route::get('/dnevnik', AuditLogController::class)->name('audit.index');

    Route::get('/kopije', [BackupController::class, 'index'])->name('backups.index');
    Route::post('/kopije', [BackupController::class, 'store'])->name('backups.store');
    Route::get('/kopije/{file}', [BackupController::class, 'download'])->name('backups.download')
        ->where('file', '[A-Za-z0-9_.-]+');

    Route::get('/qr-test', [QrTestController::class, 'index'])->name('qr-test.index');
    Route::get('/qr-test/slika', [QrTestController::class, 'image'])->name('qr-test.image');
    Route::post('/qr-test', [QrTestController::class, 'store'])->name('qr-test.store');

    Route::get('/pomoc', HelpController::class)->name('help');
    Route::get('/vec', MoreController::class)->name('more');

    Route::get('/evidenca', [WorkController::class, 'index'])->name('work.index');
    Route::get('/evidenca/pravilo/novo', [WorkController::class, 'createRule'])->name('work.rules.create');
    Route::post('/evidenca/pravilo', [WorkController::class, 'storeRule'])->name('work.rules.store');
    Route::get('/evidenca/pravilo/{rule}', [WorkController::class, 'editRule'])->name('work.rules.edit');
    Route::put('/evidenca/pravilo/{rule}', [WorkController::class, 'updateRule'])->name('work.rules.update');
    Route::get('/evidenca/{rule}/{period}', [WorkController::class, 'show'])->name('work.show');
    Route::put('/evidenca/{rule}/{period}', [WorkController::class, 'save'])->name('work.save');
    Route::post('/evidenca/{rule}/{period}/zakleni', [WorkController::class, 'lock'])->name('work.lock');
    Route::post('/evidenca/{rule}/{period}/odpri', [WorkController::class, 'reopen'])->name('work.reopen');
    Route::post('/evidenca/{rule}/{period}/racun', [WorkController::class, 'invoice'])->name('work.invoice');
    Route::get('/evidenca/{rule}/{period}/pdf', [WorkController::class, 'pdf'])->name('work.pdf');

    Route::get('/prihodki', RevenueController::class)->name('revenue');
    Route::get('/arhiv', [ArchiveController::class, 'index'])->name('archive.index');
    Route::get('/arhiv/uvoz', [ArchiveController::class, 'importForm'])->name('archive.import');
    Route::post('/arhiv/uvoz', [ArchiveController::class, 'importUpload'])->name('archive.import.upload');
    Route::post('/arhiv/uvoz/potrdi', [ArchiveController::class, 'importConfirm'])->name('archive.import.confirm');
    Route::get('/arhiv/{year}/knjiga', [ArchiveController::class, 'book'])->whereNumber('year')->name('archive.book');
    Route::get('/arhiv/{year}/zip', [ArchiveController::class, 'zip'])->whereNumber('year')->name('archive.zip');

    Route::get('/astera', [AsteraController::class, 'index'])->name('astera.index');
    Route::get('/astera/nov', [AsteraController::class, 'create'])->name('astera.create');
    Route::post('/astera', [AsteraController::class, 'store'])->name('astera.store');
    Route::get('/astera/pdf', [AsteraController::class, 'pdf'])->name('astera.pdf');
    Route::post('/astera/obracun', [AsteraController::class, 'settle'])->name('astera.settle');
    Route::get('/astera/obracun/{settlement}', [AsteraController::class, 'settlement'])->name('astera.settlements.show');
    Route::put('/astera/obracun/{settlement}', [AsteraController::class, 'updateSettlement'])->name('astera.settlements.update');
    Route::get('/astera/obracun/{settlement}/pdf', [AsteraController::class, 'settlementPdf'])->name('astera.settlements.pdf');
    Route::post('/astera/obracun/{settlement}/racun', [AsteraController::class, 'settlementInvoice'])->name('astera.settlements.invoice');
    Route::post('/astera/obracun/{settlement}/razveljavi', [AsteraController::class, 'undoSettlement'])->name('astera.settlements.undo');
    Route::get('/astera/uvoz', [AsteraController::class, 'importForm'])->name('astera.import');
    Route::post('/astera/uvoz', [AsteraController::class, 'importUpload'])->name('astera.import.upload');
    Route::post('/astera/uvoz/potrdi', [AsteraController::class, 'importConfirm'])->name('astera.import.confirm');
    Route::get('/astera/{event}/uredi', [AsteraController::class, 'edit'])->name('astera.edit');
    Route::put('/astera/{event}', [AsteraController::class, 'update'])->name('astera.update');
    Route::delete('/astera/{event}', [AsteraController::class, 'destroy'])->name('astera.destroy');

    Route::get('/ponudbe', [QuoteController::class, 'index'])->name('quotes.index');
    Route::get('/ponudbe/nova', [QuoteController::class, 'create'])->name('quotes.create');
    Route::post('/ponudbe', [QuoteController::class, 'store'])->name('quotes.store');
    Route::get('/ponudbe/{quote}', [QuoteController::class, 'show'])->name('quotes.show');
    Route::get('/ponudbe/{quote}/uredi', [QuoteController::class, 'edit'])->name('quotes.edit');
    Route::put('/ponudbe/{quote}', [QuoteController::class, 'update'])->name('quotes.update');
    Route::delete('/ponudbe/{quote}', [QuoteController::class, 'destroy'])->name('quotes.destroy');
    Route::post('/ponudbe/{quote}/stanje', [QuoteController::class, 'status'])->name('quotes.status');
    Route::post('/ponudbe/{quote}/racun', [QuoteController::class, 'convert'])->name('quotes.convert');
    Route::post('/ponudbe/{quote}/kopija', [QuoteController::class, 'duplicate'])->name('quotes.duplicate');
    Route::get('/ponudbe/{quote}/pdf', [QuoteController::class, 'pdf'])->name('quotes.pdf');
});
