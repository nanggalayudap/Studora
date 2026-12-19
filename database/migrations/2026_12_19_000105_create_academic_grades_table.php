<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('academic_grades', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->unique()->constrained('courses')->cascadeOnDelete();
            $table->foreignId('grade_scale_id')->nullable()->constrained('grade_scales')->nullOnDelete();
            $table->decimal('numeric_score', 5, 2)->nullable();
            $table->string('letter_grade', 10)->nullable();
            $table->decimal('grade_point', 4, 2)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('is_included_in_gpa')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_grades');
    }
};
