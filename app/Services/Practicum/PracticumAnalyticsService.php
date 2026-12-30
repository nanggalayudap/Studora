<?php

namespace App\Services\Practicum;

use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Enrollment;
use App\Models\Module;
use App\Models\PracticumClass;
use Illuminate\Support\Collection;

class PracticumAnalyticsService
{
    public function __construct(
        private readonly GradingConfigurationService $gradingService,
    ) {}

    /**
     * Compute deterministic class analytics, distributions, rankings, module/assessment stats, and peer class comparison.
     *
     * @return array{
     *     class_stats: array{
     *         count: int,
     *         mean: ?float,
     *         median: ?float,
     *         min: ?float,
     *         max: ?float,
     *         adjusted_mean: ?float,
     *         adjusted_median: ?float,
     *         adjusted_min: ?float,
     *         adjusted_max: ?float
     *     },
     *     distribution: array<string, int>,
     *     rankings: Collection<int, array{
     *         original_rank: ?int,
     *         adjusted_rank: ?int,
     *         enrollment: Enrollment,
     *         original_score: ?float,
     *         adjusted_score: ?float,
     *         is_complete: bool
     *     }>,
     *     assessment_stats: Collection<int, array{
     *         assessment: Assessment,
     *         filled_count: int,
     *         expected_count: int,
     *         mean: ?float,
     *         min: ?float,
     *         max: ?float
     *     }>,
     *     module_stats: Collection<int, array{
     *         module: Module,
     *         assessments_count: int,
     *         mean: ?float
     *     }>,
     *     lowest_module: ?array{module: Module, mean: ?float},
     *     highest_module: ?array{module: Module, mean: ?float},
     *     incomplete_practicants: Collection<int, array{
     *         enrollment: Enrollment,
     *         missing_components: array<int, string>
     *     }>,
     *     class_comparison: Collection<int, array{
     *         class: PracticumClass,
     *         practicants_count: int,
     *         mean: ?float,
     *         median: ?float,
     *         min: ?float,
     *         max: ?float
     *     }>
     * }
     */
    public function classAnalytics(
        PracticumClass $class,
        ?int $moduleIdFilter = null,
        ?string $assessmentTypeFilter = null,
    ): array {
        $computed = $this->gradingService->computeClassGrades($class);
        $enrollments = Enrollment::query()
            ->where('practicum_class_id', $class->id)
            ->where('status', 'active')
            ->with('practicant')
            ->get()
            ->sortBy(fn (Enrollment $e): string => $e->practicant->nim)
            ->values();

        $activeAssessments = Assessment::query()
            ->where('practicum_class_id', $class->id)
            ->where('status', 'active')
            ->when($moduleIdFilter !== null, fn ($q) => $q->where('module_id', $moduleIdFilter))
            ->when($assessmentTypeFilter !== null && $assessmentTypeFilter !== '', fn ($q) => $q->where('assessment_type', $assessmentTypeFilter))
            ->with('module')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $allScores = AssessmentScore::query()
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->whereIn('assessment_id', $activeAssessments->pluck('id'))
            ->whereNotNull('score')
            ->get();

        $scoresByAssessment = $allScores->groupBy('assessment_id');

        $assessmentStats = $activeAssessments->map(function (Assessment $assessment) use ($scoresByAssessment, $enrollments): array {
            $values = $scoresByAssessment->get($assessment->id, collect())
                ->pluck('score')
                ->map(fn ($v): float => (float) $v)
                ->values();

            return [
                'assessment' => $assessment,
                'filled_count' => $values->count(),
                'expected_count' => $enrollments->count(),
                'mean' => $values->isNotEmpty() ? round($values->avg(), 2) : null,
                'min' => $values->isNotEmpty() ? round((float) $values->min(), 2) : null,
                'max' => $values->isNotEmpty() ? round((float) $values->max(), 2) : null,
            ];
        });

        $modules = Module::query()
            ->where('practicum_class_id', $class->id)
            ->when($moduleIdFilter !== null, fn ($q) => $q->where('id', $moduleIdFilter))
            ->orderBy('sort_order')
            ->orderBy('module_number')
            ->get();

        $moduleStats = $modules->map(function (Module $module) use ($assessmentStats): array {
            $matching = $assessmentStats->filter(fn (array $row): bool => $row['assessment']->module_id === $module->id && $row['mean'] !== null);

            return [
                'module' => $module,
                'assessments_count' => $matching->count(),
                'mean' => $matching->isNotEmpty() ? round((float) $matching->avg('mean'), 2) : null,
            ];
        });

        $modulesWithScores = $moduleStats->filter(fn (array $m): bool => $m['mean'] !== null);
        $lowestModule = $modulesWithScores->sortBy('mean')->first();
        $highestModule = $modulesWithScores->sortByDesc('mean')->first();

        $baseRows = $computed['rows']->map(function (array $row): array {
            $original = $row['finalized_grade']
                ? (float) $row['finalized_grade']->raw_final_score
                : $row['raw_score'];

            return [
                'enrollment' => $row['enrollment'],
                'original_score' => $original,
                'adjusted_score' => $row['adjusted_score'],
                'is_complete' => $row['is_complete'],
                'missing_components' => $row['missing_components'],
            ];
        });

        $originalScores = $baseRows->pluck('original_score')->filter(fn ($v): bool => $v !== null)->map(fn ($v): float => (float) $v)->values();
        $adjustedScores = $baseRows->pluck('adjusted_score')->filter(fn ($v): bool => $v !== null)->map(fn ($v): float => (float) $v)->values();

        $originalRankMap = $this->assignDenseCompetitionRanks($baseRows, 'original_score');
        $adjustedRankMap = $this->assignDenseCompetitionRanks($baseRows, 'adjusted_score');

        $rankings = $baseRows
            ->map(function (array $row) use ($originalRankMap, $adjustedRankMap): array {
                $eid = $row['enrollment']->id;

                return [
                    'original_rank' => $originalRankMap[$eid] ?? null,
                    'adjusted_rank' => $adjustedRankMap[$eid] ?? null,
                    'enrollment' => $row['enrollment'],
                    'original_score' => $row['original_score'],
                    'adjusted_score' => $row['adjusted_score'],
                    'is_complete' => $row['is_complete'],
                ];
            })
            ->sortBy(fn (array $r): int => $r['original_rank'] ?? PHP_INT_MAX)
            ->values();

        $incompletePracticants = $baseRows
            ->filter(fn (array $r): bool => ! $r['is_complete'])
            ->map(fn (array $r): array => [
                'enrollment' => $r['enrollment'],
                'missing_components' => $r['missing_components'],
            ])
            ->values();

        $peerClasses = PracticumClass::query()
            ->where('practicum_subject_id', $class->practicum_subject_id)
            ->orderBy('name')
            ->get();

        $classComparison = $peerClasses->map(function (PracticumClass $peer): array {
            $peerComputed = $this->gradingService->computeClassGrades($peer);
            $scores = $peerComputed['rows']
                ->map(fn (array $r): ?float => $r['finalized_grade'] ? (float) $r['finalized_grade']->raw_final_score : $r['raw_score'])
                ->filter(fn ($v): bool => $v !== null)
                ->map(fn ($v): float => (float) $v)
                ->values();

            return [
                'class' => $peer,
                'practicants_count' => $peerComputed['rows']->count(),
                'mean' => $scores->isNotEmpty() ? round($scores->avg(), 2) : null,
                'median' => $this->median($scores),
                'min' => $scores->isNotEmpty() ? round((float) $scores->min(), 2) : null,
                'max' => $scores->isNotEmpty() ? round((float) $scores->max(), 2) : null,
            ];
        });

        return [
            'class_stats' => [
                'count' => $originalScores->count(),
                'mean' => $originalScores->isNotEmpty() ? round($originalScores->avg(), 2) : null,
                'median' => $this->median($originalScores),
                'min' => $originalScores->isNotEmpty() ? round((float) $originalScores->min(), 2) : null,
                'max' => $originalScores->isNotEmpty() ? round((float) $originalScores->max(), 2) : null,
                'adjusted_mean' => $adjustedScores->isNotEmpty() ? round($adjustedScores->avg(), 2) : null,
                'adjusted_median' => $this->median($adjustedScores),
                'adjusted_min' => $adjustedScores->isNotEmpty() ? round((float) $adjustedScores->min(), 2) : null,
                'adjusted_max' => $adjustedScores->isNotEmpty() ? round((float) $adjustedScores->max(), 2) : null,
            ],
            'distribution' => $this->scoreDistribution($originalScores),
            'rankings' => $rankings,
            'assessment_stats' => $assessmentStats,
            'module_stats' => $moduleStats,
            'lowest_module' => $lowestModule ? ['module' => $lowestModule['module'], 'mean' => $lowestModule['mean']] : null,
            'highest_module' => $highestModule ? ['module' => $highestModule['module'], 'mean' => $highestModule['mean']] : null,
            'incomplete_practicants' => $incompletePracticants,
            'class_comparison' => $classComparison,
        ];
    }

    /**
     * @param  Collection<int, float>  $values
     */
    public function median(Collection $values): ?float
    {
        if ($values->isEmpty()) {
            return null;
        }

        $sorted = $values->sort()->values();
        $count = $sorted->count();
        $mid = intdiv($count, 2);

        if ($count % 2 === 1) {
            return round((float) $sorted->get($mid), 2);
        }

        return round(((float) $sorted->get($mid - 1) + (float) $sorted->get($mid)) / 2.0, 2);
    }

    /**
     * @param  Collection<int, float>  $scores
     * @return array<string, int>
     */
    private function scoreDistribution(Collection $scores): array
    {
        $buckets = [
            '0–39' => 0,
            '40–54' => 0,
            '55–64' => 0,
            '65–74' => 0,
            '75–84' => 0,
            '85–100' => 0,
        ];

        foreach ($scores as $score) {
            if ($score < 40) {
                $buckets['0–39']++;
            } elseif ($score < 55) {
                $buckets['40–54']++;
            } elseif ($score < 65) {
                $buckets['55–64']++;
            } elseif ($score < 75) {
                $buckets['65–74']++;
            } elseif ($score < 85) {
                $buckets['75–84']++;
            } else {
                $buckets['85–100']++;
            }
        }

        return $buckets;
    }

    /**
     * Standard competition ranking (1, 1, 3) descending by score.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<int, int>
     */
    private function assignDenseCompetitionRanks(Collection $rows, string $field): array
    {
        $scored = $rows
            ->filter(fn (array $r): bool => $r[$field] !== null)
            ->sortByDesc(fn (array $r): float => (float) $r[$field])
            ->values();

        $ranks = [];
        $prevScore = null;
        $currentRank = 0;

        foreach ($scored as $idx => $row) {
            $score = (float) $row[$field];

            if ($prevScore === null || abs($score - $prevScore) > 0.0001) {
                $currentRank = $idx + 1;
                $prevScore = $score;
            }

            $ranks[$row['enrollment']->id] = $currentRank;
        }

        return $ranks;
    }
}
