<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_controls', function (Blueprint $table) {
            $table->id();
            $table->enum('control_type', ['AUTO', 'MANUAL'])->default('AUTO');
            $table->enum('manual_mode', ['EXHAUST', 'RECIRCULATE', 'HOLD'])->default('HOLD');
            $table->timestamps();
        });

        // Langsung isi baris kontrol default id = 1
        DB::table('device_controls')->insert([
            'id'           => 1,
            'control_type' => 'AUTO',
            'manual_mode'  => 'HOLD',
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('device_controls');
    }
};
