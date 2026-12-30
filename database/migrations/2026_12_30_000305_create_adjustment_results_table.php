<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adjustment_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('adjustment_run_id')->constrained('adjustment_runs')->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained('enrollments')->cascadeOnDelete();
            $table->decimal('original_score', 6, 2);
            $table->decimal('adjusted_score', 6, 2);
            $table->timestamps();

            $table->unique(['adjustment_run_id', 'enrollment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adjustment_results');
    }
};
