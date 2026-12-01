<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\Backup\BackupManager;

class DashboardController extends Controller
{
    public function __invoke(BackupManager $backups)
    {
        $year = now()->year;
        $base = Invoice::query()->where('year', $year);

        return view('dashboard', [
            'year' => $year,
            'drafts' => Invoice::with('customer')->where('status', 'draft')->latest()->get(),
            'overdue' => Invoice::overdue()->orderBy('due_date')->get(),
            'open' => Invoice::where('status', 'issued')->whereDate('due_date', '>=', today())->orderBy('due_date')->get(),
            'issuedSum' => (clone $base)->whereIn('status', ['issued', 'paid'])->sum('total_cents'),
            'paidSum' => (clone $base)->where('status', 'paid')->sum('total_cents'),
            'issuedCount' => (clone $base)->whereIn('status', ['issued', 'paid'])->count(),
            'lastBackup' => $backups->latest(),
        ]);
    }
}
