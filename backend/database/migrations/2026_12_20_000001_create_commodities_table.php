<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commodities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->float('target_rh')->default(12.0); // target kelembapan akhir (%)
            $table->float('max_temp')->default(55.0); // suhu maksimal (°C)
            $table->float('target_shrinkage_pct')->default(75.0); // estimasi susut bobot (%)
            $table->string('default_prep_method')->nullable(); // Utuh / Iris / Belah
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commodities');
    }
};
