<?php

namespace App\Services\Archive;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\PastInvoice;
use App\Settings\Settings;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Knjiga izdanih računov za leto: vsi izdani računi po zaporedni številki (tudi stornirani – brez lukenj)
 * in pretekli računi iz Excelove evidence. Seštevek brez storniranih.
 */
class InvoiceBook
{
    public const HEADER = ['Št. računa', 'Datum izdaje', 'Datum storitve', 'Kupec', 'Davčna št. kupca', 'Opis', 'Znesek (€)',
        'Rok plačila', 'Datum plačila', 'Stanje', 'Storno – razlog', 'Vir'];

    public function __construct(private Settings $settings) {}

    /** @return Collection<int, array> */
    public function rows(int $year): Collection
    {
        $app = Invoice::query()->where('year', $year)->where('status', '<>', InvoiceStatus::Draft->value)->get()
            ->map(fn (Invoice $i) => [
                'seq' => (int) $i->seq,
                'number' => $i->number,
                'issue_date' => $i->issue_date,
                'service' => $this->service($i),
                'customer' => $i->customerName(),
                'tax' => (string) ($i->customerData()['tax_number'] ?? ''),
                'description' => (string) $i->subject,
                'amount' => (int) $i->total_cents,
                'due_date' => $i->due_date,
                'paid_at' => $i->paid_at,
                'status' => $i->status->label(),
                'cancelled' => $i->status === InvoiceStatus::Cancelled,
                'cancel_reason' => (string) $i->cancel_reason,
                'source' => 'Pisarna',
            ]);

        $past = PastInvoice::query()->notInApp()->where('year', $year)->get()
            ->map(fn (PastInvoice $p) => [
                'seq' => $p->seq,
                'number' => $p->number,
                'issue_date' => $p->issue_date,
                'service' => (string) $p->service_period,
                'customer' => $p->customer_name,
                'tax' => '',
                'description' => (string) $p->description,
                'amount' => $p->amount_cents,
                'due_date' => null,
                'paid_at' => null,
                'status' => 'Izdan',
                'cancelled' => false,
                'cancel_reason' => '',
                'source' => 'Excel',
            ]);

        return $app->concat($past)->sortBy([['seq', 'asc'], ['issue_date', 'asc']])->values();
    }

    public function fileName(int $year): string
    {
        return "Knjiga_izdanih_racunov_{$year}.xlsx";
    }

    /** Zapiše XLSX v podano pot. Vrne število računov. */
    public function write(int $year, string $path): int
    {
        $rows = $this->rows($year);
        $bold = new Style(fontBold: true);
        $date = new Style(format: 'd.m.yyyy', cellAlignment: CellAlignment::LEFT);
        $amount = new Style(format: '#,##0.00');
        $amountBold = new Style(fontBold: true, format: '#,##0.00');

        $options = new Options;
        foreach ([12, 12, 22, 34, 14, 40, 12, 12, 12, 11, 30, 9] as $i => $w) {
            $options->setColumnWidth($w, $i + 1);
        }
        $writer = new Writer($options);
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName("Knjiga {$year}");

        $s = $this->settings;
        $writer->addRow(Row::fromValuesWithStyle(["Knjiga izdanih računov {$year}"], new Style(fontBold: true, fontSize: 14)));
        $writer->addRow(Row::fromValues([$s->get('company_name').', '.$s->get('company_address').', '.$s->get('company_postal_code').' '.$s->get('company_city').' · davčna št. '.$s->get('company_tax_number')]));
        $writer->addRow(Row::fromValues(['Izdajatelj ni zavezanec za DDV. Izvoženo '.now()->format('j.n.Y H:i').'.']));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyle(self::HEADER, $bold));

        foreach ($rows as $r) {
            $writer->addRow(new Row([
                Cell::fromValue($r['number']),
                $this->dateCell($r['issue_date'], $date),
                Cell::fromValue($r['service']),
                Cell::fromValue($r['customer']),
                Cell::fromValue($r['tax']),
                Cell::fromValue($r['description']),
                Cell::fromValue($r['amount'] / 100, $amount),
                $this->dateCell($r['due_date'], $date),
                $this->dateCell($r['paid_at'], $date),
                Cell::fromValue($r['status']),
                Cell::fromValue($r['cancel_reason']),
                Cell::fromValue($r['source']),
            ]));
        }

        $valid = $rows->reject(fn ($r) => $r['cancelled']);
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(new Row([
            Cell::fromValue('Skupaj', $bold), Cell::fromValue(''), Cell::fromValue(''),
            Cell::fromValue($valid->count().' veljavnih računov'.($rows->count() > $valid->count() ? ', '.($rows->count() - $valid->count()).' storniranih' : '')),
            Cell::fromValue(''), Cell::fromValue(''),
            Cell::fromValue($valid->sum('amount') / 100, $amountBold),
        ]));
        $writer->close();

        return $rows->count();
    }

    private function dateCell(mixed $date, Style $style): Cell
    {
        return $date ? Cell::fromValue(\DateTimeImmutable::createFromInterface($date)->setTime(0, 0), $style) : Cell::fromValue('');
    }

    private function service(Invoice $i): string
    {
        if (! $i->service_from) {
            return '';
        }

        return $i->service_to && ! $i->service_to->isSameDay($i->service_from)
            ? d($i->service_from).' – '.d($i->service_to)
            : d($i->service_from);
    }
}
