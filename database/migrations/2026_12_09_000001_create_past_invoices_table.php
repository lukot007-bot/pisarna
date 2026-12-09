<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pretekli računi, izdani pred Pisarno (uvoz iz Excelove evidence prihodkov).
 * Samo za pregled, pragove in knjigo izdanih računov – niso pravi računi v Pisarni.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('past_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 32)->unique();            // 1/2025
            $table->unsignedSmallInteger('year')->index();
            $table->unsignedInteger('seq');
            $table->date('issue_date')->index();
            $table->string('service_period', 64)->nullable();  // »16.12.2025 – 15.1.2026« ali »9.2.2026«
            $table->string('description')->nullable();
            $table->string('customer_name');
            $table->bigInteger('amount_cents');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('past_invoices');
    }
};
