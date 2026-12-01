<?php

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use App\Services\Invoicing\DraftWriter;
use App\Services\Invoicing\InvoiceIssuer;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

// VACUUM INTO ne deluje znotraj transakcije, zato kopije testiramo z DatabaseMigrations.
pest()->extend(TestCase::class)
    ->use(DatabaseMigrations::class)
    ->in('Backup');

/** Prijavljen uporabnik z vklopljeno in opravljeno 2FA. */
function signIn(): User
{
    $user = User::factory()->create([
        'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
        'two_factor_recovery_codes' => ['aaaaa-bbbbb'],
        'two_factor_confirmed_at' => now(),
    ]);
    test()->actingAs($user)->withSession(['two_factor_passed' => true]);

    return $user;
}

function proPlus(array $attrs = []): Customer
{
    return Customer::create(array_merge([
        'name' => 'PRO PLUS d.o.o.', 'address' => 'Kranjčeva ulica 26', 'postal_code' => '1000',
        'city' => 'Ljubljana', 'tax_number' => '48003069', 'is_vat_payer' => true,
    ], $attrs));
}

function draftInvoice(array $overrides = [], ?Customer $customer = null): Invoice
{
    $customer ??= proPlus();

    return app(DraftWriter::class)->save(null, array_merge([
        'customer_id' => $customer->id,
        'issue_date' => today()->format('Y-m-d'),
        'service_from' => today()->format('Y-m-d'),
        'subject' => 'Test',
        'lines' => [['description' => 'Fotografiranje - Pro Plus', 'unit' => 'termin', 'unit_price' => '130', 'quantity' => '18']],
    ], $overrides));
}

function issuedInvoice(array $overrides = [], ?Customer $customer = null): Invoice
{
    return app(InvoiceIssuer::class)->issue(draftInvoice($overrides, $customer));
}
