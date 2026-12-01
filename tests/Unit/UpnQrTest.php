<?php

use App\Services\Payments\UpnQr;
use Carbon\Carbon;

function upn(array $o = []): UpnQr
{
    return new UpnQr(...array_merge([
        'recipientIban' => 'DE13 1001 1001 2627 3932 81',
        'recipientName' => 'Luka Kotnik',
        'recipientStreet' => 'Kantetova ulica 50',
        'recipientCity' => '1000 Ljubljana',
        'amountCents' => 234000,
        'reference' => 'RF1320260034',
        'purpose' => 'Račun 34/2026',
        'purposeCode' => 'SCVE',
        'dueDate' => Carbon::parse('2026-12-15'),
    ], $o));
}

it('sestavi vsebino UPN QR z nemškim IBAN-om', function () {
    $lines = explode("\n", upn()->payload());

    expect($lines)->toHaveCount(20)
        ->and($lines[0])->toBe('UPNQR')
        ->and($lines[8])->toBe('00000234000')
        ->and($lines[11])->toBe('SCVE')
        ->and($lines[12])->toBe('Račun 34/2026')
        ->and($lines[13])->toBe('15.12.2026')
        ->and($lines[14])->toBe('DE13100110012627393281')
        ->and($lines[15])->toBe('RF1320260034')
        ->and($lines[16])->toBe('Luka Kotnik')
        ->and($lines[19])->toBe(sprintf('%03d', mb_strlen(implode("\n", array_slice($lines, 0, 19))."\n")));
});

it('ustvari QR verzije 15 (77 × 77 modulov) in PNG', function () {
    expect(upn()->matrix())->toHaveCount(77)
        ->and(substr(upn()->png(2), 1, 3))->toBe('PNG');
});

it('zavrne neveljavne podatke', function (array $bad) {
    upn($bad);
})->throws(InvalidArgumentException::class)->with([
    'IBAN' => [['recipientIban' => 'XX12']],
    'znesek 0' => [['amountCents' => 0]],
    'referenca' => [['reference' => '12345']],
    'koda namena' => [['purposeCode' => 'abc']],
]);

it('skrajša predolg namen na 42 znakov', function () {
    $lines = explode("\n", upn(['purpose' => str_repeat('x', 60)])->payload());
    expect(mb_strlen($lines[12]))->toBe(42);
});
