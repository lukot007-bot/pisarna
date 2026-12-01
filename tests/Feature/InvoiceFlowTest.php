<?php

use App\Enums\InvoiceStatus;
use App\Mail\InvoiceMail;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PriceItem;
use App\Settings\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Carbon::setTestNow('2026-12-02 10:00:00');
});

it('celoten tok: osnutek → izdaja → PDF → e-pošta → plačilo', function () {
    Mail::fake();
    signIn();
    $customer = proPlus(['email' => 'racuni@proplus.si']);
    $item = PriceItem::create(['name' => 'Fotografiranje - Pro Plus', 'unit' => 'termin', 'price_cents' => 13000]);

    $this->get(route('invoices.create'))->assertOk()->assertSee('Nov račun');

    $this->post(route('invoices.store'), [
        'customer_id' => $customer->id,
        'issue_date' => '2026-12-02',
        'service_from' => '2026-11-16',
        'service_to' => '2026-12-15',
        'subject' => 'December 2026',
        'lines' => [['price_item_id' => $item->id, 'description' => 'Fotografiranje - Pro Plus', 'unit' => 'termin', 'unit_price' => '130,00', 'quantity' => '18', 'discount' => '']],
    ])->assertRedirect();

    $invoice = Invoice::firstOrFail();
    expect($invoice->total_cents)->toBe(234000)->and($invoice->due_date->format('Y-m-d'))->toBe('2027-01-01');

    $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('Izdaj račun');
    $this->get(route('invoices.preview', $invoice))->assertOk()->assertHeader('Content-Type', 'application/pdf');

    $this->post(route('invoices.issue', $invoice))->assertRedirect(route('invoices.show', $invoice));
    $invoice->refresh();
    expect($invoice->number)->toBe('34/2026');

    $this->get(route('invoices.edit', $invoice))->assertForbidden();
    $this->put(route('invoices.update', $invoice), ['customer_id' => $customer->id, 'issue_date' => '2026-12-02'])
        ->assertSessionHasErrors('invoice');

    $pdf = $this->get(route('invoices.pdf', $invoice));
    $pdf->assertOk();
    expect(hash('sha256', $pdf->streamedContent()))->toBe($invoice->pdf_sha256);

    $this->get(route('invoices.email', $invoice))->assertOk()->assertSee('racuni@proplus.si')->assertSee('Račun št. 34/2026');
    $this->post(route('invoices.send', $invoice), [
        'kind' => 'invoice', 'to' => 'racuni@proplus.si', 'bcc' => 'info@lukakotnik.com',
        'subject' => 'Račun št. 34/2026', 'body' => 'Pozdravljeni',
    ])->assertRedirect();
    Mail::assertSent(InvoiceMail::class, fn ($m) => $m->hasTo('racuni@proplus.si') && $m->hasBcc('info@lukakotnik.com')
        && count($m->attachments()) === 1);
    expect($invoice->emails()->count())->toBe(1);

    $this->post(route('invoices.paid', $invoice), ['paid_at' => '2026-12-02'])->assertRedirect();
    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Paid);

    $this->post(route('invoices.unpaid', $invoice))->assertRedirect();
    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Issued);
});

it('PDF je dostopen samo prijavljenemu uporabniku', function () {
    $invoice = issuedInvoice();

    $this->get(route('invoices.pdf', $invoice))->assertRedirect('/login');
    expect(Storage::disk('local')->path($invoice->pdf_path))->not->toContain('/public/');
});

it('storno z razlogom ustvari obvestilo in nov osnutek', function () {
    signIn();
    $invoice = issuedInvoice();

    $this->post(route('invoices.cancel', $invoice), ['reason' => ''])->assertSessionHasErrors('reason');

    $this->post(route('invoices.cancel', $invoice), ['reason' => 'Napačna količina', 'with_notice' => 1, 'create_new' => 1])
        ->assertRedirect();

    $invoice->refresh();
    expect($invoice->status)->toBe(InvoiceStatus::Cancelled)
        ->and($invoice->number)->toBe('34/2026')
        ->and($invoice->cancel_reason)->toBe('Napačna količina')
        ->and(Storage::disk('local')->exists($invoice->cancel_notice_path))->toBeTrue();

    $draft = Invoice::where('replaces_invoice_id', $invoice->id)->firstOrFail();
    expect($draft->isDraft())->toBeTrue()->and($draft->lines)->toHaveCount(1)->and($draft->total_cents)->toBe(234000);

    // Storniran račun ostane nespremenljiv; ni ga mogoče plačati ali ponovno stornirati.
    $this->post(route('invoices.paid', $invoice), ['paid_at' => '2026-12-02'])->assertSessionHasErrors('invoice');
    $this->post(route('invoices.cancel', $invoice), ['reason' => 'Še enkrat'])->assertSessionHasErrors('invoice');

    // Storniranega računa ni mogoče poslati, obvestilo o stornu pa lahko.
    Mail::fake();
    $mail = ['to' => 'a@b.si', 'subject' => 'x', 'body' => 'y'];
    $this->post(route('invoices.send', $invoice), $mail + ['kind' => 'invoice'])->assertForbidden();
    $this->post(route('invoices.send', $invoice), $mail + ['kind' => 'storno'])->assertRedirect();
    Mail::assertSentCount(1);

    // Nov račun dobi naslednjo številko.
    $this->post(route('invoices.issue', $draft))->assertRedirect();
    expect($draft->fresh()->number)->toBe('35/2026');
});

it('seznam računov prikaže zapadle', function () {
    signIn();
    $old = issuedInvoice(['issue_date' => '2026-10-01', 'due_date' => '2026-10-31']);
    $fresh = issuedInvoice();

    expect($old->fresh()->isOverdue())->toBeTrue()->and($fresh->isOverdue())->toBeFalse();
    $this->get(route('invoices.index', ['stanje' => 'overdue']))->assertOk()->assertSee('34/2026')->assertDontSee('35/2026');
    $this->get(route('dashboard'))->assertOk()->assertSee('Zapadli računi');
});

it('osnutek lahko izbrišem, izdanega ne', function () {
    signIn();
    $draft = draftInvoice();
    $this->delete(route('invoices.destroy', $draft))->assertRedirect();
    expect(Invoice::count())->toBe(0);

    $issued = issuedInvoice();
    $this->delete(route('invoices.destroy', $issued))->assertForbidden();
});

it('vse strani se odprejo', function () {
    signIn();
    issuedInvoice();
    foreach (['dashboard', 'invoices.index', 'customers.index', 'customers.create', 'price-items.index', 'price-items.create',
        'import.create', 'settings.edit', 'audit.index', 'backups.index', 'qr-test.index', 'help', 'account.edit'] as $route) {
        $this->get(route($route))->assertOk();
    }
    $this->get(route('qr-test.image'))->assertOk()->assertHeader('Content-Type', 'image/png');
});

it('naročnik: preveri davčno številko in odstrani predpono SI', function () {
    signIn();
    $this->post(route('customers.store'), ['name' => 'Test', 'country' => 'SI', 'tax_number' => 'SI48003068'])
        ->assertSessionHasErrors('tax_number');
    $this->post(route('customers.store'), ['name' => 'Test', 'country' => 'SI', 'tax_number' => 'SI 48003069', 'is_vat_payer' => 1])
        ->assertRedirect();
    expect(Customer::first()->tax_number)->toBe('48003069');
});

it('cenik: ime + enota sta enolična', function () {
    signIn();
    PriceItem::create(['name' => 'Montaža', 'unit' => 'video', 'price_cents' => 12500]);
    $this->post(route('price-items.store'), ['name' => 'Montaža', 'unit' => 'video', 'price' => '100'])->assertSessionHasErrors('name');
    $this->post(route('price-items.store'), ['name' => 'Montaža', 'unit' => 'ura', 'price' => '40', 'active' => 1])->assertRedirect();
    $this->post(route('price-items.store'), ['name' => 'Najem opreme', 'unit' => 'kos', 'price' => '', 'active' => 1])->assertRedirect();
    expect(PriceItem::where('name', 'Najem opreme')->first()->hasFreePrice())->toBeTrue();
});

it('nastavitve: shrani in zapiše v dnevnik, zavrne neveljaven IBAN', function () {
    signIn();
    $values = app(Settings::class)->all();

    $this->put(route('settings.update'), array_merge($values, ['iban' => 'DE13 1001 1001 2627 3932 82']))->assertSessionHasErrors('iban');
    $this->put(route('settings.update'), array_merge($values, ['company_phone' => '031 000 000']))->assertRedirect();

    expect(AuditLog::where('action', 'settings.updated')->first()->data)
        ->toHaveKey('company_phone');
});
