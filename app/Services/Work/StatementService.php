<?php

namespace App\Services\Work;

use App\Enums\InvoiceSource;
use App\Enums\InvoiceStatus;
use App\Exceptions\InvoiceRuleException;
use App\Models\AuditLog;
use App\Models\BillingRule;
use App\Models\Invoice;
use App\Models\Statement;
use App\Models\WorkEntry;
use App\Services\Invoicing\DraftWriter;
use App\Settings\Settings;
use App\Support\Money;
use App\Support\SlovenianDate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Mesečni obračun po pravilu (npr. PRO PLUS): dnevi obdobja, zaklep s PDF, ponovno odprtje, račun.
 */
class StatementService
{
    public function __construct(private Settings $settings, private DraftWriter $drafts) {}

    /** Obračun za obdobje, ki se konča v danem mesecu (ustvari osnutek, če ga še ni). */
    public function forPeriod(BillingRule $rule, int $year, int $month): Statement
    {
        [$from, $to] = $rule->periodEndingIn($year, $month);

        // Datumi so v SQLite shranjeni kot "Y-m-d 00:00:00", zato iščemo z whereDate.
        $existing = Statement::query()->where('billing_rule_id', $rule->id)
            ->whereDate('period_from', $from->toDateString())->first();
        if ($existing) {
            return $existing;
        }

        return Statement::query()->create(
            [
                'billing_rule_id' => $rule->id,
                'period_from' => $from->toDateString(),
                'customer_id' => $rule->customer_id,
                'period_to' => $to->toDateString(),
                'number' => $rule->statementNumber($to),
                'document_date' => $to->toDateString(),
                'status' => 'draft',
            ],
        );
    }

    /**
     * Vrstice za vsak dan obdobja: shranjeni vnos ali privzetek (ni delal, mesto iz dežurstva).
     *
     * @return Collection<int, array{date: Carbon, worked: bool, rota_position: ?int, rota_default: ?int, description: ?string, task: string, stored: bool}>
     */
    public function rows(Statement $statement): Collection
    {
        if ($statement->isLocked() && $statement->rows_snapshot) {
            return collect($statement->rows_snapshot)->map(fn ($r) => array_merge($r, [
                'date' => Carbon::parse($r['date']),
                'rota_default' => $r['rota_position'],
                'stored' => true,
            ]));
        }

        $rule = $statement->rule;
        $entries = WorkEntry::query()
            ->where('billing_rule_id', $rule->id)
            ->whereDate('date', '>=', $statement->period_from->toDateString())
            ->whereDate('date', '<=', $statement->period_to->toDateString())
            ->get()
            ->keyBy(fn (WorkEntry $e) => $e->date->toDateString());

        $rows = collect();
        for ($d = $statement->period_from->copy(); $d->lte($statement->period_to); $d->addDay()) {
            $entry = $entries->get($d->toDateString());
            $default = $rule->rotaPositionFor($d);
            $position = $entry?->rota_position ?? $default;
            $rows->push([
                'date' => $d->copy(),
                'worked' => (bool) $entry?->worked,
                'rota_position' => $position,
                'rota_default' => $default,
                'description' => $entry?->description,
                'task' => self::taskText($position, $entry?->description),
                'stored' => $entry !== null,
            ]);
        }

        return $rows;
    }

    /** »1., popkast, svet« */
    public static function taskText(?int $position, ?string $description): string
    {
        $description = trim((string) $description);
        $prefix = $position ? $position.'.' : '';

        return trim($prefix.($description !== '' ? ($prefix ? ', ' : '').$description : ''));
    }

    /**
     * Shrani dneve iz obrazca. $days = ['2026-11-01' => ['worked' => 1, 'rota_position' => 1, 'description' => '…'], …]
     */
    public function saveDays(Statement $statement, array $days): void
    {
        if ($statement->isLocked()) {
            throw new InvoiceRuleException('Obračun je zaklenjen. Za spremembe ga ponovno odpri (z razlogom).');
        }

        DB::transaction(function () use ($statement, $days) {
            foreach ($days as $date => $day) {
                $d = Carbon::parse($date);
                if ($d->lt($statement->period_from) || $d->gt($statement->period_to)) {
                    continue;
                }
                $position = isset($day['rota_position']) && $day['rota_position'] !== '' ? (int) $day['rota_position'] : null;
                // Datum je shranjen kot "Y-m-d 00:00:00" – obstoječi vnos iščemo z whereDate (sicer UNIQUE napaka).
                $entry = WorkEntry::query()
                    ->where('billing_rule_id', $statement->billing_rule_id)
                    ->whereDate('date', $d->toDateString())
                    ->first() ?? new WorkEntry(['billing_rule_id' => $statement->billing_rule_id, 'date' => $d->toDateString()]);

                $entry->fill([
                    'worked' => ! empty($day['worked']),
                    'rota_position' => $position,
                    'description' => trim((string) ($day['description'] ?? '')) ?: null,
                    'status' => 'confirmed',
                ]);
                if (! $entry->exists || $entry->isDirty()) {
                    $entry->save();
                }
            }
        });
    }

    /** Zaklene obračun: zamrzne ceno in vrstice, izdela PDF. */
    public function lock(Statement $statement): Statement
    {
        if ($statement->isLocked()) {
            throw new InvoiceRuleException('Obračun je že zaklenjen.');
        }

        return DB::transaction(function () use ($statement) {
            $rule = $statement->rule;
            $rows = $this->rows($statement);
            $days = $rows->where('worked', true)->count();

            $statement->forceFill([
                'price_cents' => $rule->price_cents,
                'days_worked' => $days,
                'total_cents' => $days * $rule->price_cents,
                'rows_snapshot' => $rows->map(fn ($r) => [
                    'date' => $r['date']->toDateString(),
                    'worked' => $r['worked'],
                    'rota_position' => $r['rota_position'],
                    'description' => $r['description'],
                    'task' => $r['task'],
                ])->values()->all(),
            ]);

            $pdf = $this->renderPdf($statement, $rows, $rule->show_zero_days);
            $path = 'statements/'.$statement->period_to->format('Y').'/'.$statement->pdfFileName();
            Storage::disk('local')->put($path, $pdf);

            $statement->forceFill([
                'status' => 'locked',
                'locked_at' => now(),
                'pdf_path' => $path,
                'pdf_sha256' => hash('sha256', $pdf),
            ])->save();

            AuditLog::record('statement.locked', $statement,
                "Obračun {$statement->number}: {$days} dni × ".Money::format($rule->price_cents).' = '.Money::format($statement->total_cents),
                ['days' => $days, 'price_cents' => $rule->price_cents, 'sha256' => $statement->pdf_sha256]);

            return $statement;
        });
    }

    /** Ponovno odpre zaklenjen obračun (samo z razlogom in dokler račun ni izdan). */
    public function reopen(Statement $statement, string $reason): Statement
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw new InvoiceRuleException('Razlog je obvezen (vsaj 5 znakov).');
        }
        if (! $statement->isLocked()) {
            throw new InvoiceRuleException('Obračun ni zaklenjen.');
        }
        $invoice = $statement->invoice;
        if ($invoice && in_array($invoice->status, [InvoiceStatus::Issued, InvoiceStatus::Paid], true)) {
            throw new InvoiceRuleException("Račun {$invoice->number} je že izdan. Najprej ga storniraj, nato odpri obračun.");
        }

        return DB::transaction(function () use ($statement, $reason, $invoice) {
            $deletedDraft = null;
            if ($invoice && $invoice->isDraft()) {
                $deletedDraft = $invoice->id;
                AuditLog::record('invoice.draft_deleted', $invoice, "Osnutek iz obračuna {$statement->number} (ponovno odprt)");
                $invoice->delete();
            }

            $statement->forceFill([
                'status' => 'draft',
                'locked_at' => null,
                'invoice_id' => $invoice && ! $deletedDraft && $invoice->status !== InvoiceStatus::Cancelled ? $invoice->id : null,
            ])->save();

            AuditLog::record('statement.reopened', $statement, "Obračun {$statement->number}: {$reason}",
                ['reason' => $reason, 'deleted_draft_invoice' => $deletedDraft]);

            return $statement;
        });
    }

    /** Osnutek računa iz zaklenjenega obračuna. */
    public function createInvoice(Statement $statement): Invoice
    {
        if (! $statement->isLocked()) {
            throw new InvoiceRuleException('Račun lahko ustvariš samo iz zaklenjenega obračuna.');
        }
        $existing = $statement->invoice;
        if ($existing && $existing->status !== InvoiceStatus::Cancelled) {
            throw new InvoiceRuleException('Za ta obračun račun že obstaja ('.$existing->displayNumber().').');
        }
        if ($statement->days_worked < 1) {
            throw new InvoiceRuleException('V obdobju ni opravljenih terminov.');
        }

        return DB::transaction(function () use ($statement) {
            $rule = $statement->rule;
            $invoice = $this->drafts->save(null, [
                'customer_id' => $statement->customer_id,
                'issue_date' => today()->toDateString(),
                'service_from' => $statement->period_from->toDateString(),
                'service_to' => $statement->period_to->toDateString(),
                'subject' => $statement->monthLabel(),
                'internal_note' => "Iz obračuna {$statement->number}",
                'lines' => [[
                    'description' => $rule->line_description,
                    'unit' => $rule->unit,
                    'unit_price' => Money::format($statement->price_cents, false),
                    'quantity' => (string) $statement->days_worked,
                ]],
            ]);
            $invoice->forceFill(['source' => InvoiceSource::Statement, 'source_id' => $statement->id])->save();

            $statement->forceFill(['invoice_id' => $invoice->id])->save();
            AuditLog::record('statement.invoice_created', $statement, "Osnutek računa iz obračuna {$statement->number}");

            return $invoice;
        });
    }

    public function renderPdf(Statement $statement, Collection $rows, bool $showZeroDays = true): string
    {
        if (! $showZeroDays) {
            $rows = $rows->where('worked', true)->values();
        }

        return Pdf::loadView('pdf.statement', [
            'statement' => $statement,
            'rule' => $statement->rule,
            'rows' => $rows,
            'issuer' => $this->settings->issuerSnapshot(),
            'signature' => $this->settings->signatureDataUri(),
            'month' => SlovenianDate::monthYear($statement->period_to),
        ])->setPaper('a4')
            ->setOption(['dpi' => 150, 'defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false, 'isFontSubsettingEnabled' => true])
            ->output();
    }
}
