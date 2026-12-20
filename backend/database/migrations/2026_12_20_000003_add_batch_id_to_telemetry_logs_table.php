<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('telemetry_logs', function (Blueprint $table) {
            $table->foreignId('batch_id')
                ->nullable()
                ->after('id')
                ->constrained('drying_batches')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('telemetry_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('batch_id');
        });
    }
};
