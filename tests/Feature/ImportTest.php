<?php

use App\Models\Customer;
use App\Models\PriceItem;
use App\Services\Import\ExcelWorkbookParser;
use App\Services\Import\ImportApplier;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

function workbook(): string
{
    $path = tempnam(sys_get_temp_dir(), 'pis').'.xlsx';
    $writer = new Writer;
    $writer->openToFile($path);
    $writer->getCurrentSheet()->setName('Račun');
    $writer->addRow(Row::fromValues(['', 'Foto in video storitve']));

    $writer->addNewSheetAndMakeItCurrent()->setName('Seznam naročnikov');
    $writer->addRow(Row::fromValues(['', 'Naziv', 'Naslov', 'Pošta', 'ID za DDV']));
    $writer->addRow(Row::fromValues(['', 'PRO PLUS d.o.o.', 'Kranjčeva ulica 26', '1000 Ljubljana', 'SI48003069']));
    $writer->addRow(Row::fromValues(['', 'GASILSKA ZVEZA LJUBLJANA', 'Vojkova cesta 19', "1000\u{a0}Ljubljana", 91098769]));
    $writer->addRow(Row::fromValues(['']));
    $writer->addRow(Row::fromValues(['', 'ID za DDV: SI96828650'])); // ostanek predloge

    $writer->addNewSheetAndMakeItCurrent()->setName('Cenik storitev');
    $writer->addRow(Row::fromValues(['', 'Storitev', 'Enota', 'Cena na enoto v EUR']));
    foreach ([
        ['Fotografiranje - Pro Plus', 'termin', 130],
        ['Fotografiranje - Poročno', 'kos', 600],
        ['Fotografiranje - Poročno', 'kos', 800],
        ['Fotografiranje - Dogodek', 'dogodek', 190],
        ['Fotografiranje - Dogodek', 'dan', 750],
        ['Snemanje - Promocijski spot', 'projekt', null],
        ['Snemanje - Promocijski spot', 'projekt', null],
        ['Fotografiranje - Komercialno', 'fotografija', null],
        ['PRI ŽABARJU - ', null, null],
        ['Obračun honorarjev Gasilec - feb26', 'kos', 14.49],
        ['Obračun honorarjev Gasilec - marec', 'kos', 77.05],
        ['Obračun honorarjev Gasilec - 10-2026', 'Kos', 28.98],
    ] as [$n, $u, $p]) {
        $writer->addRow(Row::fromValues(['', $n, $u, $p]));
    }
    $writer->close();

    return $path;
}

it('prebere naročnike: nevidni presledki, SI → zavezanec, konec seznama', function () {
    $parsed = app(ExcelWorkbookParser::class)->parse(workbook());

    expect($parsed['customers'])->toHaveCount(2);
    [$pp, $gzl] = $parsed['customers'];
    expect($pp['tax_number'])->toBe('48003069')->and($pp['is_vat_payer'])->toBeTrue()
        ->and($gzl['tax_number'])->toBe('91098769')->and($gzl['is_vat_payer'])->toBeFalse()
        ->and($gzl['postal_code'])->toBe('1000')->and($gzl['city'])->toBe('Ljubljana');
});

it('prepozna konflikte v ceniku in predlaga rešitve', function () {
    $items = collect(app(ExcelWorkbookParser::class)->parse(workbook())['price_items'])->keyBy(fn ($i) => $i['row'].'|'.$i['name']);
    $by = fn ($name) => $items->first(fn ($i) => $i['name'] === $name);

    expect($by('Fotografiranje - Poročno (600,00 €)'))->not->toBeNull()
        ->and($by('Fotografiranje - Poročno (800,00 €)'))->not->toBeNull()
        ->and($by('Fotografiranje - Komercialno')['action'])->toBe('inactive')
        ->and($by('PRI ŽABARJU -')['action'])->toBe('skip')
        ->and($by('Obračun honorarjev Gasilec - feb26')['action'])->toBe('inactive')
        ->and($by('Obračun honorarjev Gasilec - 10-2026')['unit'])->toBe('kos')
        ->and($by('Obračun honorarjev Gasilec'))->not->toBeNull()          // predlog skupne postavke s prosto ceno
        ->and($by('Obračun honorarjev Gasilec')['price_cents'])->toBeNull();

    $spots = $items->filter(fn ($i) => $i['name'] === 'Snemanje - Promocijski spot')->pluck('action')->values()->all();
    expect($spots)->toBe(['inactive', 'skip']);
});

it('uvoz s predogledom prek vmesnika, idempotentno', function () {
    signIn();
    $file = new UploadedFile(workbook(), 'excel.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

    $this->post(route('import.upload'), ['file' => $file])->assertRedirect(route('import.preview'));
    $this->get(route('import.preview'))->assertOk()->assertSee('GASILSKA ZVEZA LJUBLJANA')->assertSee('Poročno (800,00 €)');
    $this->post(route('import.confirm'))->assertRedirect(route('price-items.index'));

    expect(Customer::count())->toBe(2)
        ->and(Customer::where('tax_number', '91098769')->first()->is_vat_payer)->toBeFalse()
        ->and(PriceItem::where('name', 'Fotografiranje - Pro Plus')->first()->price_cents)->toBe(13000)
        ->and(PriceItem::where('name', 'Fotografiranje - Komercialno')->first()->active)->toBeFalse()
        ->and(PriceItem::where('name', 'like', 'PRI%')->exists())->toBeFalse();

    // Ponovni uvoz ne podvoji.
    $count = PriceItem::count();
    $this->post(route('import.upload'), ['file' => new UploadedFile(workbook(), 'excel.xlsx', null, null, true)]);
    $this->post(route('import.confirm'))->assertRedirect();
    expect(Customer::count())->toBe(2)->and(PriceItem::count())->toBe($count);
});

it('zavrne uvoz, če ime + enota nista enolična', function () {
    $parsed = app(ExcelWorkbookParser::class)->parse(workbook());
    $i = collect($parsed['price_items'])->search(fn ($p) => $p['name'] === 'Fotografiranje - Poročno (800,00 €)');

    app(ImportApplier::class)->apply($parsed, ['price_items' => [$i => ['name' => 'Fotografiranje - Poročno (600,00 €)', 'unit' => 'kos', 'action' => 'active']]]);
})->throws(ValidationException::class);
