<?php

namespace App\Services\Events;

use App\Exceptions\InvoiceRuleException;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\EventSettlement;
use App\Models\Invoice;
use App\Models\WorkEvent;
use App\Services\Invoicing\DraftWriter;
use App\Settings\Settings;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Evidenca dogodkov (Astera): ID-ji, obdobja, izvoz PDF, obračuni.
 */
class EventLog
{
    public function __construct(private Settings $settings, private DraftWriter $drafts) {}

    /** Naslednji ID za leto datuma, npr. 26_LK_FE030. */
    public function nextCode(Carbon $date): string
    {
        $prefix = $date->format('y').'_'.$this->settings->get('event_code_prefix', 'LK_FE');
        $max = WorkEvent::query()->where('code', 'like', $prefix.'%')->pluck('code')
            ->map(fn ($c) => (int) substr($c, strlen($prefix)))->max() ?? 0;

        return $prefix.sprintf('%03d', $max + 1);
    }

    /** @return Collection<int, WorkEvent> */
    public function between(Carbon $from, Carbon $to, bool $onlyOpen = false, bool $newestFirst = false): Collection
    {
        $dir = $newestFirst ? 'desc' : 'asc';

        return WorkEvent::query()
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->when($onlyOpen, fn ($q) => $q->whereNull('settlement_id'))
            ->with('settlement')
            ->orderBy('date', $dir)->orderBy('starts_at', $dir)->orderBy('code', $dir)
            ->get();
    }

    /** Privzeto obdobje: od prvega neobračunanega dogodka do danes. @return array{0:Carbon,1:Carbon} */
    public function defaultPeriod(): array
    {
        $first = WorkEvent::query()->whereNull('settlement_id')->orderBy('date')->value('date');
        $from = $first ? Carbon::parse($first)->startOfDay() : today()->startOfMonth();

        return [$from, today()->max($from)];
    }

    public function totals(Collection $events): array
    {
        return [
            'count' => $events->count(),
            'minutes' => (int) $events->sum('minutes'),
            'km' => (int) $events->sum('km'),
        ];
    }

    public function pdf(Collection $events, Carbon $from, Carbon $to): string
    {
        return Pdf::loadView('pdf.events', [
            'events' => $events,
            'from' => $from,
            'to' => $to,
            'totals' => $this->totals($events),
            'issuer' => $this->settings->issuerSnapshot(),
            'signature' => $this->settings->signatureDataUri(),
        ])->setPaper('a4', 'landscape')
            ->setOption(['dpi' => 150, 'defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false, 'isFontSubsettingEnabled' => true])
            ->output();
    }

    /**
     * Zabeleži obračun: neobračunani dogodki v obdobju dobijo ta obračun in se zaklenejo, PDF se shrani.
     */
    public function settle(Carbon $from, Carbon $to, ?string $note = null): EventSettlement
    {
        $events = $this->between($from, $to, onlyOpen: true);
        if ($events->isEmpty()) {
            throw new InvoiceRuleException('V izbranem obdobju ni neobračunanih dogodkov.');
        }

        return DB::transaction(function () use ($events, $from, $to, $note) {
            $totals = $this->totals($events);
            $settlement = EventSettlement::create([
                'period_from' => $from->toDateString(),
                'period_to' => $to->toDateString(),
                'events_count' => $totals['count'],
                'minutes' => $totals['minutes'],
                'km' => $totals['km'],
                'sent_at' => now(),
                'note' => $note,
            ]);

            $pdf = $this->pdf($events, $from, $to);
            $path = 'events/'.$from->format('Y').'/'.$settlement->id.'_'.$settlement->pdfFileName();
            Storage::disk('local')->put($path, $pdf);
            $settlement->forceFill(['pdf_path' => $path, 'pdf_sha256' => hash('sha256', $pdf)])->save();

            WorkEvent::query()->whereIn('id', $events->pluck('id'))->update(['settlement_id' => $settlement->id]);

            AuditLog::record('events.settled', $settlement, 'Astera: obračun '.$settlement->label().', '.plural($totals['count'], 'dogodek', 'dogodka', 'dogodki', 'dogodkov'));

            return $settlement;
        });
    }

    /** Razveljavi obračun (samo dokler ni povezan z računom). */
    public function undo(EventSettlement $settlement, string $reason): void
    {
        if ($settlement->invoice_id || $settlement->invoice_number) {
            throw new InvoiceRuleException('Obračun je že povezan z računom – ga ni mogoče razveljaviti.');
        }
        if (mb_strlen(trim($reason)) < 5) {
            throw new InvoiceRuleException('Razlog je obvezen (vsaj 5 znakov).');
        }

        DB::transaction(function () use ($settlement, $reason) {
            WorkEvent::query()->where('settlement_id', $settlement->id)->update(['settlement_id' => null]);
            AuditLog::record('events.unsettled', $settlement, 'Astera: razveljavljen obračun '.$settlement->label().': '.trim($reason));
            if ($settlement->pdf_path) {
                Storage::disk('local')->delete($settlement->pdf_path);
            }
            $settlement->delete();
        });
    }

    /** Osnutek računa z eno vrstico za obdobje (znesek, ki ga je sporočila Astera). */
    public function createInvoice(EventSettlement $settlement, Customer $customer): Invoice
    {
        if ($settlement->amount_cents === null || $settlement->amount_cents <= 0) {
            throw new InvoiceRuleException('Najprej vpiši znesek obračuna.');
        }
        if ($settlement->invoice_id || $settlement->invoice_number) {
            throw new InvoiceRuleException('Obračun je že povezan z računom.');
        }

        return DB::transaction(function () use ($settlement, $customer) {
            $label = $settlement->period_from->format('j.n.Y').' – '.$settlement->period_to->format('j.n.Y');
            $invoice = $this->drafts->save(null, [
                'customer_id' => $customer->id,
                'issue_date' => today()->toDateString(),
                'service_from' => $settlement->period_from->toDateString(),
                'service_to' => $settlement->period_to->toDateString(),
                'subject' => 'Fotografiranje '.$label,
                'internal_note' => 'Iz obračuna Astera ('.plural($settlement->events_count, 'dogodek', 'dogodka', 'dogodki', 'dogodkov').')',
                'lines' => [[
                    'description' => 'Fotografiranje - Astera '.$label,
                    'unit' => 'kos',
                    'unit_price' => Money::format($settlement->amount_cents, false),
                    'quantity' => '1',
                ]],
            ]);
            $settlement->forceFill(['invoice_id' => $invoice->id])->save();
            AuditLog::record('events.invoice_created', $settlement, 'Astera: osnutek računa za '.$settlement->label());

            return $invoice;
        });
    }
}
