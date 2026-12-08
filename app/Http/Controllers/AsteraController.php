<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\EventSettlement;
use App\Models\Invoice;
use App\Models\WorkEvent;
use App\Services\Events\EventImporter;
use App\Services\Events\EventLog;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

/** Evidenca dogodkov za Astero. */
class AsteraController extends Controller
{
    public function __construct(private EventLog $log) {}

    public function index(Request $request)
    {
        [$from, $to] = $this->period($request);
        $onlyOpen = $request->boolean('neobracunani', ! $request->has('od'));

        // Vrstni red si zapomnimo za naslednje obiske (PDF je vedno od najstarejšega).
        if (in_array($request->input('razvrsti'), ['najstarejsi', 'najnovejsi'], true)) {
            $request->session()->put('astera.sort', $request->input('razvrsti'));
        }
        $sort = $request->session()->get('astera.sort', 'najstarejsi');
        $events = $this->log->between($from, $to, $onlyOpen, $sort === 'najnovejsi');

        return view('astera.index', [
            'from' => $from,
            'to' => $to,
            'onlyOpen' => $onlyOpen,
            'sort' => $sort,
            'events' => $events,
            'totals' => $this->log->totals($events),
            'openEvents' => $events->whereNull('settlement_id'),
            'openTotal' => WorkEvent::whereNull('settlement_id')->count(),
            'settlements' => EventSettlement::with('invoice')->orderByDesc('period_to')->get(),
        ]);
    }

    public function create(EventLog $log)
    {
        $event = new WorkEvent(['date' => today(), 'type' => 'Tekma', 'transport' => 'lasten']);

        return $this->form($event, $log->nextCode(today()));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['code'] = $this->log->nextCode(Carbon::parse($data['date']));
        $event = WorkEvent::create($data);

        $next = $request->boolean('naslednji');

        return redirect()->route($next ? 'astera.create' : 'astera.index')->with('status', "Dogodek {$event->code} je shranjen.");
    }

    public function edit(WorkEvent $event)
    {
        abort_if($event->settlement_id, 403, 'Dogodek je že obračunan.');

        return $this->form($event, $event->code);
    }

    public function update(Request $request, WorkEvent $event)
    {
        abort_if($event->settlement_id, 403, 'Dogodek je že obračunan.');
        $event->update($this->validated($request));

        return redirect()->route('astera.index')->with('status', "Dogodek {$event->code} je shranjen.");
    }

    public function destroy(WorkEvent $event)
    {
        abort_if($event->settlement_id, 403, 'Dogodek je že obračunan.');
        $event->delete();

        return redirect()->route('astera.index')->with('status', "Dogodek {$event->code} je izbrisan.");
    }

    /** PDF evidence za izbrano obdobje (predogled, brez zapisa). */
    public function pdf(Request $request)
    {
        [$from, $to] = $this->period($request);
        $events = $this->log->between($from, $to, $request->boolean('neobracunani'));
        $name = 'Astera_evidenca_'.$from->format('Y-m-d').'_'.$to->format('Y-m-d').'.pdf';

        return response($this->log->pdf($events, $from, $to), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($request->boolean('prenos') ? 'attachment' : 'inline').'; filename="'.$name.'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function settle(Request $request)
    {
        $data = $request->validate([
            'od' => ['required', 'date'],
            'do' => ['required', 'date', 'after_or_equal:od'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [], ['od' => 'od', 'do' => 'do']);

        $settlement = $this->log->settle(Carbon::parse($data['od']), Carbon::parse($data['do']), $data['note'] ?? null);

        return redirect()->route('astera.settlements.show', $settlement)
            ->with('status', 'Obračun je zabeležen ('.plural($settlement->events_count, 'dogodek', 'dogodka', 'dogodki', 'dogodkov').'). '.'Prenesi PDF evidence in ga pošlji Asteri; ko sporočijo znesek, ga vpiši tukaj.');
    }

    public function settlement(EventSettlement $settlement)
    {
        return view('astera.settlement', [
            'settlement' => $settlement->load('events', 'invoice'),
            'customers' => Customer::active()->orderBy('name')->get(['id', 'name']),
            'asteraId' => Customer::where('name', 'like', '%Astera%')->value('id'),
            'invoices' => Invoice::whereNotNull('number')->orderByDesc('year')->orderByDesc('seq')->limit(50)->get(['id', 'number', 'total_cents']),
            'audit' => AuditLog::where('subject_type', 'EventSettlement')->where('subject_id', $settlement->id)->latest('occurred_at')->get(),
        ]);
    }

    public function updateSettlement(Request $request, EventSettlement $settlement)
    {
        $data = $request->validate([
            'amount' => ['nullable', 'regex:/^\d{1,3}(\.?\d{3})*(,\d{1,2})?$|^\d+([.,]\d{1,2})?$/'],
            'invoice_id' => ['nullable', 'exists:invoices,id'],
            'invoice_number' => ['nullable', 'string', 'max:32'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [], ['amount' => 'znesek', 'invoice_number' => 'številka računa']);

        $old = $settlement->only(['amount_cents', 'invoice_id', 'invoice_number']);
        $settlement->forceFill([
            'amount_cents' => filled($data['amount'] ?? null) ? Money::parse($data['amount']) : null,
            'invoice_id' => $data['invoice_id'] ?? null,
            'invoice_number' => ($data['invoice_id'] ?? null) ? null : ($data['invoice_number'] ?? null),
            'note' => $data['note'] ?? null,
        ])->save();
        AuditLog::record('events.settlement_updated', $settlement, 'Astera: obračun '.$settlement->label().' – znesek '.($settlement->amount_cents !== null ? Money::format($settlement->amount_cents) : '—'),
            ['old' => $old, 'new' => $settlement->only(array_keys($old))]);

        return back()->with('status', 'Obračun je shranjen.');
    }

    public function settlementPdf(Request $request, EventSettlement $settlement)
    {
        abort_unless($settlement->pdf_path && Storage::disk('local')->exists($settlement->pdf_path), 404);

        return Storage::disk('local')->response($settlement->pdf_path, $settlement->pdfFileName(),
            ['Content-Type' => 'application/pdf', 'Cache-Control' => 'no-store, private'],
            $request->boolean('prenos') ? 'attachment' : 'inline');
    }

    public function settlementInvoice(Request $request, EventSettlement $settlement)
    {
        $data = $request->validate(['customer_id' => ['required', 'exists:customers,id']], [], ['customer_id' => 'naročnik']);
        $invoice = $this->log->createInvoice($settlement, Customer::findOrFail($data['customer_id']));

        return redirect()->route('invoices.show', $invoice)->with('status', 'Osnutek računa je pripravljen. Preveri ga in izdaj.');
    }

    public function undoSettlement(Request $request, EventSettlement $settlement)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']], [], ['reason' => 'razlog']);
        $this->log->undo($settlement, $data['reason']);

        return redirect()->route('astera.index')->with('status', 'Obračun je razveljavljen; dogodki so spet odprti.');
    }

    public function importForm()
    {
        return view('astera.import');
    }

    public function importUpload(Request $request, EventImporter $importer)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx', 'max:20480']], [], ['file' => 'datoteka']);
        try {
            $parsed = $importer->parse($request->file('file')->getRealPath());
        } catch (Throwable $e) {
            return back()->withErrors(['file' => 'Datoteke ni bilo mogoče prebrati: '.$e->getMessage()]);
        }
        $token = Str::random(32);
        Storage::disk('local')->put("import/{$token}.json", json_encode($parsed, JSON_UNESCAPED_UNICODE));
        $request->session()->put('astera.import', $token);

        return view('astera.import', [
            'parsed' => $parsed,
            'existing' => WorkEvent::whereIn('code', array_column($parsed['events'], 'code'))->pluck('code')->all(),
        ]);
    }

    public function importConfirm(Request $request, EventImporter $importer)
    {
        $token = $request->session()->pull('astera.import');
        abort_unless($token && preg_match('/^[A-Za-z0-9]{32}$/', $token) && Storage::disk('local')->exists("import/{$token}.json"), 404);
        $result = $importer->apply(json_decode(Storage::disk('local')->get("import/{$token}.json"), true));
        Storage::disk('local')->delete("import/{$token}.json");

        return redirect()->route('astera.index', ['od' => '2000-01-01', 'do' => today()->toDateString()])
            ->with('status', "Uvoz končan: {$result['events']} dogodkov, {$result['settlements']} obračunov.");
    }

    private function form(WorkEvent $event, string $code)
    {
        $suggest = fn (string $col) => WorkEvent::query()->whereNotNull($col)->distinct()->orderBy($col)->pluck($col);

        return view('astera.form', [
            'event' => $event,
            'code' => $code,
            'sports' => $suggest('sport'),
            'locations' => $suggest('location'),
            'notes' => $suggest('note'),
            'types' => collect(WorkEvent::TYPES)->merge($suggest('type'))->unique()->values(),
        ]);
    }

    private function validated(Request $request): array
    {
        $time = ['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'];

        return $request->validate([
            'date' => ['required', 'date'],
            'type' => ['required', 'string', 'max:64'],
            'sport' => ['nullable', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'starts_at' => $time,
            'ends_at' => $time,
            'transport' => ['required', Rule::in(WorkEvent::TRANSPORTS)],
            'km_start' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'km_end' => array_merge(['nullable', 'integer', 'min:0', 'max:9999999'], $request->filled('km_start') ? ['gte:km_start'] : []),
            'note' => ['nullable', 'string', 'max:255'],
        ], [], [
            'date' => 'datum', 'type' => 'tip dogodka', 'name' => 'ime dogodka', 'location' => 'kraj',
            'starts_at' => 'ura začetka', 'ends_at' => 'ura konca', 'transport' => 'prevoz',
            'km_start' => 'začetni km', 'km_end' => 'končni km', 'note' => 'opomba',
        ]);
    }

    /** @return array{0:Carbon,1:Carbon} */
    private function period(Request $request): array
    {
        if ($request->filled('od') && $request->filled('do')) {
            $from = Carbon::parse($request->input('od'))->startOfDay();
            $to = Carbon::parse($request->input('do'))->startOfDay();

            return $to->lt($from) ? [$to, $from] : [$from, $to];
        }

        return $this->log->defaultPeriod();
    }
}
