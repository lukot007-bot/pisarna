<?php

use App\Enums\InvoiceSource;
use App\Enums\QuoteStatus;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PriceItem;
use App\Models\Quote;
use App\Settings\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Carbon::setTestNow('2026-12-03 10:00:00');
});

function quotePayload(array $o = []): array
{
    return array_merge([
        'customer_id' => proPlus()->id,
        'issue_date' => '2026-12-03',
        'subject' => 'Fotografiranje poroke',
        'discount' => '10',
        'note' => 'Najem opreme po dogovoru.',
        'terms' => "Ponudba velja 30 dni.\nAvtorske pravice ostanejo avtorju.",
        'lines' => [
            ['description' => 'Fotografiranje - Poročno', 'unit' => 'kos', 'unit_price' => '1.000,00', 'quantity' => '1', 'discount' => ''],
            ['description' => 'Obdelava fotografij - Osnovna korekcija', 'unit' => 'ura', 'unit_price' => '20', 'quantity' => '2,5', 'discount' => '20'],
            ['description' => 'Najem opreme', 'unit' => 'kos', 'unit_price' => '75', 'quantity' => '1', 'discount' => ''],
        ],
    ], $o);
}

it('ustvari ponudbo s številko P-LLLL-NNN, popusti in privzeto veljavnostjo', function () {
    signIn();
    $this->post(route('quotes.store'), quotePayload())->assertRedirect();
    $this->post(route('quotes.store'), quotePayload(['customer_id' => Customer::first()->id]))->assertRedirect();

    [$q1, $q2] = Quote::orderBy('seq')->get();
    expect($q1->number)->toBe('P-2026-001')->and($q2->number)->toBe('P-2026-002')
        ->and($q1->status)->toBe(QuoteStatus::Draft)
        ->and($q1->subtotal_cents)->toBe(100000 + 4000 + 7500)   // 2,5 × 20 € − 20 % = 40 €
        ->and($q1->discount_cents)->toBe(11150)
        ->and($q1->total_cents)->toBe(100350)
        ->and($q1->valid_until->toDateString())->toBe('2027-01-02');
});

it('PDF ponudbe ima pogoje, opombo, opombo o DDV in ime po vzorcu', function () {
    signIn();
    $this->post(route('quotes.store'), quotePayload());
    $quote = Quote::firstOrFail();

    $html = view('pdf.quote', [
        'quote' => $quote->load('lines', 'customer'), 'issuer' => app(Settings::class)->issuerSnapshot(),
        'customer' => $quote->customer->snapshot(), 'signature' => null,
    ])->render();
    expect($html)->toContain('Ponudba št.')->toContain('P-2026-001')->toContain('Velja do')
        ->toContain('Avtorske pravice ostanejo avtorju.')->toContain('Najem opreme po dogovoru.')
        ->toContain('94. člena ZDDV-1')->toContain('1.003,50 €');

    $this->get(route('quotes.pdf', [$quote, 'prenos' => 1]))->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', "attachment; filename=\"LKPhoto_2026_Ponudba_001-Fotografiranje_poroke.pdf\"; filename*=utf-8''LKPhoto_2026_Ponudba_001-Fotografiranje_poroke.pdf");
});

it('stanja: poslana → potekla po roku; sprejeta/zavrnjena se ne urejata', function () {
    signIn();
    $this->post(route('quotes.store'), quotePayload(['valid_until' => '2026-12-10']));
    $quote = Quote::firstOrFail();

    $this->post(route('quotes.status', $quote), ['status' => 'sent'])->assertRedirect();
    expect($quote->fresh()->status)->toBe(QuoteStatus::Sent)->and($quote->fresh()->sent_at)->not->toBeNull();

    Carbon::setTestNow('2026-12-11 10:00:00');
    expect($quote->fresh()->isExpired())->toBeTrue()->and($quote->fresh()->statusLabel())->toBe('Potekla');
    $this->get(route('quotes.index', ['stanje' => 'expired']))->assertSee('P-2026-001');

    $this->post(route('quotes.status', $quote), ['status' => 'rejected']);
    $this->get(route('quotes.edit', $quote))->assertForbidden();
    $this->post(route('quotes.convert', $quote))->assertSessionHasErrors('invoice');
    $this->delete(route('quotes.destroy', $quote))->assertSessionHasErrors('invoice');
});

it('pretvori ponudbo v osnutek računa z istimi vrsticami in popustom', function () {
    signIn();
    $this->post(route('quotes.store'), quotePayload());
    $quote = Quote::firstOrFail();

    $this->post(route('quotes.convert', $quote))->assertRedirect();
    $invoice = Invoice::firstOrFail();
    $quote->refresh();

    expect($invoice->isDraft())->toBeTrue()
        ->and($invoice->total_cents)->toBe(100350)
        ->and($invoice->discount_bp)->toBe(1000)
        ->and($invoice->lines)->toHaveCount(3)
        ->and($invoice->lines[1]->quantity_milli)->toBe(2500)
        ->and($invoice->lines[1]->discount_bp)->toBe(2000)
        ->and($invoice->subject)->toBe('Fotografiranje poroke')
        ->and($invoice->source)->toBe(InvoiceSource::Quote)
        ->and($quote->status)->toBe(QuoteStatus::Accepted)
        ->and($quote->invoice_id)->toBe($invoice->id);

    $this->post(route('quotes.convert', $quote))->assertSessionHasErrors('invoice');
    $this->get(route('quotes.edit', $quote))->assertForbidden();
});

it('kopija ponudbe dobi novo številko in je urejljiva', function () {
    signIn();
    $this->post(route('quotes.store'), quotePayload());
    $this->post(route('quotes.duplicate', Quote::first()))->assertRedirect();

    $copy = Quote::orderByDesc('id')->first();
    expect($copy->number)->toBe('P-2026-002')->and($copy->lines)->toHaveCount(3)->and($copy->total_cents)->toBe(100350);
    $this->get(route('quotes.edit', $copy))->assertOk();
});

it('strani ponudb se odprejo', function () {
    signIn();
    PriceItem::create(['name' => 'Najem opreme', 'unit' => 'kos', 'price_cents' => null]);
    $this->get(route('quotes.index'))->assertOk();
    $this->get(route('quotes.create'))->assertOk()->assertSee('Nova ponudba')->assertSee('Najem opreme');
    $this->post(route('quotes.store'), quotePayload());
    $quote = Quote::firstOrFail();
    $this->get(route('quotes.show', $quote))->assertOk()->assertSee('Pretvori v račun');
    $this->get(route('quotes.edit', $quote))->assertOk()->assertSee('Fotografiranje poroke');
    $this->put(route('quotes.update', $quote), quotePayload(['subject' => 'Poroka junij']))->assertRedirect();
    expect($quote->fresh()->subject)->toBe('Poroka junij');
});
