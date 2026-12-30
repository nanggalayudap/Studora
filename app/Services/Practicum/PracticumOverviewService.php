<?php

namespace App\Services\Practicum;

use App\Models\AssessmentScore;
use App\Models\PracticumClass;
use App\Models\PracticumPeriod;
use Illuminate\Support\Collection;

class PracticumOverviewService
{
    /**
     * Build overview statistics for active practicum periods and managed classes.
     *
     * @return array{
     *     active_periods_count: int,
     *     managed_classes_count: int,
     *     total_active_practicants: int,
     *     total_incomplete_cells: int,
     *     classes_with_incomplete_count: int,
     *     class_summaries: Collection<int, array{
     *         class: PracticumClass,
     *         active_enrollments: int,
     *         active_assessments: int,
     *         filled_cells: int,
     *         expected_cells: int,
     *         incomplete_cells: int
     *     }>
     * }
     */
    public function summary(): array
    {
        $activePeriodsCount = PracticumPeriod::query()->where('status', 'active')->count();

        $classes = PracticumClass::query()
            ->whereHas('subject.period', fn ($q) => $q->where('status', 'active'))
            ->with([
                'subject.period',
                'enrollments' => fn ($q) => $q->where('status', 'active'),
                'assessments' => fn ($q) => $q->where('status', 'active'),
            ])
            ->orderBy('name')
            ->get();

        $classIds = $classes->pluck('id');
        $filledCountsByClass = [];

        if ($classIds->isNotEmpty()) {
            $scores = AssessmentScore::query()
                ->whereNotNull('score')
                ->whereHas('enrollment', fn ($q) => $q->where('status', 'active')->whereIn('practicum_class_id', $classIds))
                ->whereHas('assessment', fn ($q) => $q->where('status', 'active'))
                ->with('enrollment:id,practicum_class_id')
                ->get();

            foreach ($scores as $score) {
                $cid = $score->enrollment->practicum_class_id;
                $filledCountsByClass[$cid] = ($filledCountsByClass[$cid] ?? 0) + 1;
            }
        }

        $totalIncomplete = 0;
        $classesWithIncomplete = 0;
        $uniquePracticantIds = [];

        $classSummaries = $classes->map(function (PracticumClass $class) use ($filledCountsByClass, &$totalIncomplete, &$classesWithIncomplete, &$uniquePracticantIds): array {
            $activeEnrollments = $class->enrollments->count();
            $activeAssessments = $class->assessments->count();
            $expectedCells = $activeEnrollments * $activeAssessments;
            $filledCells = min($expectedCells, (int) ($filledCountsByClass[$class->id] ?? 0));
            $incompleteCells = max(0, $expectedCells - $filledCells);

            foreach ($class->enrollments as $enrollment) {
                $uniquePracticantIds[$enrollment->practicant_id] = true;
            }

            if ($incompleteCells > 0) {
                $totalIncomplete += $incompleteCells;
                $classesWithIncomplete++;
            }

            return [
                'class' => $class,
                'active_enrollments' => $activeEnrollments,
                'active_assessments' => $activeAssessments,
                'filled_cells' => $filledCells,
                'expected_cells' => $expectedCells,
                'incomplete_cells' => $incompleteCells,
            ];
        });

        return [
            'active_periods_count' => $activePeriodsCount,
            'managed_classes_count' => $classes->count(),
            'total_active_practicants' => count($uniquePracticantIds),
            'total_incomplete_cells' => $totalIncomplete,
            'classes_with_incomplete_count' => $classesWithIncomplete,
            'class_summaries' => $classSummaries,
        ];
    }
}
