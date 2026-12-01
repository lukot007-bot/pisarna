<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pravilo mesečnega obračuna (npr. PRO PLUS: obdobje 16.–15., 130 € na termin, dežurstvo 3 → 2 → 1).
        Schema::create('billing_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('statement_label');              // »Podjetje: …« na obračunu
            $table->unsignedTinyInteger('period_start_day')->default(16);
            $table->string('unit', 32)->default('termin');
            $table->bigInteger('price_cents');
            $table->string('line_description');
            $table->string('number_pattern', 64)->default('T{MM}{YYYY}-PROPLUS');
            $table->boolean('rota_enabled')->default(true);
            $table->date('rota_anchor_date')->nullable();     // ponedeljek
            $table->unsignedTinyInteger('rota_anchor_position')->nullable();
            $table->string('rota_sequence', 32)->default('3,2,1');
            $table->boolean('show_zero_days')->default(true);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('work_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_rule_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->boolean('worked')->default(false);
            $table->unsignedTinyInteger('rota_position')->nullable();
            $table->string('description')->nullable();
            $table->decimal('hours', 5, 2)->nullable();
            $table->string('calendar_event_id')->nullable();
            $table->string('status', 16)->default('confirmed');   // suggested / confirmed
            $table->boolean('calendar_changed')->default(false);
            $table->timestamps();
            $table->unique(['billing_rule_id', 'date']);
        });

        Schema::create('statements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_rule_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->date('period_from');
            $table->date('period_to');
            $table->string('number', 64)->unique();
            $table->date('document_date');
            $table->string('status', 16)->default('draft');   // draft / locked
            $table->bigInteger('price_cents')->nullable();     // zamrzne se ob zaklepu
            $table->unsignedSmallInteger('days_worked')->nullable();
            $table->bigInteger('total_cents')->nullable();
            $table->json('rows_snapshot')->nullable();
            $table->string('pdf_path')->nullable();
            $table->string('pdf_sha256', 64)->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['billing_rule_id', 'period_from']);
        });

        // Vrstic evidence v zaklenjenem obdobju ni mogoče spreminjati (tudi neposredno v bazi ne).
        foreach (['INSERT' => 'NEW', 'UPDATE' => 'NEW', 'DELETE' => 'OLD'] as $event => $row) {
            DB::unprepared('CREATE TRIGGER work_entries_locked_'.strtolower($event)." BEFORE $event ON work_entries
                WHEN EXISTS (SELECT 1 FROM statements s WHERE s.billing_rule_id = $row.billing_rule_id
                    AND s.status = 'locked' AND $row.date BETWEEN s.period_from AND s.period_to)
                BEGIN SELECT RAISE(ABORT, 'Obdobje je zaklenjeno.'); END");
        }
        DB::unprepared("CREATE TRIGGER statements_locked_frozen BEFORE UPDATE ON statements
            WHEN OLD.status = 'locked' AND NEW.status = 'locked' AND (NEW.price_cents IS NOT OLD.price_cents
                OR NEW.days_worked IS NOT OLD.days_worked OR NEW.total_cents IS NOT OLD.total_cents
                OR NEW.rows_snapshot IS NOT OLD.rows_snapshot OR NEW.pdf_path IS NOT OLD.pdf_path
                OR NEW.period_from IS NOT OLD.period_from OR NEW.period_to IS NOT OLD.period_to OR NEW.number IS NOT OLD.number)
            BEGIN SELECT RAISE(ABORT, 'Zaklenjenega obračuna ni mogoče spreminjati.'); END");
        DB::unprepared("CREATE TRIGGER statements_locked_no_delete BEFORE DELETE ON statements
            WHEN OLD.status = 'locked'
            BEGIN SELECT RAISE(ABORT, 'Zaklenjenega obračuna ni mogoče izbrisati.'); END");
    }

    public function down(): void
    {
        foreach (['work_entries_locked_insert', 'work_entries_locked_update', 'work_entries_locked_delete',
            'statements_locked_frozen', 'statements_locked_no_delete'] as $t) {
            DB::unprepared("DROP TRIGGER IF EXISTS $t");
        }
        Schema::dropIfExists('statements');
        Schema::dropIfExists('work_entries');
        Schema::dropIfExists('billing_rules');
    }
};
