<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\PastInvoice;
use Illuminate\Http\Request;

/** Letni pregled prihodkov po naročnikih (za napoved dohodnine). */
class RevenueController extends Controller
{
    public function __invoke(Request $request)
    {
        $year = (int) $request->input('leto', now()->year);

        $app = Invoice::query()->where('year', $year)->whereIn('status', ['issued', 'paid'])->get()
            ->map(fn (Invoice $i) => [
                'name' => $i->customerName(),
                'total' => (int) $i->total_cents,
                'paid' => $i->status->value === 'paid' ? (int) $i->total_cents : 0,
                'month' => (int) $i->issue_date->format('n'),
            ]);
        // Pretekli računi iz Excela: plačilo ni znano, štejejo se kot plačani.
        $past = PastInvoice::query()->notInApp()->where('year', $year)->get()
            ->map(fn (PastInvoice $p) => [
                'name' => $p->customer_name,
                'total' => $p->amount_cents,
                'paid' => $p->amount_cents,
                'month' => (int) $p->issue_date->format('n'),
            ]);
        $rows = $app->concat($past);

        $byCustomer = $rows->groupBy(fn ($r) => mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', $r['name'])))
            ->map(fn ($group) => [
                'name' => $group->first()['name'],
                'count' => $group->count(),
                'total' => $group->sum('total'),
                'paid' => $group->sum('paid'),
            ])
            ->sortByDesc('total')
            ->values();

        $byMonth = collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => $rows->where('month', $m)->sum('total')]);

        $years = Invoice::whereNotNull('year')->distinct()->pluck('year')
            ->merge(PastInvoice::distinct()->pluck('year'))
            ->push(now()->year)->map(fn ($y) => (int) $y)->unique()->sortDesc()->values();

        return view('revenue.index', compact('year', 'years', 'byCustomer', 'byMonth') + [
            'total' => $rows->sum('total'),
            'paid' => $rows->sum('paid'),
            'pastCount' => $past->count(),
        ]);
    }
}
