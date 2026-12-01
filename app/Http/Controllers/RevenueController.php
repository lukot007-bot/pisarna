<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;

/** Letni pregled prihodkov po naročnikih (za napoved dohodnine). */
class RevenueController extends Controller
{
    public function __invoke(Request $request)
    {
        $year = (int) $request->input('leto', now()->year);

        $invoices = Invoice::query()
            ->where('year', $year)
            ->whereIn('status', ['issued', 'paid'])
            ->get();

        $byCustomer = $invoices->groupBy(fn (Invoice $i) => $i->customerName())
            ->map(fn ($group, $name) => [
                'name' => $name,
                'count' => $group->count(),
                'total' => $group->sum('total_cents'),
                'paid' => $group->where('status.value', 'paid')->sum('total_cents'),
            ])
            ->sortByDesc('total')
            ->values();

        $byMonth = collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => $invoices
            ->filter(fn (Invoice $i) => (int) $i->issue_date->format('n') === $m)->sum('total_cents')]);

        $years = Invoice::whereNotNull('year')->distinct()->pluck('year')->push(now()->year)->unique()->sortDesc()->values();

        return view('revenue.index', compact('year', 'years', 'byCustomer', 'byMonth') + [
            'total' => $invoices->sum('total_cents'),
            'paid' => $invoices->filter(fn ($i) => $i->status->value === 'paid')->sum('total_cents'),
        ]);
    }
}
