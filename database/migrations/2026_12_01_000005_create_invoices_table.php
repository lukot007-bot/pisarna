<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            // Številka se dodeli šele ob izdaji.
            $table->unsignedSmallInteger('year')->nullable();
            $table->unsignedInteger('seq')->nullable();
            $table->string('number', 16)->nullable()->unique();
            $table->string('status', 16)->default('draft')->index();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->json('customer_snapshot')->nullable();
            $table->json('issuer_snapshot')->nullable();
            $table->string('place', 64)->nullable();
            $table->date('issue_date')->nullable();
            $table->date('due_date')->nullable();
            $table->date('service_from')->nullable();
            $table->date('service_to')->nullable();
            $table->string('subject')->nullable();
            // Popust na cel račun v bazisnih točkah (1000 = 10 %).
            $table->unsignedInteger('discount_bp')->default(0);
            $table->bigInteger('subtotal_cents')->default(0);
            $table->bigInteger('discount_cents')->default(0);
            $table->bigInteger('total_cents')->default(0);
            $table->string('currency', 3)->default('EUR');
            $table->string('payment_method', 16)->default('trr');
            $table->string('rf_reference', 26)->nullable();
            $table->string('purpose_code', 4)->nullable();
            $table->string('pdf_path')->nullable();
            $table->string('pdf_sha256', 64)->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->date('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->string('cancel_notice_path')->nullable();
            $table->foreignId('replaces_invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->string('source', 16)->default('manual');
            $table->unsignedBigInteger('source_id')->nullable();
            $table->text('internal_note')->nullable();
            $table->timestamps();
            $table->unique(['year', 'seq']);
        });

        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->foreignId('price_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->string('unit', 32);
            $table->bigInteger('unit_price_cents');
            // Količina v tisočinkah (1,5 = 1500).
            $table->bigInteger('quantity_milli');
            $table->unsignedInteger('discount_bp')->default(0);
            $table->bigInteger('amount_cents');
            $table->timestamps();
        });

        Schema::create('invoice_emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->string('kind', 16)->default('invoice');
            $table->string('to');
            $table->string('bcc')->nullable();
            $table->string('subject');
            $table->timestamp('sent_at');
            $table->timestamps();
        });

        $this->createImmutabilityTriggers();
    }

    /**
     * Varovalo v bazi, neodvisno od kode aplikacije: izdanega računa ni mogoče
     * brisati, spreminjati vsebine ali vrstic. Dovoljeni so samo prehodi stanja.
     */
    private function createImmutabilityTriggers(): void
    {
        $frozen = ['year', 'seq', 'number', 'customer_id', 'customer_snapshot', 'issuer_snapshot', 'place',
            'issue_date', 'due_date', 'service_from', 'service_to', 'subject', 'discount_bp', 'subtotal_cents',
            'discount_cents', 'total_cents', 'currency', 'payment_method', 'rf_reference', 'purpose_code',
            'pdf_path', 'pdf_sha256', 'issued_at', 'source', 'source_id'];
        $changed = implode(' OR ', array_map(fn ($c) => "NEW.$c IS NOT OLD.$c", $frozen));

        DB::unprepared("CREATE TRIGGER invoices_issued_frozen BEFORE UPDATE ON invoices
            WHEN OLD.status <> 'draft' AND ($changed)
            BEGIN SELECT RAISE(ABORT, 'Izdanega racuna ni mogoce spreminjati.'); END");

        DB::unprepared("CREATE TRIGGER invoices_status_flow BEFORE UPDATE OF status ON invoices
            WHEN OLD.status <> NEW.status AND NOT (
                (OLD.status = 'draft' AND NEW.status = 'issued') OR
                (OLD.status = 'issued' AND NEW.status IN ('paid', 'cancelled')) OR
                (OLD.status = 'paid' AND NEW.status = 'issued'))
            BEGIN SELECT RAISE(ABORT, 'Nedovoljen prehod stanja racuna.'); END");

        DB::unprepared("CREATE TRIGGER invoices_cancelled_frozen BEFORE UPDATE ON invoices
            WHEN OLD.status = 'cancelled' AND (NEW.cancelled_at IS NOT OLD.cancelled_at
                OR NEW.cancel_reason IS NOT OLD.cancel_reason OR NEW.paid_at IS NOT OLD.paid_at)
            BEGIN SELECT RAISE(ABORT, 'Storniranega racuna ni mogoce spreminjati.'); END");

        DB::unprepared("CREATE TRIGGER invoices_no_delete BEFORE DELETE ON invoices
            WHEN OLD.status <> 'draft'
            BEGIN SELECT RAISE(ABORT, 'Izdanega racuna ni mogoce izbrisati.'); END");

        foreach (['INSERT' => 'NEW', 'UPDATE' => 'OLD', 'DELETE' => 'OLD'] as $event => $row) {
            DB::unprepared('CREATE TRIGGER invoice_lines_frozen_'.strtolower($event)." BEFORE $event ON invoice_lines
                WHEN (SELECT status FROM invoices WHERE id = $row.invoice_id) <> 'draft'
                BEGIN SELECT RAISE(ABORT, 'Vrstic izdanega racuna ni mogoce spreminjati.'); END");
        }
    }

    public function down(): void
    {
        foreach (['invoices_issued_frozen', 'invoices_status_flow', 'invoices_cancelled_frozen', 'invoices_no_delete',
            'invoice_lines_frozen_insert', 'invoice_lines_frozen_update', 'invoice_lines_frozen_delete'] as $t) {
            DB::unprepared("DROP TRIGGER IF EXISTS $t");
        }
        Schema::dropIfExists('invoice_emails');
        Schema::dropIfExists('invoice_lines');
        Schema::dropIfExists('invoices');
    }
};
