<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Exceptions\InvoiceRuleException;
use App\Http\Requests\InvoiceRequest;
use App\Mail\InvoiceMail;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PriceItem;
use App\Services\Invoicing\DraftWriter;
use App\Services\Invoicing\InvoiceCanceller;
use App\Services\Invoicing\InvoiceIssuer;
use App\Services\Invoicing\InvoicePdfRenderer;
use App\Settings\Settings;
use App\Support\Money;
use App\Support\Quantity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) $request->input('leto', now()->year);
        $status = $request->input('stanje');
        $customerId = $request->input('narocnik');

        $query = Invoice::query()->with('customer')
            ->where(fn ($q) => $q->where('year', $year)
                ->orWhere(fn ($q) => $q->whereNull('year')->whereYear('issue_date', $year)));

        match ($status) {
            'overdue' => $query->overdue(),
            'draft', 'issued', 'paid', 'cancelled' => $query->where('status', $status),
            default => null,
        };
        if ($customerId) {
            $query->where('customer_id', $customerId);
        }

        $invoices = $query->orderByRaw("status = 'draft' desc")->orderByDesc('seq')->orderByDesc('id')->get();

        $yearQuery = Invoice::query()->where('year', $year);
        $sums = [
            'issued' => (clone $yearQuery)->whereIn('status', ['issued', 'paid'])->sum('total_cents'),
            'paid' => (clone $yearQuery)->where('status', 'paid')->sum('total_cents'),
            'open' => (clone $yearQuery)->where('status', 'issued')->sum('total_cents'),
            'overdue' => Invoice::query()->overdue()->sum('total_cents'),
        ];

        $years = Invoice::query()->whereNotNull('year')->distinct()->pluck('year')
            ->push(now()->year)->unique()->sortDesc()->values();

        return view('invoices.index', [
            'invoices' => $invoices,
            'sums' => $sums,
            'year' => $year,
            'years' => $years,
            'status' => $status,
            'customerId' => $customerId,
            'customers' => Customer::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(Request $request, Settings $settings)
    {
        $invoice = new Invoice([
            'issue_date' => today(),
            'service_from' => today(),
            'customer_id' => $request->integer('narocnik') ?: null,
        ]);

        return $this->form($invoice, $settings);
    }

    public function store(InvoiceRequest $request, DraftWriter $writer)
    {
        $invoice = $writer->save(null, $request->validated());

        return redirect()->route('invoices.show', $invoice)->with('status', 'Osnutek je shranjen.');
    }

    public function show(Invoice $invoice, InvoiceIssuer $issuer)
    {
        $invoice->load('lines', 'customer', 'emails', 'replaces', 'replacement');

        return view('invoices.show', [
            'invoice' => $invoice,
            'problems' => $invoice->isDraft() ? $issuer->problems($invoice) : [],
            'audit' => AuditLog::where('subject_type', 'Invoice')->where('subject_id', $invoice->id)->latest('occurred_at')->get(),
        ]);
    }

    public function edit(Invoice $invoice, Settings $settings)
    {
        abort_unless($invoice->isDraft(), 403, 'Izdanega računa ni mogoče urejati.');

        return $this->form($invoice->load('lines'), $settings);
    }

    public function update(InvoiceRequest $request, Invoice $invoice, DraftWriter $writer)
    {
        $writer->save($invoice, $request->validated());

        return redirect()->route('invoices.show', $invoice)->with('status', 'Osnutek je shranjen.');
    }

    public function destroy(Invoice $invoice)
    {
        abort_unless($invoice->isDraft(), 403, 'Izdanega računa ni mogoče izbrisati.');
        AuditLog::record('invoice.draft_deleted', $invoice, 'Osnutek za '.$invoice->customerName());
        $invoice->delete();

        return redirect()->route('invoices.index')->with('status', 'Osnutek je izbrisan.');
    }

    public function preview(Invoice $invoice, InvoicePdfRenderer $renderer)
    {
        abort_unless($invoice->isDraft(), 404);

        return response($renderer->invoice($invoice, preview: true), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="predogled.pdf"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function issue(Invoice $invoice, InvoiceIssuer $issuer)
    {
        $invoice = $issuer->issue($invoice);

        return redirect()->route('invoices.show', $invoice)->with('status', "Račun {$invoice->number} je izdan.");
    }

    public function pdf(Invoice $invoice)
    {
        abort_unless($invoice->pdf_path && Storage::disk('local')->exists($invoice->pdf_path), 404);

        return Storage::disk('local')->response($invoice->pdf_path, $invoice->pdfFileName(), [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-store, private',
        ], $this->disposition());
    }

    public function cancelNoticePdf(Invoice $invoice)
    {
        abort_unless($invoice->cancel_notice_path && Storage::disk('local')->exists($invoice->cancel_notice_path), 404);

        return Storage::disk('local')->response($invoice->cancel_notice_path, basename($invoice->cancel_notice_path), [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-store, private',
        ], $this->disposition());
    }

    public function markPaid(Request $request, Invoice $invoice)
    {
        $data = $request->validate(['paid_at' => ['required', 'date', 'before_or_equal:today']]);
        if ($invoice->status !== InvoiceStatus::Issued) {
            throw new InvoiceRuleException('Kot plačan je mogoče označiti samo izdan račun.');
        }
        $invoice->forceFill(['status' => InvoiceStatus::Paid, 'paid_at' => $data['paid_at']])->save();
        AuditLog::record('invoice.paid', $invoice, "Račun {$invoice->number} plačan {$invoice->paid_at->format('j.n.Y')}");

        return back()->with('status', "Račun {$invoice->number} je označen kot plačan.");
    }

    public function markUnpaid(Invoice $invoice)
    {
        if ($invoice->status !== InvoiceStatus::Paid) {
            throw new InvoiceRuleException('Račun ni označen kot plačan.');
        }
        $invoice->forceFill(['status' => InvoiceStatus::Issued, 'paid_at' => null])->save();
        AuditLog::record('invoice.unpaid', $invoice, "Preklic plačila računa {$invoice->number}");

        return back()->with('status', 'Oznaka plačila je preklicana.');
    }

    public function cancel(Request $request, Invoice $invoice, InvoiceCanceller $canceller)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'with_notice' => ['nullable', 'boolean'],
            'create_new' => ['nullable', 'boolean'],
        ], [], ['reason' => 'razlog']);

        $canceller->cancel($invoice, $data['reason'], (bool) ($data['with_notice'] ?? false));

        if ($data['create_new'] ?? false) {
            $draft = $canceller->duplicateAsDraft($invoice->fresh('lines'));

            return redirect()->route('invoices.edit', $draft)
                ->with('status', "Račun {$invoice->number} je storniran. Pripravljen je nov osnutek.");
        }

        return redirect()->route('invoices.show', $invoice)->with('status', "Račun {$invoice->number} je storniran.");
    }

    public function duplicate(Invoice $invoice, InvoiceCanceller $canceller)
    {
        $draft = $canceller->duplicateAsDraft($invoice->load('lines'));

        return redirect()->route('invoices.edit', $draft)->with('status', 'Ustvarjen je nov osnutek kot kopija.');
    }

    public function emailForm(Request $request, Invoice $invoice, Settings $settings)
    {
        abort_if($invoice->isDraft(), 404);
        $kind = $request->input('vrsta') === 'storno' && $invoice->cancel_notice_path ? 'storno' : 'invoice';
        abort_if($kind === 'invoice' && $invoice->status === InvoiceStatus::Cancelled, 403, 'Storniranega računa ni mogoče poslati.');

        $vars = $this->emailVars($invoice);
        $prefix = $kind === 'storno' ? 'storno_' : '';

        return view('invoices.email', [
            'invoice' => $invoice,
            'kind' => $kind,
            'to' => $invoice->customerData()['email'] ?? $invoice->customer?->email,
            'bcc' => $settings->get('email_bcc'),
            'subject' => strtr($settings->get($prefix.'email_subject'), $vars),
            'body' => strtr($settings->get($prefix.'email_body'), $vars),
        ]);
    }

    public function sendEmail(Request $request, Invoice $invoice)
    {
        abort_if($invoice->isDraft(), 404);
        $data = $request->validate([
            'kind' => ['required', 'in:invoice,storno'],
            'to' => ['required', 'email'],
            'bcc' => ['nullable', 'email'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
        ], [], ['to' => 'prejemnik', 'subject' => 'zadeva', 'body' => 'besedilo']);

        if ($data['kind'] === 'storno') {
            abort_unless($invoice->cancel_notice_path, 404);
            $files = [$invoice->cancel_notice_path => basename($invoice->cancel_notice_path)];
        } else {
            abort_if($invoice->status === InvoiceStatus::Cancelled, 403, 'Storniranega računa ni mogoče poslati.');
            abort_unless($invoice->pdf_path, 404);
            $files = [$invoice->pdf_path => $invoice->pdfFileName()];
        }

        $mail = Mail::to($data['to']);
        if (! empty($data['bcc'])) {
            $mail->bcc($data['bcc']);
        }
        $mail->send(new InvoiceMail($data['subject'], $data['body'], $files));

        $invoice->emails()->create([
            'kind' => $data['kind'],
            'to' => $data['to'],
            'bcc' => $data['bcc'] ?? null,
            'subject' => $data['subject'],
            'sent_at' => now(),
        ]);
        AuditLog::record('invoice.emailed', $invoice, ($data['kind'] === 'storno' ? 'Storno ' : 'Račun ')."{$invoice->number} → {$data['to']}");

        return redirect()->route('invoices.show', $invoice)->with('status', "Poslano na {$data['to']}.");
    }

    private function form(Invoice $invoice, Settings $settings)
    {
        $priceItems = PriceItem::active()->orderBy('name')->get(['id', 'name', 'unit', 'price_cents']);

        $lines = old('lines', $invoice->exists
            ? $invoice->lines->map(fn ($l) => [
                'price_item_id' => $l->price_item_id,
                'description' => $l->description,
                'unit' => $l->unit,
                'unit_price' => Money::format($l->unit_price_cents, false),
                'quantity' => Quantity::format($l->quantity_milli),
                'discount' => $l->discount_bp ? rtrim(rtrim(number_format($l->discount_bp / 100, 2, ',', ''), '0'), ',') : '',
            ])->all()
            : []);

        return view('invoices.form', [
            'invoice' => $invoice,
            'customers' => Customer::active()->orWhere('id', $invoice->customer_id)->orderBy('name')
                ->get(['id', 'name', 'payment_days', 'is_vat_payer', 'tax_number']),
            'priceItems' => $priceItems,
            'lines' => array_values($lines),
            'defaultPaymentDays' => $settings->int('payment_days'),
        ]);
    }

    private function emailVars(Invoice $invoice): array
    {
        return [
            '{stevilka}' => $invoice->number,
            '{znesek}' => Money::format($invoice->total_cents),
            '{rok}' => $invoice->due_date?->format('j.n.Y'),
            '{narocnik}' => $invoice->customerName(),
            '{zadeva}' => (string) $invoice->subject,
        ];
    }

    private function disposition(): string
    {
        return request()->boolean('prenos') ? 'attachment' : 'inline';
    }
}
