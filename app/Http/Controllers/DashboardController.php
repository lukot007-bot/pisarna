<?php

namespace App\Http\Controllers;

use App\Enums\QuoteStatus;
use App\Models\AuditLog;
use App\Models\BillingRule;
use App\Models\EventSettlement;
use App\Models\Invoice;
use App\Models\Quote;
use App\Models\Statement;
use App\Models\WorkEntry;
use App\Models\WorkEvent;
use App\Services\Backup\BackupManager;
use App\Services\Revenue\RevenueStats;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(BackupManager $backups, RevenueStats $stats)
    {
        $year = now()->year;
        $base = Invoice::query()->where('year', $year);

        $overdue = Invoice::overdue()->orderBy('due_date')->get();
        $open = Invoice::where('status', 'issued')->whereDate('due_date', '>=', today())->orderBy('due_date')->get();
        $drafts = Invoice::with('customer')->where('status', 'draft')->latest()->get();
        $quotes = Quote::with('customer')->whereIn('status', [QuoteStatus::Draft, QuoteStatus::Sent])->whereNull('invoice_id')
            ->orderBy('valid_until')->get();

        // Tekoče in prejšnje obdobje evidence (PRO PLUS)
        $work = null;
        $rule = BillingRule::where('active', true)->orderBy('id')->first();
        if ($rule) {
            [$y, $m] = $rule->periodKeyFor(today());
            [$from, $to] = $rule->periodEndingIn($y, $m);
            $days = WorkEntry::where('billing_rule_id', $rule->id)->where('worked', true)
                ->whereDate('date', '>=', $from->toDateString())->whereDate('date', '<=', $to->toDateString())->count();
            $prevKey = Carbon::create($y, $m, 1)->subMonthNoOverflow();
            [$prevFrom, $prevTo] = $rule->periodEndingIn((int) $prevKey->year, (int) $prevKey->month);
            $prevDays = WorkEntry::where('billing_rule_id', $rule->id)->where('worked', true)
                ->whereDate('date', '>=', $prevFrom->toDateString())->whereDate('date', '<=', $prevTo->toDateString())->count();
            $prev = Statement::where('billing_rule_id', $rule->id)->whereDate('period_from', $prevFrom->toDateString())->with('invoice')->first();
            $work = [
                'rule' => $rule,
                'from' => $from,
                'to' => $to,
                'key' => sprintf('%04d-%02d', $y, $m),
                'days' => $days,
                'total' => $days * $rule->price_cents,
                'daysLeft' => (int) today()->diffInDays($to, false),
                'prev' => $prev,
                'prevKey' => $prevKey->format('Y-m'),
                // Opomnik za zaklep samo, če je v prejšnjem obdobju vpisano delo
                'prevNeedsLock' => $prevDays > 0 && (! $prev || ! $prev->isLocked()),
                'prevNeedsInvoice' => $prev && $prev->isLocked() && ! $prev->invoice_id && $prev->days_worked > 0,
            ];
        }

        $todo = collect();
        foreach ($overdue as $i) {
            $todo->push(['url' => route('invoices.show', $i), 't' => "Račun {$i->number} je zapadel", 's' => $i->customerName().' · '.money($i->total_cents).' · rok '.d($i->due_date), 'tone' => 'warn']);
        }
        if ($work && $work['prevNeedsLock']) {
            $todo->push(['url' => route('work.show', [$work['rule'], $work['prevKey']]), 't' => 'Zakleni obračun za prejšnje obdobje', 's' => $work['rule']->name, 'tone' => 'accent']);
        }
        if ($work && $work['prevNeedsInvoice']) {
            $todo->push(['url' => route('work.show', [$work['rule'], $work['prevKey']]), 't' => 'Ustvari račun iz obračuna '.$work['prev']->number, 's' => plural($work['prev']->days_worked, 'dan', 'dneva', 'dnevi', 'dni').' · '.money($work['prev']->total_cents), 'tone' => 'accent']);
        }
        foreach ($drafts as $i) {
            $todo->push(['url' => route('invoices.show', $i), 't' => 'Osnutek računa čaka na izdajo', 's' => $i->customerName().' · '.($i->subject ?: 'brez zadeve').' · '.money($i->total_cents), 'tone' => 'grey']);
        }
        foreach ($quotes->filter(fn (Quote $q) => $q->isExpired()) as $q) {
            $todo->push(['url' => route('quotes.show', $q), 't' => "Ponudba {$q->number} je potekla", 's' => $q->customer?->name.' · označi kot sprejeto ali zavrnjeno', 'tone' => 'warn']);
        }

        // Astera
        $asteraOpen = WorkEvent::whereNull('settlement_id')->orderBy('date')->get(['id', 'date', 'minutes']);
        foreach (EventSettlement::whereNull('amount_cents')->whereNotNull('sent_at')->orderBy('period_to')->get() as $s) {
            $todo->push(['url' => route('astera.settlements.show', $s), 't' => 'Astera: vpiši znesek obračuna', 's' => $s->label().' · '.plural($s->events_count, 'dogodek', 'dogodka', 'dogodki', 'dogodkov'), 'tone' => 'accent']);
        }

        // Pragovi (DDV, normiranec)
        $thresholds = $stats->thresholds();
        foreach ($thresholds as $t) {
            if ($t['warn'] && str_starts_with($t['label'], 'DDV')) {
                $todo->push(['url' => route('dashboard').'#pragovi', 't' => "{$t['label']}: {$t['percent']} % praga", 's' => money($t['value']).' od '.money($t['limit']).' · preveri obveznost identifikacije za DDV', 'tone' => 'warn']);
            }
        }

        // Letni arhiv za preteklo leto
        $archiveYear = $year - 1;
        if (Invoice::where('year', $archiveYear)->where('status', '<>', 'draft')->exists()
            && ! AuditLog::where('action', 'archive.exported')->where('data->year', $archiveYear)->exists()) {
            $todo->push(['url' => route('archive.index'), 't' => "Izvozi arhiv za leto {$archiveYear}", 's' => 'Knjiga izdanih računov in vsi PDF-ji – hrani 10 let', 'tone' => 'accent']);
        }

        $lastBackup = $backups->latest();

        return view('dashboard', [
            'year' => $year,
            'issuedSum' => (clone $base)->whereIn('status', ['issued', 'paid'])->sum('total_cents'),
            'issuedCount' => (clone $base)->whereIn('status', ['issued', 'paid'])->count(),
            'paidSum' => (clone $base)->where('status', 'paid')->sum('total_cents'),
            'openSum' => $open->sum('total_cents'),
            'overdue' => $overdue,
            'open' => $open,
            'quotes' => $quotes->reject(fn (Quote $q) => $q->isExpired()),
            'todo' => $todo,
            'work' => $work,
            'asteraOpen' => $asteraOpen,
            'lastBackup' => $lastBackup,
            'thresholds' => $thresholds,
            'backupStale' => ! $lastBackup || $lastBackup['created_at']->lt(now()->subHours(36)),
        ]);
    }
}
