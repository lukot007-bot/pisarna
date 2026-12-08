<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BillingRule;
use App\Models\Customer;
use App\Models\Statement;
use App\Services\Work\StatementService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Evidenca dela in mesečni obračun (Faza 2).
 */
class WorkController extends Controller
{
    public function __construct(private StatementService $statements) {}

    public function index()
    {
        $rule = BillingRule::where('active', true)->orderBy('id')->first();
        if (! $rule) {
            return redirect()->route('work.rules.create');
        }
        [$y, $m] = $rule->periodKeyFor(today());

        return redirect()->route('work.show', [$rule, sprintf('%04d-%02d', $y, $m)]);
    }

    public function show(BillingRule $rule, string $period)
    {
        [$year, $month] = $this->parsePeriod($period);
        $statement = $this->statements->forPeriod($rule, $year, $month)->load('invoice', 'rule');
        $rows = $this->statements->rows($statement);
        $endMonth = Carbon::create($year, $month, 1);

        return view('work.show', [
            'rule' => $rule,
            'rules' => BillingRule::orderBy('name')->get(),
            'statement' => $statement,
            'rows' => $rows,
            'daysWorked' => $rows->where('worked', true)->count(),
            'prev' => $endMonth->copy()->subMonthNoOverflow()->format('Y-m'),
            'next' => $endMonth->copy()->addMonthNoOverflow()->format('Y-m'),
            'recent' => Statement::where('billing_rule_id', $rule->id)->with('invoice')->orderByDesc('period_from')->limit(12)->get(),
            'audit' => AuditLog::where('subject_type', 'Statement')->where('subject_id', $statement->id)->latest('occurred_at')->get(),
        ]);
    }

    public function save(Request $request, BillingRule $rule, string $period)
    {
        [$year, $month] = $this->parsePeriod($period);
        $data = $request->validate([
            'days' => ['array'],
            'days.*.worked' => ['nullable', 'boolean'],
            'days.*.rota_position' => ['nullable', 'integer', 'min:1', 'max:9'],
            'days.*.description' => ['nullable', 'string', 'max:255'],
        ]);
        $statement = $this->statements->forPeriod($rule, $year, $month);
        $this->statements->saveDays($statement, $data['days'] ?? []);

        return back()->with('status', 'Evidenca je shranjena.');
    }

    public function lock(BillingRule $rule, string $period)
    {
        [$year, $month] = $this->parsePeriod($period);
        $statement = $this->statements->lock($this->statements->forPeriod($rule, $year, $month));

        return back()->with('status', "Obračun {$statement->number} je zaklenjen: ".plural($statement->days_worked, 'dan', 'dneva', 'dnevi', 'dni').', '.Money::format($statement->total_cents).'.');
    }

    public function reopen(Request $request, BillingRule $rule, string $period)
    {
        [$year, $month] = $this->parsePeriod($period);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']], [], ['reason' => 'razlog']);
        $this->statements->reopen($this->statements->forPeriod($rule, $year, $month)->load('invoice'), $data['reason']);

        return back()->with('status', 'Obračun je ponovno odprt.');
    }

    public function invoice(BillingRule $rule, string $period)
    {
        [$year, $month] = $this->parsePeriod($period);
        $invoice = $this->statements->createInvoice($this->statements->forPeriod($rule, $year, $month)->load('invoice'));

        return redirect()->route('invoices.show', $invoice)->with('status', 'Osnutek računa je pripravljen. Preveri ga in izdaj.');
    }

    public function pdf(Request $request, BillingRule $rule, string $period)
    {
        [$year, $month] = $this->parsePeriod($period);
        $statement = $this->statements->forPeriod($rule, $year, $month);
        $disposition = $request->boolean('prenos') ? 'attachment' : 'inline';

        if ($statement->isLocked() && $statement->pdf_path && Storage::disk('local')->exists($statement->pdf_path)) {
            return Storage::disk('local')->response($statement->pdf_path, $statement->pdfFileName(),
                ['Content-Type' => 'application/pdf', 'Cache-Control' => 'no-store, private'], $disposition);
        }

        // Predogled osnutka (zneski po trenutni ceni pravila)
        $rows = $this->statements->rows($statement);
        $statement->days_worked = $rows->where('worked', true)->count();
        $statement->total_cents = $statement->days_worked * $rule->price_cents;

        return response($this->statements->renderPdf($statement, $rows, $rule->show_zero_days), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="predogled-'.$statement->pdfFileName().'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function createRule()
    {
        $defaults = BillingRule::proPlusDefaults();
        $defaults['customer_id'] = Customer::where('name', 'like', '%PRO PLUS%')->value('id');

        return view('work.rule', ['rule' => new BillingRule($defaults), 'customers' => Customer::active()->orderBy('name')->get()]);
    }

    public function storeRule(Request $request)
    {
        $rule = BillingRule::create($this->validatedRule($request));
        AuditLog::record('billing_rule.updated', $rule, "Novo pravilo: {$rule->name}");

        return redirect()->route('work.index')->with('status', 'Pravilo je ustvarjeno.');
    }

    public function editRule(BillingRule $rule)
    {
        return view('work.rule', ['rule' => $rule, 'customers' => Customer::active()->orWhere('id', $rule->customer_id)->orderBy('name')->get()]);
    }

    public function updateRule(Request $request, BillingRule $rule)
    {
        $old = $rule->only(['price_cents', 'rota_anchor_date', 'rota_anchor_position', 'rota_sequence', 'period_start_day']);
        $rule->update($this->validatedRule($request));
        AuditLog::record('billing_rule.updated', $rule, "Pravilo {$rule->name} spremenjeno", ['old' => $old, 'new' => $rule->only(array_keys($old))]);

        return redirect()->route('work.index')->with('status', 'Pravilo je shranjeno. Zaklenjeni obračuni ostanejo nespremenjeni.');
    }

    private function validatedRule(Request $request): array
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'name' => ['required', 'string', 'max:255'],
            'statement_label' => ['required', 'string', 'max:255'],
            'period_start_day' => ['required', 'integer', 'min:1', 'max:28'],
            'unit' => ['required', 'string', 'max:32'],
            'price' => ['required', 'regex:/^\d+([.,]\d{1,2})?$/'],
            'line_description' => ['required', 'string', 'max:255'],
            'number_pattern' => ['required', 'string', 'max:64'],
            'rota_anchor_date' => ['nullable', 'date'],
            'rota_anchor_position' => ['nullable', 'integer', 'min:1', 'max:9'],
            'rota_sequence' => ['nullable', 'regex:/^\d(,\d)*$/'],
        ], [], ['price' => 'cena', 'rota_sequence' => 'zaporedje']);

        $data['price_cents'] = Money::parse($data['price']);
        unset($data['price']);
        $data['rota_enabled'] = $request->boolean('rota_enabled');
        $data['show_zero_days'] = $request->boolean('show_zero_days');
        $data['active'] = $request->boolean('active');
        $data['rota_sequence'] = $data['rota_sequence'] ?? '3,2,1';

        return $data;
    }

    /** @return array{0:int,1:int} */
    private function parsePeriod(string $period): array
    {
        abort_unless(preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/', $period, $m), 404);

        return [(int) $m[1], (int) $m[2]];
    }
}
