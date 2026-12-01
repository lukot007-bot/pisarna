<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rezultati preizkusa skeniranja UPN QR z bančnimi aplikacijami.
        Schema::create('qr_tests', function (Blueprint $table) {
            $table->id();
            $table->string('bank');
            $table->date('tested_on');
            $table->boolean('success');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_tests');
    }
};
