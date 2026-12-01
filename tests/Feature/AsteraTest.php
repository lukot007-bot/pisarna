<?php

use App\Exceptions\InvoiceLockedException;
use App\Models\EventSettlement;
use App\Models\Invoice;
use App\Models\WorkEvent;
use App\Services\Events\EventImporter;
use App\Services\Events\EventLog;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Carbon::setTestNow('2026-11-05 10:00:00');
});

function asteraEvent(array $o = []): WorkEvent
{
    $date = Carbon::parse($o['date'] ?? '2026-10-19');

    return WorkEvent::create(array_merge([
        'code' => app(EventLog::class)->nextCode($date),
        'date' => $date->toDateString(),
        'type' => 'Tekma', 'sport' => 'Nogomet', 'name' => 'PLT NK Olimpija - NK Maribor', 'location' => 'Stadion Stožice',
        'starts_at' => '18:00', 'ends_at' => '20:00', 'transport' => 'lasten',
    ], $o));
}

it('izračuna ure (tudi čez polnoč), km in zaporedni ID po letu', function () {
    $a = asteraEvent(['starts_at' => '20:15', 'ends_at' => '22:00', 'km_start' => 0, 'km_end' => 161]);
    $b = asteraEvent(['starts_at' => '23:00', 'ends_at' => '01:30']);
    $c = asteraEvent(['date' => '2027-01-11']);

    expect($a->code)->toBe('26_LK_FE001')->and($b->code)->toBe('26_LK_FE002')->and($c->code)->toBe('27_LK_FE001')
        ->and($a->minutes)->toBe(105)->and(WorkEvent::hours($a->minutes))->toBe('1:45')
        ->and($a->km)->toBe(161)
        ->and($b->minutes)->toBe(150);
});

it('uvozi pravo datoteko: 57 dogodkov in 6 preteklih obračunov, idempotentno', function () {
    $importer = app(EventImporter::class);
    $parsed = $importer->parse(base_path('tests/fixtures/astera-evidenca.xlsx'));

    expect($parsed['events'])->toHaveCount(57)
        ->and($parsed['settlements'])->toHaveCount(6)
        ->and($parsed['problems'][0])->toContain('25_LK_FE002');

    expect($importer->apply($parsed))->toBe(['events' => 57, 'settlements' => 6]);
    expect($importer->apply($parsed))->toBe(['events' => 0, 'settlements' => 0]);

    $s = EventSettlement::where('invoice_number', '3/2026')->firstOrFail();
    expect($s->events_count)->toBe(19)->and($s->km)->toBe(322)
        ->and($s->period_from->toDateString())->toBe('2025-07-15')->and($s->period_to->toDateString())->toBe('2026-02-16');

    expect(WorkEvent::whereNull('settlement_id')->count())->toBe(14)
        ->and(WorkEvent::where('code', '26_LK_FE018')->first()->minutes)->toBe(105)
        ->and(app(EventLog::class)->nextCode(Carbon::parse('2026-11-10')))->toBe('26_LK_FE030');
});

it('obdobje: izvoz PDF, zabeleženje obračuna zaklene dogodke', function () {
    signIn();
    $e1 = asteraEvent(['date' => '2026-10-03']);
    $e2 = asteraEvent(['date' => '2026-10-19', 'note' => 'skonto poptv']);
    $e3 = asteraEvent(['date' => '2026-11-02']);

    $this->get(route('astera.index', ['od' => '2026-10-01', 'do' => '2026-10-31', 'neobracunani' => 1]))
        ->assertOk()->assertSee($e1->code)->assertSee($e2->code)->assertDontSee($e3->code);
    $this->get(route('astera.pdf', ['od' => '2026-10-01', 'do' => '2026-10-31']))->assertOk()->assertHeader('Content-Type', 'application/pdf');

    $this->post(route('astera.settle'), ['od' => '2026-10-01', 'do' => '2026-10-31'])->assertRedirect();
    $s = EventSettlement::firstOrFail();
    expect($s->events_count)->toBe(2)->and($s->minutes)->toBe(240)
        ->and(Storage::disk('local')->exists($s->pdf_path))->toBeTrue()
        ->and($e1->fresh()->settlement_id)->toBe($s->id)
        ->and($e3->fresh()->settlement_id)->toBeNull();

    // Zaklenjeno
    $this->get(route('astera.edit', $e1))->assertForbidden();
    expect(fn () => $e1->fresh()->update(['name' => 'X']))->toThrow(InvoiceLockedException::class);
    expect(fn () => DB::table('work_events')->where('id', $e1->id)->update(['name' => 'X']))->toThrow(QueryException::class);
    expect(fn () => DB::table('work_events')->where('id', $e1->id)->delete())->toThrow(QueryException::class);

    // Ponovni obračun istega obdobja nima česa zajeti
    $this->post(route('astera.settle'), ['od' => '2026-10-01', 'do' => '2026-10-31'])->assertSessionHasErrors('invoice');
});

it('znesek obračuna in osnutek računa; razveljavitev pred računom', function () {
    signIn();
    $astera = proPlus(['name' => 'Astera d.o.o', 'tax_number' => '56774630', 'is_vat_payer' => false]);
    asteraEvent(['date' => '2026-10-03']);
    asteraEvent(['date' => '2026-10-19']);
    $s = app(EventLog::class)->settle(Carbon::parse('2026-10-01'), Carbon::parse('2026-10-31'));

    $this->get(route('astera.settlements.show', $s))->assertOk()->assertSee('Znesek in račun');
    $this->post(route('astera.settlements.invoice', $s), ['customer_id' => $astera->id])->assertSessionHasErrors('invoice');

    $this->put(route('astera.settlements.update', $s), ['amount' => '350,00'])->assertRedirect();
    expect($s->fresh()->amount_cents)->toBe(35000);

    $this->post(route('astera.settlements.invoice', $s), ['customer_id' => $astera->id])->assertRedirect();
    $invoice = Invoice::firstOrFail();
    expect($invoice->total_cents)->toBe(35000)
        ->and($invoice->lines->first()->description)->toBe('Fotografiranje - Astera 1.10.2026 – 31.10.2026')
        ->and($invoice->service_from->toDateString())->toBe('2026-10-01')
        ->and($s->fresh()->invoice_id)->toBe($invoice->id);

    // Povezan z računom → razveljavitev ni mogoča
    $this->post(route('astera.settlements.undo', $s), ['reason' => 'Napaka v obdobju'])->assertSessionHasErrors('invoice');

    // Drug obračun brez računa se razveljavi in dogodki se odprejo
    $e = asteraEvent(['date' => '2026-11-02']);
    $s2 = app(EventLog::class)->settle(Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'));
    $this->post(route('astera.settlements.undo', $s2), ['reason' => 'Napaka v obdobju'])->assertRedirect();
    expect($e->fresh()->settlement_id)->toBeNull()->and(EventSettlement::count())->toBe(1);
});

it('obrazec za dogodek: ustvari, uredi, izbriše; strani se odprejo', function () {
    signIn();
    $this->get(route('astera.index'))->assertOk();
    $this->get(route('astera.create'))->assertOk()->assertSee('26_LK_FE001');
    $this->post(route('astera.store'), [
        'date' => '2026-11-04', 'type' => 'Tekma', 'sport' => 'Košarka', 'name' => 'KK Cedevita Olimpija - Partizan',
        'location' => 'Arena Stožice', 'starts_at' => '18:00', 'ends_at' => '20:30', 'transport' => 'lasten',
        'km_start' => '', 'km_end' => '', 'note' => '', 'naslednji' => 1,
    ])->assertRedirect(route('astera.create'));
    $e = WorkEvent::firstOrFail();
    expect($e->code)->toBe('26_LK_FE001')->and($e->minutes)->toBe(150);

    $this->put(route('astera.update', $e), ['date' => '2026-11-04', 'type' => 'Tekma', 'name' => 'Popravljeno', 'transport' => 'z Astero'])->assertRedirect();
    expect($e->fresh()->name)->toBe('Popravljeno')->and($e->fresh()->transport)->toBe('z Astero');
    $this->post(route('astera.store'), ['date' => '2026-11-04', 'type' => 'Tekma', 'name' => 'X', 'transport' => 'avion'])->assertSessionHasErrors('transport');
    // Samo končni km (brez začetnega) je dovoljen; končni manjši od začetnega ni.
    $this->post(route('astera.store'), ['date' => '2026-11-04', 'type' => 'Tekma', 'name' => 'Celje', 'transport' => 'lasten', 'km_start' => '', 'km_end' => '170'])->assertSessionHasNoErrors();
    expect(WorkEvent::where('name', 'Celje')->first()->km)->toBe(170);
    $this->post(route('astera.store'), ['date' => '2026-11-04', 'type' => 'Tekma', 'name' => 'Y', 'transport' => 'lasten', 'km_start' => '100', 'km_end' => '50'])
        ->assertSessionHasErrors(['km_end' => 'Končni km mora biti enak ali večji od 100.']);
    WorkEvent::where('name', 'Celje')->delete();

    $this->delete(route('astera.destroy', $e))->assertRedirect();
    expect(WorkEvent::count())->toBe(0);

    $this->get(route('astera.import'))->assertOk();
    $this->post(route('astera.import.upload'), ['file' => new UploadedFile(base_path('tests/fixtures/astera-evidenca.xlsx'), 'e.xlsx', null, null, true)])
        ->assertOk()->assertSee('57')->assertSee('3/2026');
    $this->post(route('astera.import.confirm'))->assertRedirect();
    expect(WorkEvent::count())->toBe(57);
    $this->get(route('dashboard'))->assertOk()->assertSee('Astera');
});

it('seznam razvrsti od najstarejšega ali najnovejšega in si izbiro zapomni', function () {
    signIn();
    asteraEvent(['date' => '2026-10-03', 'name' => 'Prvi dogodek']);
    asteraEvent(['date' => '2026-10-19', 'name' => 'Drugi dogodek']);
    asteraEvent(['date' => '2026-11-02', 'name' => 'Tretji dogodek']);
    $q = ['od' => '2026-10-01', 'do' => '2026-11-30', 'neobracunani' => 0];

    $this->get(route('astera.index', $q))->assertOk()->assertSeeInOrder(['Prvi dogodek', 'Drugi dogodek', 'Tretji dogodek']);
    $this->get(route('astera.index', $q + ['razvrsti' => 'najnovejsi']))->assertOk()->assertSeeInOrder(['Tretji dogodek', 'Drugi dogodek', 'Prvi dogodek']);
    // Izbira ostane tudi brez parametra
    $this->get(route('astera.index', $q))->assertSeeInOrder(['Tretji dogodek', 'Drugi dogodek', 'Prvi dogodek']);
    $this->get(route('astera.index', $q + ['razvrsti' => 'najstarejsi']))->assertSeeInOrder(['Prvi dogodek', 'Drugi dogodek', 'Tretji dogodek']);
});
