<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drying_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commodity_id')->constrained('commodities')->cascadeOnDelete();
            $table->string('batch_code')->unique(); // contoh: BATCH-20261219-01
            $table->string('prep_method')->nullable(); // Utuh / Belah / Iris
            $table->decimal('initial_weight', 8, 2);
            $table->decimal('final_weight', 8, 2)->nullable();
            $table->decimal('target_weight', 8, 2)->nullable();
            $table->enum('status', ['active', 'completed'])->default('active');
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->integer('rating')->nullable(); // 1-5 opsional
            $table->text('quality_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drying_batches');
    }
};
