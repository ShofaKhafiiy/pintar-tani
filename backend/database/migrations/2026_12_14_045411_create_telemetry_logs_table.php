<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telemetry_logs', function (Blueprint $table) {
            $table->id();
            $table->decimal('suhu_in', 5, 2);
            $table->decimal('rh_in', 5, 2);
            $table->decimal('suhu_out', 5, 2);
            $table->decimal('rh_out', 5, 2);
            $table->decimal('delta_rh', 5, 2);
            $table->integer('ldr_value');
            $table->enum('status_cahaya', ['TERANG', 'GELAP']);
            $table->decimal('berat_gram', 7, 2)->default(0.00);
            $table->enum('mode_aktuator', ['EXHAUST', 'RECIRCULATE', 'HOLD']);
            $table->enum('sumber_keputusan', ['AI_RF', 'MANUAL_WEB', 'SIMULATOR'])->default('AI_RF');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telemetry_logs');
    }
};
