<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Računi se ne pošiljajo iz Pisarne (lastnik jih izvozi in pošlje sam). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('invoice_emails');
    }

    public function down(): void
    {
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
    }
};
