<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Evidenca dogodkov za Astero: dogodki + obračuni (poslana evidenca za obdobje, znesek, račun).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_settlements', function (Blueprint $table) {
            $table->id();
            $table->date('period_from');
            $table->date('period_to');
            $table->unsignedInteger('events_count')->default(0);
            $table->unsignedInteger('minutes')->default(0);
            $table->unsignedInteger('km')->default(0);
            $table->bigInteger('amount_cents')->nullable();        // znesek, ki ga sporoči Astera
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('invoice_number', 32)->nullable();      // za pretekle račune (izven Pisarne)
            $table->string('pdf_path')->nullable();
            $table->string('pdf_sha256', 64)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('work_events', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();                  // 26_LK_FE001
            $table->date('date')->index();
            $table->string('type', 64);                            // Tekma / Dogodek / Tiskovka
            $table->string('sport', 64)->nullable();
            $table->string('name');
            $table->string('location')->nullable();
            $table->string('starts_at', 5)->nullable();             // HH:MM
            $table->string('ends_at', 5)->nullable();
            $table->unsignedInteger('minutes')->default(0);
            $table->string('transport', 32)->default('lasten');
            $table->unsignedInteger('km_start')->nullable();
            $table->unsignedInteger('km_end')->nullable();
            $table->unsignedInteger('km')->default(0);
            $table->string('note')->nullable();
            $table->foreignId('settlement_id')->nullable()->constrained('event_settlements')->restrictOnDelete();
            $table->timestamps();
        });

        // Obračunanih dogodkov ni mogoče spreminjati ali brisati (evidenca je bila poslana).
        DB::unprepared("CREATE TRIGGER work_events_settled_update BEFORE UPDATE ON work_events
            WHEN OLD.settlement_id IS NOT NULL AND NEW.settlement_id IS NOT NULL
            BEGIN SELECT RAISE(ABORT, 'Dogodek je ze obracunan.'); END");
        DB::unprepared("CREATE TRIGGER work_events_settled_delete BEFORE DELETE ON work_events
            WHEN OLD.settlement_id IS NOT NULL
            BEGIN SELECT RAISE(ABORT, 'Dogodek je ze obracunan.'); END");
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS work_events_settled_update');
        DB::unprepared('DROP TRIGGER IF EXISTS work_events_settled_delete');
        Schema::dropIfExists('work_events');
        Schema::dropIfExists('event_settlements');
    }
};
