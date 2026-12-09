<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\PastInvoice;
use App\Services\Archive\InvoiceBook;
use App\Services\Archive\YearArchive;
use App\Services\Import\PastInvoiceImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/** Letni arhiv (knjiga izdanih računov + PDF-ji) in uvoz preteklih računov iz Excela. */
class ArchiveController extends Controller
{
    public function index(YearArchive $archive)
    {
        $app = Invoice::query()->whereNotNull('year')->where('status', '<>', 'draft')
            ->selectRaw('year, count(*) as n')->groupBy('year')->pluck('n', 'year');
        $past = PastInvoice::query()->notInApp()->selectRaw('year, count(*) as n, sum(amount_cents) as total')
            ->groupBy('year')->get()->keyBy('year');
        $exported = AuditLog::where('action', 'archive.exported')->orderBy('occurred_at')->get()
            ->mapWithKeys(fn (AuditLog $l) => [(int) ($l->data['year'] ?? 0) => $l->occurred_at]);

        $years = $app->keys()->merge($past->keys())->push(now()->year)->map(fn ($y) => (int) $y)->unique()->sortDesc()->values()
            ->map(fn (int $y) => [
                'year' => $y,
                'app' => (int) ($app[$y] ?? 0),
                'past' => (int) ($past[$y]->n ?? 0),
                'files' => $archive->counts($y),
                'exported' => $exported[$y] ?? null,
            ]);

        return view('archive.index', ['years' => $years, 'pastCount' => PastInvoice::count()]);
    }

    public function book(int $year, InvoiceBook $book)
    {
        $this->checkYear($year);
        Storage::disk('local')->makeDirectory('tmp');
        $path = Storage::disk('local')->path('tmp/knjiga-'.Str::random(16).'.xlsx');
        $book->write($year, $path);

        return response()->download($path, $book->fileName($year), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, private',
        ])->deleteFileAfterSend();
    }

    public function zip(int $year, YearArchive $archive)
    {
        $this->checkYear($year);
        @set_time_limit(60);

        return response()->download($archive->build($year), $archive->fileName($year), [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'no-store, private',
        ])->deleteFileAfterSend();
    }

    public function importForm()
    {
        return view('archive.import');
    }

    public function importUpload(Request $request, PastInvoiceImporter $importer)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx', 'max:20480']], [], ['file' => 'datoteka']);
        try {
            $parsed = $importer->parse($request->file('file')->getRealPath());
        } catch (Throwable $e) {
            return back()->withErrors(['file' => 'Datoteke ni bilo mogoče prebrati: '.$e->getMessage()]);
        }
        $token = Str::random(32);
        Storage::disk('local')->put("import/{$token}.json", json_encode($parsed, JSON_UNESCAPED_UNICODE));
        $request->session()->put('archive.import', $token);

        $numbers = array_column($parsed['rows'], 'number');

        return view('archive.import', [
            'parsed' => $parsed,
            'inApp' => Invoice::whereIn('number', $numbers)->pluck('number')->all(),
            'existing' => PastInvoice::whereIn('number', $numbers)->pluck('number')->all(),
            'byYear' => collect($parsed['rows'])->groupBy('year')->map(fn ($g) => ['n' => $g->count(), 'total' => $g->sum('amount_cents')])->sortKeysDesc(),
        ]);
    }

    public function importConfirm(Request $request, PastInvoiceImporter $importer)
    {
        $token = $request->session()->pull('archive.import');
        abort_unless($token && preg_match('/^[A-Za-z0-9]{32}$/', $token) && Storage::disk('local')->exists("import/{$token}.json"), 404);
        $result = $importer->apply(json_decode(Storage::disk('local')->get("import/{$token}.json"), true));
        Storage::disk('local')->delete("import/{$token}.json");

        return redirect()->route('archive.index')->with('status',
            "Uvoz končan: {$result['created']} novih, {$result['updated']} posodobljenih".($result['skipped'] ? ", {$result['skipped']} preskočenih (že v Pisarni)" : '').'.');
    }

    private function checkYear(int $year): void
    {
        abort_unless($year >= 2000 && $year <= now()->year + 1, 404);
    }
}
