<?php

namespace App\Http\Controllers;

use App\Models\PriceItem;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PriceItemController extends Controller
{
    public function index(Request $request)
    {
        $inactive = $request->boolean('neaktivne');
        $q = trim((string) $request->input('q'));

        $items = PriceItem::query()
            ->where('active', ! $inactive)
            ->when($q !== '', fn ($query) => $query->where('name', 'like', "%{$q}%"))
            ->orderBy('category')->orderBy('name')->orderBy('unit')
            ->get();

        return view('price-items.index', compact('items', 'inactive', 'q'));
    }

    public function create()
    {
        return view('price-items.form', ['item' => new PriceItem(['active' => true, 'unit' => 'kos'])]);
    }

    public function store(Request $request)
    {
        $item = PriceItem::create($this->validated($request));

        return redirect()->route('price-items.index')->with('status', "Postavka {$item->name} je dodana.");
    }

    public function edit(PriceItem $priceItem)
    {
        return view('price-items.form', ['item' => $priceItem]);
    }

    public function update(Request $request, PriceItem $priceItem)
    {
        $priceItem->update($this->validated($request, $priceItem));

        return redirect()->route('price-items.index')->with('status', 'Postavka je shranjena. Cene na obstoječih računih se ne spremenijo.');
    }

    public function destroy(PriceItem $priceItem)
    {
        // Na računih je cena zamrznjena; vrstice obdržijo opis, povezava se izgubi.
        $priceItem->delete();

        return redirect()->route('price-items.index')->with('status', 'Postavka je izbrisana.');
    }

    private function validated(Request $request, ?PriceItem $item = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255',
                Rule::unique('price_items')->where('unit', $request->input('unit'))->ignore($item?->id)],
            'unit' => ['required', 'string', 'max:32'],
            'price' => ['nullable', 'regex:/^\d{1,3}(\.?\d{3})*(,\d{1,2})?$|^\d+([.,]\d{1,2})?$/'],
            'category' => ['nullable', 'string', 'max:64'],
        ], ['name.unique' => 'Postavka s tem imenom in enoto že obstaja.'], [
            'name' => 'ime', 'unit' => 'enota', 'price' => 'cena', 'category' => 'kategorija',
        ]);

        return [
            'name' => trim($data['name']),
            'unit' => mb_strtolower(trim($data['unit'])),
            'price_cents' => filled($data['price'] ?? null) ? Money::parse($data['price']) : null,
            'category' => $data['category'] ?? null,
            'active' => $request->boolean('active'),
        ];
    }
}
