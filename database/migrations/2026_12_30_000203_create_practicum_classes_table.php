<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practicum_classes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('practicum_subject_id')->constrained('practicum_subjects')->cascadeOnDelete();
            $table->string('name')->index();
            $table->string('schedule_text')->nullable();
            $table->string('room', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['practicum_subject_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practicum_classes');
    }
};
