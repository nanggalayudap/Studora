<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('practicum_class_id')->constrained('practicum_classes')->cascadeOnDelete();
            $table->foreignId('module_id')->nullable()->constrained('modules')->nullOnDelete();
            $table->string('name');
            $table->string('assessment_type', 40)->index();
            $table->decimal('max_score', 6, 2)->default(100);
            $table->boolean('included_in_final')->default(true);
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status', 20)->default('active')->index();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['practicum_class_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};
