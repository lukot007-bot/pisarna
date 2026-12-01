<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('unit', 32);
            // NULL = prosta cena (vpiše se na računu).
            $table->bigInteger('price_cents')->nullable();
            $table->string('category', 64)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['name', 'unit']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_items');
    }
};
