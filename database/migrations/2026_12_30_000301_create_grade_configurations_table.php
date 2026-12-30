<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grade_configurations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('practicum_class_id')->constrained('practicum_classes')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('version');
            $table->boolean('is_active')->default(false);
            $table->decimal('total_weight', 6, 2)->default(0);
            $table->timestamps();

            $table->unique(['practicum_class_id', 'version']);
            $table->index(['practicum_class_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_configurations');
    }
};
