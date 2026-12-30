<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practicum_subjects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('practicum_period_id')->constrained('practicum_periods')->cascadeOnDelete();
            $table->string('code', 30)->nullable()->index();
            $table->string('name')->index();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['practicum_period_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practicum_subjects');
    }
};
