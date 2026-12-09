<?php

namespace App\Services\Archive;

use App\Enums\InvoiceStatus;
use App\Models\AuditLog;
use App\Models\EventSettlement;
use App\Models\Invoice;
use App\Models\Statement;
use App\Settings\Settings;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Letni arhiv (ZIP): knjiga izdanih računov, PDF-ji računov in obvestil o stornu,
 * zaklenjeni obračuni PRO PLUS in obračuni Astera za leto. Za 10-letno hrambo.
 */
class YearArchive
{
    public function __construct(private InvoiceBook $book, private Settings $settings) {}

    /** @return array{invoices: int, cancel: int, statements: int, settlements: int} */
    public function counts(int $year): array
    {
        $invoices = $this->invoices($year);

        return [
            'invoices' => $invoices->whereNotNull('pdf_path')->count(),
            'cancel' => $invoices->whereNotNull('cancel_notice_path')->count(),
            'statements' => $this->statements($year)->count(),
            'settlements' => $this->settlements($year)->count(),
        ];
    }

    public function fileName(int $year): string
    {
        return "Pisarna_arhiv_{$year}.zip";
    }

    /** Ustvari ZIP v začasni datoteki in vrne njeno pot (klicatelj jo izbriše po prenosu). */
    public function build(int $year): string
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory('tmp');
        $zipPath = $disk->path('tmp/arhiv-'.Str::random(16).'.zip');
        $bookPath = $disk->path('tmp/knjiga-'.Str::random(16).'.xlsx');

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Arhiva ni bilo mogoče ustvariti.');
        }

        $count = $this->book->write($year, $bookPath);
        $zip->addFile($bookPath, $this->book->fileName($year));

        $missing = [];
        $added = 0;
        $pattern = $this->settings->get('pdf_filename_pattern');
        $used = [];
        $add = function (?string $path, string $name, string $label) use ($zip, $disk, &$missing, &$added, &$used) {
            if ($path && $disk->exists($path)) {
                if (isset($used[$name])) {
                    $name = preg_replace('/\.pdf$/', '', $name).'_'.($added + 1).'.pdf';
                }
                $used[$name] = true;
                $zip->addFile($disk->path($path), $name);
                $added++;
            } else {
                $missing[] = $label;
            }
        };

        foreach ($this->invoices($year) as $i) {
            $add($i->pdf_path, 'racuni/'.$this->safe($i->downloadName($pattern)), "Račun {$i->number}");
            if ($i->status === InvoiceStatus::Cancelled) {
                $add($i->cancel_notice_path, 'storno/'.$this->safe($i->downloadName($pattern, 'Storno')), "Obvestilo o stornu {$i->number}");
            }
        }
        foreach ($this->statements($year) as $s) {
            $add($s->pdf_path, 'obracuni-proplus/'.$this->safe($s->pdfFileName()), "Obračun {$s->number}");
        }
        foreach ($this->settlements($year) as $s) {
            $add($s->pdf_path, 'astera/'.$this->safe($s->pdfFileName()), 'Obračun Astera '.$s->label());
        }

        $readme = "Letni arhiv {$year} – ".$this->settings->get('company_name')."\n"
            .'Ustvarjeno '.now()->format('j.n.Y H:i')." v Pisarni.\n\n"
            ."Knjiga izdanih računov: {$this->book->fileName($year)} ({$count} računov)\n"
            ."PDF datotek: {$added}\n"
            ."Računi in obračuni se hranijo 10 let po poteku leta, na katero se nanašajo.\n";
        if ($missing) {
            $readme .= "\nManjkajoče datoteke:\n- ".implode("\n- ", $missing)."\n";
        }
        $zip->addFromString('PREBERI.txt', $readme);
        $zip->close();
        @unlink($bookPath);

        AuditLog::record('archive.exported', null, "Letni arhiv {$year}: {$count} računov, {$added} PDF",
            ['year' => $year, 'invoices' => $count, 'pdf' => $added, 'missing' => count($missing)]);

        return $zipPath;
    }

    private function invoices(int $year)
    {
        return Invoice::query()->where('year', $year)->where('status', '<>', InvoiceStatus::Draft->value)->orderBy('seq')->get();
    }

    private function statements(int $year)
    {
        return Statement::query()->where('status', 'locked')->whereNotNull('pdf_path')
            ->whereYear('document_date', $year)->orderBy('period_from')->get();
    }

    private function settlements(int $year)
    {
        return EventSettlement::query()->whereNotNull('pdf_path')->whereYear('period_to', $year)->orderBy('period_from')->get();
    }

    private function safe(string $name): string
    {
        return str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '-', $name);
    }
}
