<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $archived = $request->boolean('arhiv');
        $q = trim((string) $request->input('q'));

        $customers = Customer::query()
            ->when(! $archived, fn ($query) => $query->whereNull('archived_at'))
            ->when($archived, fn ($query) => $query->whereNotNull('archived_at'))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")
                ->orWhere('tax_number', 'like', "%{$q}%")->orWhere('city', 'like', "%{$q}%")))
            ->withCount('invoices')
            ->orderBy('name')
            ->get();

        return view('customers.index', compact('customers', 'archived', 'q'));
    }

    public function create()
    {
        return view('customers.form', ['customer' => new Customer(['country' => 'SI'])]);
    }

    public function store(Request $request)
    {
        $customer = Customer::create($this->validated($request));

        return redirect()->route('customers.index')->with('status', "Naročnik {$customer->name} je dodan.");
    }

    public function edit(Customer $customer)
    {
        return view('customers.form', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $customer->update($this->validated($request, $customer));

        return redirect()->route('customers.index')->with('status', "Naročnik {$customer->name} je shranjen. Že izdani računi ostanejo nespremenjeni.");
    }

    public function toggleArchive(Customer $customer)
    {
        $customer->update(['archived_at' => $customer->archived_at ? null : now()]);

        return back()->with('status', $customer->archived_at ? 'Naročnik je arhiviran.' : 'Naročnik je spet aktiven.');
    }

    private function validated(Request $request, ?Customer $customer = null): array
    {
        $request->merge([
            'tax_number' => preg_replace('/^SI|\s/i', '', (string) $request->input('tax_number')) ?: null,
            'country' => strtoupper((string) ($request->input('country') ?: 'SI')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:16'],
            'city' => ['nullable', 'string', 'max:255'],
            'country' => ['required', 'string', 'size:2'],
            'tax_number' => ['nullable', 'string', 'max:32',
                Rule::unique('customers', 'tax_number')->ignore($customer?->id),
                function ($attr, $value, $fail) use ($request) {
                    if ($value && $request->input('country') === 'SI' && ! Customer::isValidSlovenianTaxNumber($value)) {
                        $fail('Davčna številka ni veljavna (kontrolna števka se ne ujema).');
                    }
                }],
            'is_vat_payer' => ['boolean'],
            'is_natural_person' => ['boolean'],
            'email' => ['nullable', 'email', 'max:255'],
            'payment_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'name' => 'naziv', 'address' => 'naslov', 'postal_code' => 'poštna številka', 'city' => 'kraj',
            'country' => 'država', 'tax_number' => 'davčna številka', 'payment_days' => 'rok plačila',
        ]);

        $data['is_vat_payer'] = $request->boolean('is_vat_payer');
        $data['is_natural_person'] = $request->boolean('is_natural_person');

        return $data;
    }
}
