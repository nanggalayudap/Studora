<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adjustment_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('practicum_class_id')->constrained('practicum_classes')->cascadeOnDelete();
            $table->foreignId('grade_configuration_id')->nullable()->constrained('grade_configurations')->nullOnDelete();
            $table->string('method', 20);
            $table->decimal('parameter_value', 6, 2);
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('simulation');
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['practicum_class_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adjustment_runs');
    }
};
