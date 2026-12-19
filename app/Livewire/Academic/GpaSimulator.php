<?php

namespace App\Livewire\Academic;

use App\Models\AppSetting;
use App\Models\GradeScale;
use App\Services\Academic\GpaCalculatorService;
use Illuminate\View\View;
use Livewire\Component;

class GpaSimulator extends Component
{
    public float $targetGpa = 3.50;

    /** @var array<int, array{name: string, credits: int, grade_point: float}> */
    public array $plannedCourses = [];

    public function mount(): void
    {
        $this->targetGpa = (float) AppSetting::getValue('academic_target_gpa', 3.50);

        $this->plannedCourses = [
            ['name' => 'Rencana MK 1', 'credits' => 3, 'grade_point' => 4.00],
            ['name' => 'Rencana MK 2', 'credits' => 3, 'grade_point' => 3.50],
            ['name' => 'Rencana MK 3', 'credits' => 3, 'grade_point' => 3.50],
        ];
    }

    public function addRow(): void
    {
        $nextIndex = count($this->plannedCourses) + 1;
        $this->plannedCourses[] = [
            'name' => "Rencana MK {$nextIndex}",
            'credits' => 3,
            'grade_point' => 3.50,
        ];
    }

    public function removeRow(int $index): void
    {
        if (count($this->plannedCourses) <= 1) {
            return;
        }

        unset($this->plannedCourses[$index]);
        $this->plannedCourses = array_values($this->plannedCourses);
    }

    public function render(GpaCalculatorService $gpaCalculator): View
    {
        $defaultScale = GradeScale::query()->with('items')->where('is_default', true)->first()
            ?? GradeScale::query()->with('items')->first();

        $gradeOptions = $defaultScale?->items ?? collect();
        $maxGradePoint = $gradeOptions->max('grade_point') ?? 4.00;

        $normalizedTarget = max(0.0, min((float) $maxGradePoint, (float) $this->targetGpa));

        $simulation = $gpaCalculator->simulateTargetGpa(
            targetGpa: $normalizedTarget,
            plannedCourses: $this->plannedCourses,
            maxGradePoint: (float) $maxGradePoint,
        );

        return view('livewire.academic.gpa-simulator', [
            'simulation' => $simulation,
            'gradeOptions' => $gradeOptions,
            'maxGradePoint' => (float) $maxGradePoint,
        ]);
    }
}
