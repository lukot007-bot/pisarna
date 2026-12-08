<?php

use App\Models\Customer;
use App\Services\Invoicing\TotalsCalculator;
use App\Support\Money;
use App\Support\Quantity;
use App\Support\RfReference;

it('izračuna RF referenco po ISO 11649', function () {
    expect(RfReference::make('539007547034'))->toBe('RF18539007547034'); // primer iz standarda
    expect(RfReference::forInvoice(2026, 34))->toBe('RF1320260034');
    expect(RfReference::isValid('RF18 5390 0754 7034'))->toBeTrue();
    expect(RfReference::isValid('RF19539007547034'))->toBeFalse();
});

it('oblikuje in razčleni zneske v centih', function () {
    expect(Money::format(234000))->toBe('2.340,00 €')
        ->and(Money::format(-1050, false))->toBe('-10,50')
        ->and(Money::parse('2.340,00'))->toBe(234000)
        ->and(Money::parse('33.11'))->toBe(3311)
        ->and(Money::parse('130'))->toBe(13000)
        ->and(Money::parse('1,5'))->toBe(150)
        ->and(Money::parse(10.52))->toBe(1052);
});

it('oblikuje in razčleni količine', function () {
    expect(Quantity::format(18000))->toBe('18')
        ->and(Quantity::format(1500))->toBe('1,5')
        ->and(Quantity::parse('1,25'))->toBe(1250)
        ->and(Quantity::parse('18'))->toBe(18000);
});

it('računa zneske vrstic in popuste z zaokroževanjem', function () {
    expect(TotalsCalculator::lineAmount(13000, 18000))->toBe(234000)       // november 2026: 18 × 130 €
        ->and(TotalsCalculator::lineAmount(928, 1500))->toBe(1392)          // 9,28 × 1,5
        ->and(TotalsCalculator::lineAmount(3311, 3000, 1000))->toBe(8940)   // 99,33 − 10 % = 89,397
        ->and(TotalsCalculator::divRound(-5, 10))->toBe(-1)
        ->and(TotalsCalculator::totals([234000, 1000], 1000))->toBe(['subtotal' => 235000, 'discount' => 23500, 'total' => 211500])
        ->and(TotalsCalculator::parsePercent('12,5'))->toBe(1250);
});

it('preveri slovensko davčno številko', function () {
    foreach (['37296906', '48003069', '63471736', '91098769'] as $valid) {
        expect(Customer::isValidSlovenianTaxNumber($valid))->toBeTrue();
    }
    expect(Customer::isValidSlovenianTaxNumber('48003068'))->toBeFalse()
        ->and(Customer::isValidSlovenianTaxNumber('1234'))->toBeFalse();
});

it('izpiše ID za DDV samo za zavezance', function () {
    expect(Customer::taxLineFor('48003069', true))->toBe('ID za DDV: SI48003069')
        ->and(Customer::taxLineFor('91098769', false))->toBe('Davčna št.: 91098769')
        ->and(Customer::taxLineFor(null, false))->toBeNull();
});

it('sklanja števila po slovensko', function () {
    expect(plural(1, 'dogodek', 'dogodka', 'dogodki', 'dogodkov'))->toBe('1 dogodek')
        ->and(plural(2, 'dogodek', 'dogodka', 'dogodki', 'dogodkov'))->toBe('2 dogodka')
        ->and(plural(4, 'dogodek', 'dogodka', 'dogodki', 'dogodkov'))->toBe('4 dogodki')
        ->and(plural(5, 'dogodek', 'dogodka', 'dogodki', 'dogodkov'))->toBe('5 dogodkov')
        ->and(plural(11, 'dan', 'dneva', 'dnevi', 'dni'))->toBe('11 dni')
        ->and(plural(101, 'dan', 'dneva', 'dnevi', 'dni'))->toBe('101 dan')
        ->and(plural(0, 'dan', 'dneva', 'dnevi', 'dni'))->toBe('0 dni');
});
