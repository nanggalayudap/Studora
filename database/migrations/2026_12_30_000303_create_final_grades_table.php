<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('final_grades', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('enrollment_id')->constrained('enrollments')->cascadeOnDelete();
            $table->foreignId('grade_configuration_id')->constrained('grade_configurations')->cascadeOnDelete();
            $table->decimal('raw_final_score', 6, 2);
            $table->string('letter_grade', 10)->nullable();
            $table->timestamp('finalized_at');
            $table->timestamps();

            $table->unique(['enrollment_id', 'grade_configuration_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('final_grades');
    }
};
