<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('seq');
            $table->string('number', 20)->unique();          // P-2026-001
            $table->string('status', 16)->default('draft');  // draft / sent / accepted / rejected
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->date('issue_date');
            $table->date('valid_until');
            $table->string('subject')->nullable();
            $table->unsignedInteger('discount_bp')->default(0);
            $table->bigInteger('subtotal_cents')->default(0);
            $table->bigInteger('discount_cents')->default(0);
            $table->bigInteger('total_cents')->default(0);
            $table->text('note')->nullable();               // opomba na ponudbi
            $table->text('terms')->nullable();              // pogoji na ponudbi
            $table->text('internal_note')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['year', 'seq']);
        });

        Schema::create('quote_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->foreignId('price_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->string('unit', 32);
            $table->bigInteger('unit_price_cents');
            $table->bigInteger('quantity_milli');
            $table->unsignedInteger('discount_bp')->default(0);
            $table->bigInteger('amount_cents');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_lines');
        Schema::dropIfExists('quotes');
    }
};
