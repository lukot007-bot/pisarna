@php
    $isEdit = $invoice->exists;
    $customerData = $customers->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'payment_days' => $c->payment_days])->values();
    $itemData = $priceItems->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'unit' => $p->unit,
        'price' => $p->price_cents === null ? '' : money($p->price_cents, false)])->values();
@endphp
<x-app-layout :title="$isEdit ? 'Urejanje osnutka' : 'Nov račun'">
    <h1 class="page mb-4">{{ $isEdit ? 'Urejanje osnutka' : 'Nov račun' }}</h1>

    @if ($errors->any())
        <div class="mb-4 notice warn">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $isEdit ? route('invoices.update', $invoice) : route('invoices.store') }}"
          x-data="invoiceForm(@js([
              'customers' => $customerData,
              'items' => $itemData,
              'lines' => $lines,
              'customerId' => (string) old('customer_id', $invoice->customer_id),
              'issueDate' => old('issue_date', $invoice->issue_date?->format('Y-m-d')),
              'dueDate' => old('due_date', $invoice->due_date?->format('Y-m-d')),
              'discount' => old('discount', $invoice->discount_bp ? rtrim(rtrim(number_format($invoice->discount_bp / 100, 2, ',', ''), '0'), ',') : ''),
              'defaultDays' => $defaultPaymentDays,
          ]))" class="space-y-6">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="card grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="md:col-span-2">
                <label class="label">Naročnik</label>
                <select name="customer_id" class="input" x-model="customerId" @change="updateDue()" required>
                    <option value="">— izberi —</option>
                    <template x-for="c in customers" :key="c.id">
                        <option :value="String(c.id)" x-text="c.name" :selected="String(c.id) === customerId"></option>
                    </template>
                </select>
                <a href="{{ route('customers.create') }}" class="link mt-1 inline-block text-xs" target="_blank">+ nov naročnik</a>
            </div>
            <div>
                <label class="label">Zadeva</label>
                <input class="input" name="subject" value="{{ old('subject', $invoice->subject) }}" placeholder="npr. November 2026">
            </div>
            <div>
                <label class="label">Datum izdaje</label>
                <input class="input" type="date" name="issue_date" x-model="issueDate" @change="updateDue()" required>
            </div>
            <div>
                <label class="label">Rok plačila</label>
                <input class="input" type="date" name="due_date" x-model="dueDate" @input="dueTouched = true">
                <p class="mt-1 text-xs text-muted" x-text="dueHint()"></p>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="label">Storitev od</label>
                    <input class="input" type="date" name="service_from" value="{{ old('service_from', $invoice->service_from?->format('Y-m-d')) }}">
                </div>
                <div>
                    <label class="label">do (neobvezno)</label>
                    <input class="input" type="date" name="service_to" value="{{ old('service_to', $invoice->service_to?->format('Y-m-d')) }}">
                </div>
            </div>
        </div>

        @include('partials.line-editor')

        <div class="card">
            <label class="label">Interna opomba (ni na računu)</label>
            <textarea class="input" name="internal_note" rows="2">{{ old('internal_note', $invoice->internal_note) }}</textarea>
        </div>

        <div class="sticky bottom-[4.6rem] z-10 -mx-4 flex items-center gap-2 border-t border-line bg-white/95 px-4 py-3 backdrop-blur md:static md:mx-0 md:border-0 md:bg-transparent md:p-0">
            <div class="mr-auto md:hidden"><span class="block text-xs text-muted">Končni znesek</span><span class="text-lg font-extrabold tabular-nums" x-text="fmt(total())"></span></div>
            <button class="btn-primary"><x-icon name="check" /> Shrani osnutek</button>
            <a href="{{ $isEdit ? route('invoices.show', $invoice) : route('invoices.index') }}" class="btn-quiet hidden md:inline-flex">Prekliči</a>
        </div>
    </form>

    <script>
        function invoiceForm(cfg) {
            let key = 0;
            const blank = () => ({ key: key++, price_item_id: null, description: '', unit: 'kos', unit_price: '', quantity: '1', discount: '', save: false });
            return {
                customers: cfg.customers,
                items: cfg.items,
                lines: (cfg.lines.length ? cfg.lines : [{}]).map(l => Object.assign(blank(), l)),
                customerId: cfg.customerId || '',
                issueDate: cfg.issueDate,
                dueDate: cfg.dueDate,
                dueTouched: !!cfg.dueDate,
                discount: cfg.discount ?? '',
                addLine() { this.lines.push(blank()); },
                pickId(line, id) {
                    const item = this.items.find(it => String(it.id) === String(id));
                    if (!item) return;
                    line.price_item_id = item.id; line.save = false;
                    line.description = item.name;
                    line.unit = item.unit;
                    line.unit_price = item.price;
                },
                pick(line) {
                    const item = this.items.find(it => it.name + ' · ' + it.unit === line.description);
                    if (!item) { line.price_item_id = null; return; }
                    line.price_item_id = item.id; line.save = false;
                    line.description = item.name;
                    line.unit = item.unit;
                    line.unit_price = item.price;
                },
                days() {
                    const c = this.customers.find(c => String(c.id) === this.customerId);
                    return c && c.payment_days !== null ? c.payment_days : cfg.defaultDays;
                },
                updateDue() {
                    if (this.dueTouched || !this.issueDate) return;
                    const d = new Date(this.issueDate + 'T12:00:00');
                    d.setDate(d.getDate() + this.days());
                    this.dueDate = d.toISOString().slice(0, 10);
                },
                dueHint() { return this.dueTouched ? '' : 'Privzeto ' + this.days() + ' dni od izdaje.'; },
                num(v) {
                    v = String(v ?? '').replace(/\s|€/g, '');
                    // Enako kot na strežniku: vejica je decimalna; "1.234" brez vejice so tisočice.
                    if (v.includes(',') || /^\d{1,3}(\.\d{3})+$/.test(v)) v = v.replace(/\./g, '').replace(',', '.');
                    const n = parseFloat(v);
                    return isNaN(n) ? 0 : n;
                },
                round(n) { return Math.sign(n) * Math.round(Math.abs(n)); },
                lineAmount(l) {
                    const cents = this.round(this.num(l.unit_price) * 100);
                    return this.round(cents * this.num(l.quantity) * (1 - this.num(l.discount) / 100));
                },
                subtotal() { return this.lines.reduce((s, l) => s + this.lineAmount(l), 0); },
                total() { const s = this.subtotal(); return s - this.round(s * this.num(this.discount) / 100); },
                fmt(cents) {
                    const neg = cents < 0, abs = Math.abs(cents);
                    const whole = String(Math.floor(abs / 100)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                    return (neg ? '-' : '') + whole + ',' + String(abs % 100).padStart(2, '0') + ' €';
                },
                init() { if (!this.dueDate) this.updateDue(); },
            };
        }
    </script>
</x-app-layout>
