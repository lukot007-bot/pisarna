<?php

use App\Enums\InvoiceSource;
use App\Exceptions\InvoiceLockedException;
use App\Exceptions\InvoiceRuleException;
use App\Models\BillingRule;
use App\Models\Invoice;
use App\Models\WorkEntry;
use App\Services\Invoicing\InvoiceCanceller;
use App\Services\Invoicing\InvoiceIssuer;
use App\Services\Work\StatementService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Carbon::setTestNow('2026-11-16 09:00:00');
});

function proPlusRule(): BillingRule
{
    return BillingRule::create(BillingRule::proPlusDefaults() + ['customer_id' => proPlus()->id]);
}

/** Dnevi z delom iz vzorca T112026-PROPLUS (16. 10.–15. 11. 2026). */
function november2026(): array
{
    return [
        '2026-10-18' => 'maraton', '2026-10-19' => 'Popkast, intervju', '2026-10-21' => 'košarka',
        '2026-10-23' => 'Popkast', '2026-10-26' => 'popkast, svet', '2026-10-27' => 'olimpija direktor, svet',
        '2026-10-28' => 'popkast, rokomet', '2026-10-29' => 'ach portreti, odbojka maribor', '2026-10-30' => 'svet',
        '2026-10-31' => 'nogomet plt derbi', '2026-11-01' => 'žale', '2026-11-03' => 'most fužine',
        '2026-11-04' => 'soočenje koper', '2026-11-05' => 'soočenje koper', '2026-11-09' => 'popkast',
        '2026-11-12' => 'odbojka, soočenje', '2026-11-13' => 'nogomet', '2026-11-15' => 'volitve lokalne',
    ];
}

it('izračuna obdobje 16.–15. in številko obračuna', function () {
    $rule = proPlusRule();
    [$from, $to] = $rule->periodEndingIn(2026, 11);

    expect($from->toDateString())->toBe('2026-10-16')
        ->and($to->toDateString())->toBe('2026-11-15')
        ->and($rule->statementNumber($to))->toBe('T112026-PROPLUS')
        ->and($rule->periodKeyFor(Carbon::parse('2026-11-15')))->toBe([2026, 11])
        ->and($rule->periodKeyFor(Carbon::parse('2026-11-16')))->toBe([2026, 12])
        ->and($rule->periodKeyFor(Carbon::parse('2026-12-31')))->toBe([2027, 1]);

    [$from, $to] = $rule->periodEndingIn(2027, 1);
    expect($from->toDateString())->toBe('2026-12-16')->and($to->toDateString())->toBe('2027-01-15');
});

it('mesto v dežurstvu se menja vsak ponedeljek 3 → 2 → 1 → 3', function () {
    $rule = proPlusRule();
    $pos = fn ($d) => $rule->rotaPositionFor(Carbon::parse($d));

    expect($pos('2026-10-16'))->toBe(3)   // teden od 12. 10.
        ->and($pos('2026-10-18'))->toBe(3)
        ->and($pos('2026-10-19'))->toBe(2)  // sidro
        ->and($pos('2026-10-25'))->toBe(2)
        ->and($pos('2026-10-26'))->toBe(1)
        ->and($pos('2026-11-01'))->toBe(1)
        ->and($pos('2026-11-02'))->toBe(3)
        ->and($pos('2026-11-09'))->toBe(2)
        ->and($pos('2026-11-15'))->toBe(2)
        ->and($pos('2026-11-16'))->toBe(1)
        ->and($pos('2026-01-05'))->toBeIn([1, 2, 3]);
});

it('kontrola: november 2026 = 18 dni × 130 € = 2.340,00 €, vrstice kot v vzorcu', function () {
    $rule = proPlusRule();
    $service = app(StatementService::class);
    $statement = $service->forPeriod($rule, 2026, 11);

    $days = collect(november2026())->map(fn ($d) => ['worked' => 1, 'description' => $d])->all();
    $service->saveDays($statement, $days);

    $rows = $service->rows($statement);
    expect($rows)->toHaveCount(31)
        ->and($rows->firstWhere(fn ($r) => $r['date']->toDateString() === '2026-10-16')['task'])->toBe('3.')
        ->and($rows->firstWhere(fn ($r) => $r['date']->toDateString() === '2026-10-26')['task'])->toBe('1., popkast, svet')
        ->and($rows->firstWhere(fn ($r) => $r['date']->toDateString() === '2026-11-15')['task'])->toBe('2., volitve lokalne');

    $statement = $service->lock($statement->fresh());
    expect($statement->days_worked)->toBe(18)
        ->and($statement->total_cents)->toBe(234000)
        ->and($statement->number)->toBe('T112026-PROPLUS')
        ->and(Storage::disk('local')->exists($statement->pdf_path))->toBeTrue();
});

it('zaklep zamrzne ceno; zaklenjenih dni ni mogoče spreminjati', function () {
    $rule = proPlusRule();
    $service = app(StatementService::class);
    $statement = $service->forPeriod($rule, 2026, 11);
    $service->saveDays($statement, ['2026-11-03' => ['worked' => 1]]);
    $service->lock($statement);

    $rule->update(['price_cents' => 15000]);
    expect($statement->fresh()->total_cents)->toBe(13000);

    expect(fn () => $service->saveDays($statement->fresh(), ['2026-11-04' => ['worked' => 1]]))->toThrow(InvoiceRuleException::class);
    expect(fn () => WorkEntry::first()->update(['worked' => false]))->toThrow(InvoiceLockedException::class);
    expect(fn () => DB::table('work_entries')->update(['worked' => 0]))->toThrow(QueryException::class);
    expect(fn () => DB::table('statements')->update(['total_cents' => 1]))->toThrow(QueryException::class);

    // Naslednje obdobje ni zaklenjeno.
    $service->saveDays($service->forPeriod($rule, 2026, 12), ['2026-11-20' => ['worked' => 1]]);
    expect(WorkEntry::count())->toBe(2);
});

it('ustvari osnutek računa iz obračuna in prepreči odprtje po izdaji', function () {
    signIn();
    $rule = proPlusRule();
    $service = app(StatementService::class);
    $statement = $service->forPeriod($rule, 2026, 11);
    $service->saveDays($statement, collect(november2026())->map(fn () => ['worked' => 1])->all());
    $service->lock($statement);

    $this->post(route('work.invoice', [$rule, '2026-11']))->assertRedirect();
    $invoice = Invoice::firstOrFail();
    expect($invoice->isDraft())->toBeTrue()
        ->and($invoice->subject)->toBe('November 2026')
        ->and($invoice->total_cents)->toBe(234000)
        ->and($invoice->lines->first()->description)->toBe('Fotografiranje - Pro Plus')
        ->and($invoice->lines->first()->unit)->toBe('termin')
        ->and($invoice->lines->first()->quantity_milli)->toBe(18000)
        ->and($invoice->service_from->toDateString())->toBe('2026-10-16')
        ->and($invoice->service_to->toDateString())->toBe('2026-11-15')
        ->and($invoice->source)->toBe(InvoiceSource::Statement)
        ->and($statement->fresh()->invoice_id)->toBe($invoice->id);

    // Drugega računa ni mogoče ustvariti.
    $this->post(route('work.invoice', [$rule, '2026-11']))->assertSessionHasErrors('invoice');

    // Odprtje z osnutkom: osnutek se izbriše.
    $this->post(route('work.reopen', [$rule, '2026-11']), ['reason' => ''])->assertSessionHasErrors('reason');
    $this->post(route('work.reopen', [$rule, '2026-11']), ['reason' => 'Manjka en dan'])->assertRedirect();
    expect(Invoice::count())->toBe(0)->and($statement->fresh()->status)->toBe('draft');

    // Ponovno zakleni, ustvari in izdaj – potem odprtje ni več mogoče.
    $this->post(route('work.lock', [$rule, '2026-11']))->assertRedirect();
    $this->post(route('work.invoice', [$rule, '2026-11']));
    $invoice = app(InvoiceIssuer::class)->issue(Invoice::firstOrFail());
    expect($invoice->number)->toBe('34/2026');

    $this->post(route('work.reopen', [$rule, '2026-11']), ['reason' => 'Še ena sprememba'])->assertSessionHasErrors('invoice');
    expect($statement->fresh()->isLocked())->toBeTrue();
});

it('strani evidence in prihodkov se odprejo', function () {
    signIn();
    $this->get(route('work.index'))->assertRedirect(route('work.rules.create'));
    $this->get(route('work.rules.create'))->assertOk()->assertSee('Pro Plus d.o.o.');

    $customer = proPlus();
    $this->post(route('work.rules.store'), [
        'customer_id' => $customer->id, 'name' => 'PRO PLUS – dežurstvo', 'statement_label' => 'Pro Plus d.o.o.',
        'period_start_day' => 16, 'price' => '130', 'unit' => 'termin', 'line_description' => 'Fotografiranje - Pro Plus',
        'number_pattern' => 'T{MM}{YYYY}-PROPLUS', 'rota_enabled' => 1, 'rota_sequence' => '3,2,1',
        'rota_anchor_date' => '2026-10-19', 'rota_anchor_position' => 2, 'show_zero_days' => 1, 'active' => 1,
    ])->assertRedirect(route('work.index'));
    $rule = BillingRule::firstOrFail();

    $this->get(route('work.index'))->assertRedirect(route('work.show', [$rule, '2026-12']));
    $this->get(route('work.show', [$rule, '2026-12']))->assertOk()->assertSee('December 2026')->assertSee('T122026-PROPLUS');
    $this->put(route('work.save', [$rule, '2026-12']), ['days' => ['2026-11-20' => ['worked' => 1, 'rota_position' => 1, 'description' => 'svet']]])
        ->assertRedirect();
    $this->get(route('work.pdf', [$rule, '2026-12']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get(route('work.show', [$rule, '2026-13']))->assertNotFound();
    $this->get(route('revenue'))->assertOk()->assertSee('Prihodki');
});

it('pregled prihodkov sešteje izdane račune po naročnikih brez storniranih', function () {
    signIn();
    Carbon::setTestNow('2026-12-02 10:00:00');
    issuedInvoice();
    $cancelled = issuedInvoice();
    app(InvoiceCanceller::class)->cancel($cancelled, 'Napaka v znesku', false);
    draftInvoice();

    $this->get(route('revenue', ['leto' => 2026]))->assertOk()->assertSee('PRO PLUS d.o.o.')->assertSee('2.340,00 €')
        ->assertDontSee('4.680,00 €');
});

it('evidenco lahko shranim večkrat (popravek: ponovno shranjevanje istega dne)', function () {
    signIn();
    $rule = proPlusRule();

    $this->put(route('work.save', [$rule, '2026-12']), ['days' => ['2026-11-17' => ['worked' => 1, 'rota_position' => 1, 'description' => 'popkast']]])
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->put(route('work.save', [$rule, '2026-12']), ['days' => [
        '2026-11-17' => ['worked' => 1, 'rota_position' => 1, 'description' => 'popkast, svet'],
        '2026-11-18' => ['worked' => 0, 'rota_position' => 1, 'description' => ''],
    ]])->assertRedirect()->assertSessionHasNoErrors();
    $this->put(route('work.save', [$rule, '2026-12']), ['days' => ['2026-11-17' => ['worked' => 0, 'rota_position' => 1, 'description' => '']]])
        ->assertRedirect();

    expect(WorkEntry::count())->toBe(2)
        ->and(WorkEntry::whereDate('date', '2026-11-17')->first()->worked)->toBeFalse();
});

it('PDF obračuna z 31 dnevi je na eni strani', function () {
    $rule = proPlusRule();
    $service = app(StatementService::class);
    $statement = $service->forPeriod($rule, 2026, 11);
    $service->saveDays($statement, collect(november2026())->map(fn ($d) => ['worked' => 1, 'description' => $d])->all());
    $statement = $service->lock($statement->fresh());

    $pdf = Storage::disk('local')->get($statement->pdf_path);
    expect(preg_match_all('#/Type\s*/Page[^s]#', $pdf))->toBe(1);
});

it('na pregledu opomni na zaklep prejšnjega obdobja samo, če je bilo v njem delo', function () {
    Carbon::setTestNow('2026-12-20 10:00');
    $rule = proPlusRule();
    signIn();

    $this->get('/')->assertOk()->assertDontSee('Zakleni obračun za prejšnje obdobje');

    WorkEntry::create(['billing_rule_id' => $rule->id, 'date' => '2026-12-03', 'worked' => true]);
    $this->get('/')->assertOk()->assertSee('Zakleni obračun za prejšnje obdobje');

    Carbon::setTestNow();
});
