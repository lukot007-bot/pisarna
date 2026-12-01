<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('postal_code', 16)->nullable();
            $table->string('city')->nullable();
            $table->string('country', 2)->default('SI');
            // Davčna številka brez predpone "SI".
            $table->string('tax_number', 32)->nullable()->index();
            $table->boolean('is_vat_payer')->default(false);
            $table->boolean('is_natural_person')->default(false);
            $table->string('email')->nullable();
            $table->unsignedSmallInteger('payment_days')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
