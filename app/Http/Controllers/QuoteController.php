<?php

namespace App\Http\Controllers;

use App\Enums\QuoteStatus;
use App\Exceptions\InvoiceRuleException;
use App\Http\Requests\QuoteRequest;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\PriceItem;
use App\Models\Quote;
use App\Services\Invoicing\LineBuilder;
use App\Services\Quotes\QuoteService;
use App\Settings\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class QuoteController extends Controller
{
    public function __construct(private QuoteService $quotes) {}

    public function index(Request $request)
    {
        $status = $request->input('stanje');
        $query = Quote::query()->with('customer', 'invoice');
        match ($status) {
            'expired' => $query->where('status', 'sent')->whereDate('valid_until', '<', today()),
            'draft', 'sent', 'accepted', 'rejected' => $query->where('status', $status),
            default => null,
        };

        return view('quotes.index', [
            'quotes' => $query->orderByDesc('year')->orderByDesc('seq')->get(),
            'status' => $status,
        ]);
    }

    public function create(Request $request, Settings $settings)
    {
        return $this->form(new Quote([
            'issue_date' => today(),
            'valid_until' => today()->addDays($settings->int('quote_valid_days')),
            'customer_id' => $request->integer('narocnik') ?: null,
            'terms' => $settings->get('quote_terms'),
        ]));
    }

    public function store(QuoteRequest $request)
    {
        $quote = $this->quotes->save(null, $request->validated());

        return redirect()->route('quotes.show', $quote)->with('status', "Ponudba {$quote->number} je shranjena.");
    }

    public function show(Quote $quote)
    {
        return view('quotes.show', [
            'quote' => $quote->load('lines', 'customer', 'invoice'),
            'audit' => AuditLog::where('subject_type', 'Quote')->where('subject_id', $quote->id)->latest('occurred_at')->get(),
        ]);
    }

    public function edit(Quote $quote)
    {
        abort_unless($quote->isEditable(), 403, 'Te ponudbe ni mogoče urejati.');

        return $this->form($quote->load('lines'));
    }

    public function update(QuoteRequest $request, Quote $quote)
    {
        $this->quotes->save($quote, $request->validated());

        return redirect()->route('quotes.show', $quote)->with('status', 'Ponudba je shranjena.');
    }

    public function destroy(Quote $quote)
    {
        if ($quote->status !== QuoteStatus::Draft) {
            throw new InvoiceRuleException('Izbrisati je mogoče samo osnutek ponudbe.');
        }
        AuditLog::record('quote.deleted', $quote, "Ponudba {$quote->number}");
        $quote->delete();

        return redirect()->route('quotes.index')->with('status', 'Ponudba je izbrisana.');
    }

    public function status(Request $request, Quote $quote)
    {
        $data = $request->validate(['status' => ['required', 'in:draft,sent,accepted,rejected']]);
        $this->quotes->setStatus($quote, QuoteStatus::from($data['status']));

        return back()->with('status', 'Stanje ponudbe: '.QuoteStatus::from($data['status'])->label().'.');
    }

    public function convert(Quote $quote)
    {
        $invoice = $this->quotes->convertToInvoice($quote->load('lines'));

        return redirect()->route('invoices.show', $invoice)->with('status', "Osnutek računa iz ponudbe {$quote->number} je pripravljen.");
    }

    public function duplicate(Quote $quote)
    {
        $copy = $this->quotes->duplicate($quote->load('lines'));

        return redirect()->route('quotes.edit', $copy)->with('status', "Nova ponudba {$copy->number} (kopija {$quote->number}).");
    }

    public function pdf(Request $request, Quote $quote, Settings $settings)
    {
        $disposition = $request->boolean('prenos') ? 'attachment' : 'inline';
        $name = $quote->downloadName($settings->get('quote_filename_pattern'));
        $ascii = preg_replace('/[^A-Za-z0-9_.-]/', '_', Str::ascii($name));

        return response($this->quotes->pdf($quote), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$ascii.'"; filename*=utf-8\'\''.rawurlencode($name),
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function form(Quote $quote)
    {
        return view('quotes.form', [
            'quote' => $quote,
            'customers' => Customer::active()->orWhere('id', $quote->customer_id)->orderBy('name')->get(['id', 'name']),
            'priceItems' => PriceItem::active()->orderBy('name')->get(['id', 'name', 'unit', 'price_cents']),
            'lines' => array_values(old('lines', $quote->exists ? LineBuilder::toForm($quote->lines) : [])),
        ]);
    }
}
