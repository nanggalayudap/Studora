<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grade_weights', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('grade_configuration_id')->constrained('grade_configurations')->cascadeOnDelete();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->decimal('weight', 6, 2);
            $table->timestamps();

            $table->unique(['grade_configuration_id', 'assessment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_weights');
    }
};
