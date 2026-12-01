<?php

use App\Enums\InvoiceStatus;
use App\Exceptions\InvoiceLockedException;
use App\Exceptions\InvoiceRuleException;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Services\Invoicing\InvoiceIssuer;
use App\Settings\Settings;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Carbon::setTestNow('2026-12-02 10:00:00');
});

it('kontrola: november 2026 = 18 × 130 € = 2.340,00 €', function () {
    $invoice = draftInvoice();

    expect($invoice->total_cents)->toBe(234000)
        ->and(money($invoice->total_cents))->toBe('2.340,00 €');
});

it('osnutek nima številke; ob izdaji dobi začetno številko 34/2026', function () {
    $draft = draftInvoice();
    expect($draft->number)->toBeNull();

    $invoice = app(InvoiceIssuer::class)->issue($draft);

    expect($invoice->number)->toBe('34/2026')
        ->and($invoice->status)->toBe(InvoiceStatus::Issued)
        ->and($invoice->rf_reference)->toBe('RF1320260034')
        ->and($invoice->due_date->format('Y-m-d'))->toBe('2027-01-01')
        ->and(Storage::disk('local')->exists('invoices/2026/Racun_34-2026.pdf'))->toBeTrue()
        ->and($invoice->pdf_sha256)->toBe(hash('sha256', Storage::disk('local')->get($invoice->pdf_path)))
        ->and(AuditLog::where('action', 'invoice.issued')->count())->toBe(1);
});

it('številči zaporedno brez lukenj in vsako leto od 1', function () {
    $numbers = collect(range(1, 3))->map(fn () => issuedInvoice()->number);
    expect($numbers->all())->toBe(['34/2026', '35/2026', '36/2026']);

    // Brisan osnutek ne porabi številke.
    draftInvoice()->delete();
    expect(issuedInvoice()->number)->toBe('37/2026');

    Carbon::setTestNow('2027-01-03 09:00:00');
    expect(issuedInvoice(['issue_date' => '2027-01-03'])->number)->toBe('1/2027');
});

it('ne dovoli datuma izdaje pred zadnjim izdanim računom ali v prihodnosti', function () {
    issuedInvoice(['issue_date' => '2026-12-01']);

    expect(fn () => issuedInvoice(['issue_date' => '2026-11-30']))->toThrow(InvoiceRuleException::class);
    expect(fn () => issuedInvoice(['issue_date' => '2026-12-05']))->toThrow(InvoiceRuleException::class);
    expect(Invoice::whereNotNull('number')->count())->toBe(1);
});

it('zamrzne naročnika: kasnejša sprememba naslova ne spremeni računa', function () {
    $customer = proPlus();
    $invoice = issuedInvoice([], $customer);

    $customer->update(['address' => 'Nova ulica 1']);

    expect($invoice->fresh()->customerData()['address'])->toBe('Kranjčeva ulica 26');
});

it('izdanega računa ni mogoče urejati ali izbrisati (model)', function () {
    $invoice = issuedInvoice();

    expect(fn () => $invoice->update(['subject' => 'Drugo']))->toThrow(InvoiceLockedException::class);
    expect(fn () => $invoice->delete())->toThrow(InvoiceLockedException::class);
    expect(fn () => $invoice->lines->first()->update(['amount_cents' => 1]))->toThrow(InvoiceLockedException::class);
    expect(fn () => $invoice->lines()->create(['description' => 'x', 'unit' => 'kos', 'unit_price_cents' => 1, 'quantity_milli' => 1000, 'amount_cents' => 1]))
        ->toThrow(InvoiceLockedException::class);
});

it('izdanega računa ni mogoče spremeniti niti neposredno v bazi (sprožilci)', function () {
    $invoice = issuedInvoice();

    expect(fn () => DB::table('invoices')->where('id', $invoice->id)->update(['total_cents' => 1]))->toThrow(QueryException::class);
    expect(fn () => DB::table('invoices')->where('id', $invoice->id)->delete())->toThrow(QueryException::class);
    expect(fn () => DB::table('invoice_lines')->where('invoice_id', $invoice->id)->delete())->toThrow(QueryException::class);
    expect(fn () => DB::table('invoices')->where('id', $invoice->id)->update(['status' => 'draft']))->toThrow(QueryException::class);

    // Dovoljen prehod stanja.
    DB::table('invoices')->where('id', $invoice->id)->update(['status' => 'paid', 'paid_at' => '2026-12-02']);
    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Paid);
});

it('dnevnika ni mogoče spreminjati ali brisati', function () {
    $log = AuditLog::record('test', null, 'x');
    expect(fn () => DB::table('audit_logs')->where('id', $log->id)->update(['summary' => 'y']))->toThrow(QueryException::class);
    expect(fn () => DB::table('audit_logs')->delete())->toThrow(QueryException::class);
});

it('po prvi izdaji zaklene začetno številko', function () {
    signIn();
    issuedInvoice();

    $settings = app(Settings::class)->all();
    $this->put(route('settings.update'), array_merge($settings, ['invoice_start_seq' => 1]))->assertRedirect();

    app(Settings::class)->flush();
    expect(app(Settings::class)->int('invoice_start_seq'))->toBe(34);
});

it('izda samo osnutek z vrsticami in zneskom', function () {
    $draft = draftInvoice(['lines' => []]);
    expect(app(InvoiceIssuer::class)->problems($draft))->toContain('Račun nima vrstic.');
    expect(fn () => app(InvoiceIssuer::class)->issue($draft))->toThrow(InvoiceRuleException::class);
});

it('na PDF izpiše ID za DDV samo za zavezance', function () {
    $html = view('pdf.invoice', [
        'invoice' => draftInvoice([], proPlus(['name' => 'GZL', 'tax_number' => '91098769', 'is_vat_payer' => false])),
        'issuer' => app(Settings::class)->issuerSnapshot(), 'customer' => Invoice::first()->customerData(),
        'qr' => null, 'preview' => false, 'signature' => null,
    ])->render();

    expect($html)->toContain('Davčna št.: 91098769')->not->toContain('ID za DDV')
        ->toContain('pridržujem')->not->toContain('pridružujem');
});
