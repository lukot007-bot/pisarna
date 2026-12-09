<?php

namespace App\Http\Controllers;

use App\Models\PriceItem;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PriceItemController extends Controller
{
    public function index(Request $request)
    {
        $inactive = $request->boolean('neaktivne');
        $q = trim((string) $request->input('q'));

        $items = PriceItem::query()
            ->where('active', ! $inactive)
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('category', 'like', "%{$q}%")))
            ->orderBy('category')->orderBy('name')->orderBy('unit')
            ->get();
        $locked = $this->lockedIds($items->pluck('id')->all());
        $counts = ['active' => PriceItem::where('active', true)->count(), 'inactive' => PriceItem::where('active', false)->count()];
        $categories = PriceItem::whereNotNull('category')->distinct()->orderBy('category')->pluck('category');

        return view('price-items.index', compact('items', 'inactive', 'q', 'locked', 'counts', 'categories'));
    }

    public function create()
    {
        return view('price-items.form', ['item' => new PriceItem(['active' => true, 'unit' => 'kos'])]);
    }

    public function store(Request $request)
    {
        $item = PriceItem::create($this->validated($request));

        return redirect($this->listUrl($request))->with('status', "Postavka {$item->name} je dodana.");
    }

    public function edit(PriceItem $priceItem)
    {
        return view('price-items.form', ['item' => $priceItem]);
    }

    public function update(Request $request, PriceItem $priceItem)
    {
        $priceItem->update($this->validated($request, $priceItem));

        return redirect($this->listUrl($request))->with('status', "Postavka {$priceItem->name} je shranjena. Cene na obstoječih računih se ne spremenijo.");
    }

    public function destroy(Request $request, PriceItem $priceItem)
    {
        // Vrstic izdanih računov ni mogoče spreminjati (tudi povezave s cenikom ne), zato take postavke samo deaktiviramo.
        if ($this->lockedIds([$priceItem->id])) {
            return redirect($this->listUrl($request))->withErrors(['price_item' => "Postavka {$priceItem->name} je na izdanih računih, zato je ni mogoče izbrisati. Deaktiviraj jo – ne bo se več ponujala, računi ostanejo nespremenjeni."]);
        }
        // Osnutki in ponudbe obdržijo opis in ceno, povezava s cenikom se izgubi.
        $priceItem->delete();

        return redirect($this->listUrl($request))->with('status', "Postavka {$priceItem->name} je izbrisana.");
    }

    public function toggle(Request $request, PriceItem $priceItem)
    {
        $priceItem->update(['active' => ! $priceItem->active]);

        return redirect($this->listUrl($request))->with('status', "Postavka {$priceItem->name} je ".($priceItem->active ? 'spet aktivna.' : 'deaktivirana (najdeš jo pod Neaktivne).'));
    }

    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', 'in:activate,deactivate,delete'],
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer', 'exists:price_items,id'],
        ], ['ids.required' => 'Najprej izberi postavke.']);
        $ids = array_map('intval', $data['ids']);

        if ($data['action'] !== 'delete') {
            $n = PriceItem::whereIn('id', $ids)->update(['active' => $data['action'] === 'activate']);

            return redirect($this->listUrl($request))->with('status', ($data['action'] === 'activate' ? 'Aktivirane' : 'Deaktivirane').' postavke: '.$n.'.');
        }

        $locked = $this->lockedIds($ids);
        $deletable = array_diff($ids, $locked);
        PriceItem::whereIn('id', $deletable)->get()->each->delete();
        PriceItem::whereIn('id', $locked)->update(['active' => false]);

        $msg = 'Izbrisane postavke: '.count($deletable).'.';
        if ($locked) {
            $msg .= ' Postavke na izdanih računih ('.count($locked).') ni mogoče izbrisati, zato so deaktivirane.';
        }

        return redirect($this->listUrl($request))->with('status', $msg);
    }

    /** ID-ji postavk, ki so na vsaj enem izdanem (ne osnutek) računu. */
    private function lockedIds(array $ids): array
    {
        if (! $ids) {
            return [];
        }

        return DB::table('invoice_lines')->join('invoices', 'invoices.id', '=', 'invoice_lines.invoice_id')
            ->whereIn('invoice_lines.price_item_id', $ids)->where('invoices.status', '<>', 'draft')
            ->distinct()->pluck('invoice_lines.price_item_id')->map(fn ($id) => (int) $id)->all();
    }

    /** Vrnitev na seznam z istim filtrom (neaktivne, iskanje). */
    private function listUrl(Request $request): string
    {
        return route('price-items.index', array_filter([
            'neaktivne' => $request->boolean('neaktivne') ? 1 : null,
            'q' => trim((string) $request->input('q')) ?: null,
        ]));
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
