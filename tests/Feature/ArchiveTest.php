<?php

use App\Models\AuditLog;
use App\Models\PastInvoice;
use App\Services\Archive\InvoiceBook;
use App\Services\Import\PastInvoiceImporter;
use App\Services\Invoicing\InvoiceCanceller;
use App\Services\Revenue\RevenueStats;
use App\Settings\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Options as ReaderOptions;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

beforeEach(function () {
    Storage::fake('local');
    Carbon::setTestNow('2026-12-09 10:00:00');
});

/** Excel v obliki »Evidence prihodkov« (listi EIR25, EIR26). */
function evidencaXlsx(): string
{
    $path = tempnam(sys_get_temp_dir(), 'eir').'.xlsx';
    $writer = new Writer;
    $writer->openToFile($path);
    $sheets = [
        'EIR26' => [
            [null, 1, null, '1/2026', '15.1.2026', '16.12.2025 - 15.1.2026', 'Januar 2026', 'PROPLUS d.o.o.', 2300, null, null, null, 2300],
            [null, 2, null, '2/2026', '9.2.2026', new DateTimeImmutable('2026-01-23'), 'Gasilec', 'Gasilska zveza', 77.05, null, null, null, 77.05],
            [null, 3, null, '34/2026', '8.12.2026', '1.12.2026', 'Že v Pisarni', 'PRO PLUS d.o.o.', 300, null, null, null, 300],
            [null, 4, null, '37/2026', null, null, null, null, 2860, null, null, null, 2860],
            [null, 5, null, '38/2026', null, null, null, null, null, null, null, null, 0],
            ['', 'SKUPAJ', null, null, null, null, null, null, 5537.05, 0, 0, 0, 5537.05],
        ],
        'EIR25' => [
            [null, 1, null, '01/2025', new DateTimeImmutable('2025-01-17'), '10.1.2025', 'Futsal', 'Astera d.o.o', 150, null, null, null, 150],
            [null, 2, null, '2/2025', '20.9,2025', '21.12.2024 - 20.1.2025', 'Januar 2025', 'PROPLUS d,o.o.', 1980, null, null, null, 1980],
        ],
    ];
    $first = true;
    foreach ($sheets as $name => $rows) {
        if (! $first) {
            $writer->addNewSheetAndMakeItCurrent();
        }
        $first = false;
        $writer->getCurrentSheet()->setName($name);
        $writer->addRow(Row::fromValues([null, 'Podjetnik:', null, 'Foto in video storitve']));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues([null, 'Zap. št.', 'Datum knjižbe', 'Št.listine', 'Datum listine', 'Datum opravljene storitve', 'Opis dogodka', 'Naziv stranke',
            'Čisti prihodki od prodaje*', 'Drugi poslovni prihodki', 'Finančni prihodki', 'Drugi prihodki', "Skupni\nZnesek prihodkov"]));
        foreach ($rows as $r) {
            $writer->addRow(new Row(array_map(fn ($v) => $v instanceof DateTimeInterface
                ? Cell::fromValue($v, new Style(format: 'd.m.yyyy')) : Cell::fromValue($v), $r)));
        }
    }
    $writer->close();

    return $path;
}

it('prebere evidenco prihodkov iz vseh listov in javi težave', function () {
    $parsed = app(PastInvoiceImporter::class)->parse(evidencaXlsx());

    expect(array_column($parsed['rows'], 'number'))->toBe(['1/2025', '2/2025', '1/2026', '2/2026', '34/2026'])
        ->and($parsed['rows'][0]['issue_date'])->toBe('2025-01-17')
        ->and($parsed['rows'][1]['issue_date'])->toBe('2025-09-20')
        ->and($parsed['rows'][2]['service_period'])->toBe('16.12.2025 – 15.1.2026')
        ->and($parsed['rows'][3]['service_period'])->toBe('23.1.2026')
        ->and($parsed['rows'][3]['amount_cents'])->toBe(7705)
        ->and($parsed['problems'])->toHaveCount(1)
        ->and($parsed['problems'][0])->toContain('37/2026');
});

it('uvoz preskoči račune iz Pisarne, ponovni uvoz posodobi', function () {
    issuedInvoice(['issue_date' => '2026-12-08']); // 34/2026
    $importer = app(PastInvoiceImporter::class);
    $parsed = $importer->parse(evidencaXlsx());

    expect($importer->apply($parsed))->toBe(['created' => 4, 'updated' => 0, 'skipped' => 1])
        ->and($importer->apply($parsed))->toBe(['created' => 0, 'updated' => 4, 'skipped' => 1])
        ->and(PastInvoice::count())->toBe(4)
        ->and(AuditLog::where('action', 'import.past_invoices')->count())->toBe(2);
});

it('uvoz prek strani: predogled in potrditev', function () {
    signIn();
    $file = new UploadedFile(evidencaXlsx(), 'evidenca.xlsx', null, null, true);

    $this->post(route('archive.import.upload'), ['file' => $file])->assertOk()->assertSee('1/2025')->assertSee('37/2026');
    $this->post(route('archive.import.confirm'))->assertRedirect(route('archive.index'));

    expect(PastInvoice::count())->toBe(5);
    $this->get(route('archive.index'))->assertOk()->assertSee('2025');
});

it('pragovi štejejo račune iz Pisarne in pretekle, brez storniranih', function () {
    PastInvoice::create(['number' => '5/2025', 'year' => 2025, 'seq' => 5, 'issue_date' => '2025-06-01', 'customer_name' => 'X', 'amount_cents' => 4_000_000]);
    PastInvoice::create(['number' => '9/2025', 'year' => 2025, 'seq' => 9, 'issue_date' => '2025-12-20', 'customer_name' => 'X', 'amount_cents' => 1_000_000]);
    PastInvoice::create(['number' => '3/2024', 'year' => 2024, 'seq' => 3, 'issue_date' => '2024-03-01', 'customer_name' => 'X', 'amount_cents' => 2_000_000]);
    issuedInvoice(['issue_date' => '2026-12-01']); // 2.340 €
    $cancelled = issuedInvoice(['issue_date' => '2026-12-02']);
    app(InvoiceCanceller::class)->cancel($cancelled, 'Napaka');

    $stats = app(RevenueStats::class);
    $t = collect($stats->thresholds())->keyBy('label');

    expect($stats->year(2026))->toBe(234000)
        ->and($t['DDV – zadnjih 12 mesecev']['value'])->toBe(1_000_000 + 234000)
        ->and($t['DDV – letos']['value'])->toBe(234000)
        ->and($t['Normiranec – lani']['value'])->toBe(5_000_000)
        ->and($t['Normiranec – povprečje 2 let']['value'])->toBe(3_500_000)
        ->and($t['Normiranec – lani']['percent'])->toBe(41);

    app(Settings::class)->update(['vat_threshold' => 15000]);
    $vat = collect($stats->thresholds())->firstWhere('label', 'DDV – zadnjih 12 mesecev');
    expect($vat['percent'])->toBe(82)->and($vat['warn'])->toBeTrue();

    signIn();
    $this->get(route('dashboard'))->assertOk()->assertSee('Pragovi')->assertSee('82 % praga');
});

it('knjiga izdanih računov vsebuje storno in pretekle račune ter seštevek', function () {
    PastInvoice::create(['number' => '33/2026', 'year' => 2026, 'seq' => 33, 'issue_date' => '2026-11-17', 'customer_name' => 'Gasilska zveza', 'amount_cents' => 2898]);
    issuedInvoice(['issue_date' => '2026-12-01']);
    $cancelled = issuedInvoice(['issue_date' => '2026-12-02']);
    app(InvoiceCanceller::class)->cancel($cancelled, 'Napačen znesek');

    $path = tempnam(sys_get_temp_dir(), 'book').'.xlsx';
    expect(app(InvoiceBook::class)->write(2026, $path))->toBe(3);

    $reader = new Reader(new ReaderOptions(SHOULD_PRESERVE_EMPTY_ROWS: true));
    $reader->open($path);
    $rows = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
    }
    $reader->close();
    $numbers = array_column(array_slice($rows, 5, 3), 0);

    expect($numbers)->toBe(['33/2026', '34/2026', '35/2026'])
        ->and($rows[7][9])->toBe('Storniran')
        ->and($rows[7][10])->toBe('Napačen znesek')
        ->and($rows[5][11])->toBe('Excel')
        ->and(end($rows)[6])->toEqual(2368.98);
});

it('ZIP arhiv vsebuje knjigo in PDF-je ter odstrani opomnik na pregledu', function () {
    Carbon::setTestNow('2026-12-02 10:00:00');
    issuedInvoice();
    $cancelled = issuedInvoice();
    app(InvoiceCanceller::class)->cancel($cancelled, 'Napaka');

    Carbon::setTestNow('2027-01-05 10:00:00');
    signIn();
    $this->get(route('dashboard'))->assertSee('Izvozi arhiv za leto 2026');

    $response = $this->get(route('archive.zip', 2026))->assertOk()->assertDownload('Pisarna_arhiv_2026.zip');
    $zip = new ZipArchive;
    $zip->open($response->baseResponse->getFile()->getPathname());
    $names = collect(range(0, $zip->numFiles - 1))->map(fn ($i) => $zip->getNameIndex($i));
    $zip->close();

    expect($names)->toContain('Knjiga_izdanih_racunov_2026.xlsx', 'PREBERI.txt')
        ->and($names->filter(fn ($n) => str_starts_with($n, 'racuni/')))->toHaveCount(2)
        ->and($names->filter(fn ($n) => str_starts_with($n, 'storno/')))->toHaveCount(1)
        ->and(AuditLog::where('action', 'archive.exported')->where('data->year', 2026)->exists())->toBeTrue();

    $this->get(route('dashboard'))->assertDontSee('Izvozi arhiv za leto 2026');
    $this->get(route('archive.book', 2026))->assertOk()->assertDownload('Knjiga_izdanih_racunov_2026.xlsx');
});

it('prihodki vključujejo pretekle račune, istega naročnika združi kljub drugačnemu zapisu', function () {
    PastInvoice::create(['number' => '1/2025', 'year' => 2025, 'seq' => 1, 'issue_date' => '2025-01-20', 'customer_name' => 'PROPLUS d.o.o.', 'amount_cents' => 100000]);
    PastInvoice::create(['number' => '2/2025', 'year' => 2025, 'seq' => 2, 'issue_date' => '2025-02-20', 'customer_name' => 'PROPLUS d,o.o.', 'amount_cents' => 50000]);
    signIn();

    $this->get(route('revenue', ['leto' => 2025]))->assertOk()->assertSee('1.500,00 €')->assertSee('2 preteklih');
});
