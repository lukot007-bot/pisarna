<?php

use App\Models\PriceItem;
use App\Models\Quote;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    signIn();
});

function lineFor(PriceItem $item, array $extra = []): array
{
    return array_merge(['price_item_id' => $item->id, 'description' => $item->name, 'unit' => $item->unit, 'unit_price' => '130', 'quantity' => '1'], $extra);
}

it('postavke z izdanega računa ne izbriše, ampak svetuje deaktivacijo', function () {
    $item = PriceItem::create(['name' => 'Fotografiranje - Pro Plus', 'unit' => 'termin', 'price_cents' => 13000]);
    issuedInvoice(['lines' => [lineFor($item)]]);

    $this->delete(route('price-items.destroy', $item))->assertRedirect()->assertSessionHasErrors('price_item');
    expect(PriceItem::find($item->id))->not->toBeNull();
});

it('izbriše postavko, ki je samo na osnutku – osnutek obdrži vrstico brez povezave', function () {
    $item = PriceItem::create(['name' => 'Montaža', 'unit' => 'ura', 'price_cents' => 4000]);
    $draft = draftInvoice(['lines' => [lineFor($item, ['unit_price' => '40'])]]);

    $this->delete(route('price-items.destroy', $item))->assertRedirect()->assertSessionHas('status');
    expect(PriceItem::find($item->id))->toBeNull()
        ->and($draft->lines()->first()->price_item_id)->toBeNull()
        ->and($draft->lines()->first()->description)->toBe('Montaža');
});

it('z enim klikom aktivira in deaktivira postavko', function () {
    $item = PriceItem::create(['name' => 'Najem opreme', 'unit' => 'kos', 'price_cents' => null]);

    $this->patch(route('price-items.toggle', $item))->assertRedirect();
    expect($item->fresh()->active)->toBeFalse();
    $this->patch(route('price-items.toggle', $item))->assertRedirect();
    expect($item->fresh()->active)->toBeTrue();
});

it('skupno deaktivira, aktivira in briše izbrane postavke', function () {
    $a = PriceItem::create(['name' => 'A', 'unit' => 'kos', 'price_cents' => 100]);
    $b = PriceItem::create(['name' => 'B', 'unit' => 'kos', 'price_cents' => 200]);
    $used = PriceItem::create(['name' => 'C', 'unit' => 'kos', 'price_cents' => 300]);
    issuedInvoice(['lines' => [lineFor($used, ['unit_price' => '3'])]]);

    $this->post(route('price-items.bulk'), ['action' => 'deactivate', 'ids' => [$a->id, $b->id]])->assertRedirect();
    expect($a->fresh()->active)->toBeFalse()->and($b->fresh()->active)->toBeFalse();

    $this->post(route('price-items.bulk'), ['action' => 'activate', 'ids' => [$a->id]])->assertRedirect();
    expect($a->fresh()->active)->toBeTrue();

    $this->post(route('price-items.bulk'), ['action' => 'delete', 'ids' => [$a->id, $used->id]])
        ->assertRedirect()->assertSessionHas('status', fn ($s) => str_contains($s, '1') && str_contains($s, 'deaktiviran'));
    expect(PriceItem::find($a->id))->toBeNull()
        ->and($used->fresh()->active)->toBeFalse();
});

it('uredi postavko v vrstici seznama in vrne na isti seznam', function () {
    $item = PriceItem::create(['name' => 'Portret', 'unit' => 'oseba', 'price_cents' => 3000, 'active' => false]);

    $this->put(route('price-items.update', $item), ['name' => 'Poslovni portret', 'unit' => 'oseba', 'price' => '35,50',
        'category' => 'Portreti', 'active' => '0', 'inline' => '1', 'neaktivne' => '1'])
        ->assertRedirect(route('price-items.index', ['neaktivne' => 1]));
    expect($item->fresh())->name->toBe('Poslovni portret')->price_cents->toBe(3550)->category->toBe('Portreti')->active->toBeFalse();
});

it('seznam pokaže števila in dejanja', function () {
    PriceItem::create(['name' => 'Aktivna', 'unit' => 'kos', 'price_cents' => 100]);
    PriceItem::create(['name' => 'Stara', 'unit' => 'kos', 'price_cents' => 100, 'active' => false]);

    $this->get(route('price-items.index'))->assertOk()->assertSee('Aktivne (1)')->assertSee('Neaktivne (1)')
        ->assertSee('Aktivna')->assertDontSee('Stara')->assertSee('Deaktiviraj');
});

it('vrstico z računa doda v cenik, ko je označeno »Dodaj v cenik«', function () {
    $draft = draftInvoice(['lines' => [
        ['description' => 'Snemanje dogodka', 'unit' => 'ura', 'unit_price' => '55,00', 'quantity' => '3', 'save_to_pricelist' => '1'],
        ['description' => 'Enkratna storitev', 'unit' => 'kos', 'unit_price' => '10', 'quantity' => '1'],
    ]]);

    $item = PriceItem::where('name', 'Snemanje dogodka')->first();
    expect($item)->not->toBeNull()->unit->toBe('ura')->price_cents->toBe(5500)->active->toBeTrue()
        ->and($draft->lines()->orderBy('position')->first()->price_item_id)->toBe($item->id)
        ->and(PriceItem::where('name', 'Enkratna storitev')->exists())->toBeFalse();
});

it('»Dodaj v cenik« ne podvoji obstoječe postavke in jo po potrebi spet aktivira', function () {
    $old = PriceItem::create(['name' => 'Snemanje dogodka', 'unit' => 'ura', 'price_cents' => 5000, 'active' => false]);
    $draft = draftInvoice(['lines' => [
        ['description' => 'Snemanje dogodka', 'unit' => 'ura', 'unit_price' => '55', 'quantity' => '1', 'save_to_pricelist' => '1'],
    ]]);

    expect(PriceItem::where('name', 'Snemanje dogodka')->count())->toBe(1)
        ->and($old->fresh()->active)->toBeTrue()
        ->and($old->fresh()->price_cents)->toBe(5000)
        ->and($draft->lines()->first()->price_item_id)->toBe($old->id);
});

it('»Dodaj v cenik« deluje tudi pri ponudbi', function () {
    $c = proPlus();
    $this->post(route('quotes.store'), [
        'customer_id' => $c->id, 'issue_date' => today()->format('Y-m-d'), 'valid_until' => today()->addDays(30)->format('Y-m-d'),
        'subject' => 'Ponudba', 'lines' => [['description' => 'Dron posnetki', 'unit' => 'projekt', 'unit_price' => '250', 'quantity' => '1', 'save_to_pricelist' => '1']],
    ])->assertRedirect();

    expect(Quote::count())->toBe(1)->and(PriceItem::where('name', 'Dron posnetki')->value('price_cents'))->toBe(25000);
});
