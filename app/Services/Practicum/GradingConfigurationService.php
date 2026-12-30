<?php

namespace App\Services\Practicum;

use App\Models\ActivityLog;
use App\Models\AdjustmentRun;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Enrollment;
use App\Models\FinalGrade;
use App\Models\GradeConfiguration;
use App\Models\GradeScale;
use App\Models\GradeWeight;
use App\Models\PracticumClass;
use App\Services\Academic\GpaCalculatorService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GradingConfigurationService
{
    public function __construct(
        private readonly GpaCalculatorService $gpaCalculator,
    ) {}

    public function activeConfiguration(PracticumClass $class): ?GradeConfiguration
    {
        return GradeConfiguration::query()
            ->where('practicum_class_id', $class->id)
            ->where('is_active', true)
            ->with('weights.assessment')
            ->first();
    }

    /**
     * Save a new versioned weight configuration without mutating previous versions or old snapshots.
     *
     * @param  array<int|string, float|int|string>  $weightsByAssessmentId
     *
     * @throws ValidationException
     */
    public function createConfigurationVersion(
        PracticumClass $class,
        string $name,
        array $weightsByAssessmentId,
    ): GradeConfiguration {
        $eligibleAssessments = Assessment::query()
            ->where('practicum_class_id', $class->id)
            ->where('status', 'active')
            ->where('included_in_final', true)
            ->get()
            ->keyBy('id');

        if ($eligibleAssessments->isEmpty()) {
            throw ValidationException::withMessages([
                'weights' => 'Belum ada komponen assessment aktif yang ditandai ikut nilai akhir.',
            ]);
        }

        $cleanWeights = [];
        $totalWeight = 0.0;

        foreach ($eligibleAssessments as $assessmentId => $assessment) {
            $raw = $weightsByAssessmentId[$assessmentId] ?? 0;
            $weight = is_numeric($raw) ? round((float) $raw, 2) : 0.0;

            if ($weight < 0 || $weight > 100) {
                throw ValidationException::withMessages([
                    "weights.{$assessmentId}" => "Bobot {$assessment->name} harus antara 0% dan 100%.",
                ]);
            }

            if ($weight > 0) {
                $cleanWeights[$assessmentId] = $weight;
                $totalWeight += $weight;
            }
        }

        $totalWeight = round($totalWeight, 2);

        if ($cleanWeights === []) {
            throw ValidationException::withMessages([
                'weights' => 'Minimal satu komponen penilaian harus memiliki bobot lebih dari 0%.',
            ]);
        }

        return DB::transaction(function () use ($class, $name, $cleanWeights, $totalWeight): GradeConfiguration {
            GradeConfiguration::query()
                ->where('practicum_class_id', $class->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $nextVersion = ((int) GradeConfiguration::query()
                ->where('practicum_class_id', $class->id)
                ->max('version')) + 1;

            $config = GradeConfiguration::query()->create([
                'practicum_class_id' => $class->id,
                'name' => trim($name),
                'version' => $nextVersion,
                'is_active' => true,
                'total_weight' => $totalWeight,
            ]);

            foreach ($cleanWeights as $assessmentId => $weight) {
                GradeWeight::query()->create([
                    'grade_configuration_id' => $config->id,
                    'assessment_id' => $assessmentId,
                    'weight' => $weight,
                ]);
            }

            ActivityLog::record(
                action: 'grade_configuration.created',
                description: "Konfigurasi bobot \"{$config->name}\" (v{$config->version}, total {$totalWeight}%) disimpan untuk {$class->name}.",
                entityType: 'grade_configuration',
                entityId: $config->id,
            );

            return $config->load('weights.assessment');
        });
    }

    public function activateConfiguration(GradeConfiguration $configuration): void
    {
        DB::transaction(function () use ($configuration): void {
            GradeConfiguration::query()
                ->where('practicum_class_id', $configuration->practicum_class_id)
                ->where('id', '!=', $configuration->id)
                ->update(['is_active' => false]);

            $configuration->update(['is_active' => true]);

            ActivityLog::record(
                action: 'grade_configuration.activated',
                description: "Konfigurasi bobot \"{$configuration->name}\" (v{$configuration->version}) diaktifkan.",
                entityType: 'grade_configuration',
                entityId: $configuration->id,
            );
        });
    }

    /**
     * Compute deterministic final scores for every active enrollment in a class under a configuration.
     *
     * @return array{
     *     configuration: ?GradeConfiguration,
     *     is_weight_valid: bool,
     *     can_finalize: bool,
     *     incomplete_count: int,
     *     applied_adjustment: ?AdjustmentRun,
     *     rows: Collection<int, array{
     *         enrollment: Enrollment,
     *         raw_score: ?float,
     *         finalized_grade: ?FinalGrade,
     *         adjusted_score: ?float,
     *         is_complete: bool,
     *         missing_components: array<int, string>
     *     }>
     * }
     */
    public function computeClassGrades(PracticumClass $class, ?GradeConfiguration $configuration = null): array
    {
        $config = $configuration
            ? $configuration->loadMissing('weights.assessment')
            : $this->activeConfiguration($class);

        $enrollments = Enrollment::query()
            ->where('practicum_class_id', $class->id)
            ->where('status', 'active')
            ->with('practicant')
            ->get()
            ->sortBy(fn (Enrollment $e): string => $e->practicant->nim)
            ->values();

        $requiredAssessments = Assessment::query()
            ->where('practicum_class_id', $class->id)
            ->where('status', 'active')
            ->where('is_required', true)
            ->get();

        $scoresByEnrollment = AssessmentScore::query()
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->get()
            ->groupBy('enrollment_id')
            ->map(fn (Collection $items): Collection => $items->keyBy('assessment_id'));

        $finalGradesByEnrollment = $config
            ? FinalGrade::query()
                ->where('grade_configuration_id', $config->id)
                ->get()
                ->keyBy('enrollment_id')
            : collect();

        $appliedAdjustment = AdjustmentRun::query()
            ->where('practicum_class_id', $class->id)
            ->where('status', 'applied')
            ->when($config, fn ($q) => $q->where(function ($sub) use ($config): void {
                $sub->where('grade_configuration_id', $config->id)->orWhereNull('grade_configuration_id');
            }))
            ->with('results')
            ->orderByDesc('applied_at')
            ->orderByDesc('id')
            ->first();

        $adjustedByEnrollment = $appliedAdjustment
            ? $appliedAdjustment->results->keyBy('enrollment_id')
            : collect();

        $isWeightValid = $config !== null && abs((float) $config->total_weight - 100.0) <= 0.01;
        $incompleteCount = 0;

        $rows = $enrollments->map(function (Enrollment $enrollment) use (
            $config,
            $requiredAssessments,
            $scoresByEnrollment,
            $finalGradesByEnrollment,
            $adjustedByEnrollment,
            &$incompleteCount,
        ): array {
            $enrollmentScores = $scoresByEnrollment->get($enrollment->id, collect());
            $missingComponents = [];
            $weightedSum = 0.0;
            $hasWeightedComponent = false;

            if ($config) {
                foreach ($config->weights as $weightRow) {
                    if ((float) $weightRow->weight <= 0 || ! $weightRow->assessment) {
                        continue;
                    }

                    $hasWeightedComponent = true;
                    $assessment = $weightRow->assessment;
                    $scoreModel = $enrollmentScores->get($assessment->id);

                    if (! $scoreModel || $scoreModel->score === null) {
                        $missingComponents[] = $assessment->name;

                        continue;
                    }

                    $maxScore = (float) $assessment->max_score;
                    $normalized = $maxScore > 0 && abs($maxScore - 100.0) > 0.0001
                        ? ((float) $scoreModel->score / $maxScore) * 100.0
                        : (float) $scoreModel->score;

                    $weightedSum += ($normalized * (float) $weightRow->weight) / 100.0;
                }
            }

            foreach ($requiredAssessments as $reqAssessment) {
                $scoreModel = $enrollmentScores->get($reqAssessment->id);

                if ((! $scoreModel || $scoreModel->score === null) && ! in_array($reqAssessment->name, $missingComponents, true)) {
                    $missingComponents[] = $reqAssessment->name;
                }
            }

            $isComplete = $hasWeightedComponent && $missingComponents === [];
            $rawScore = $isComplete ? round($weightedSum, 2) : null;

            if (! $isComplete) {
                $incompleteCount++;
            }

            $finalized = $finalGradesByEnrollment->get($enrollment->id);
            $adjusted = $adjustedByEnrollment->get($enrollment->id);

            return [
                'enrollment' => $enrollment,
                'raw_score' => $rawScore,
                'finalized_grade' => $finalized,
                'adjusted_score' => $adjusted ? (float) $adjusted->adjusted_score : null,
                'is_complete' => $isComplete,
                'missing_components' => $missingComponents,
            ];
        });

        $canFinalize = $isWeightValid && $enrollments->isNotEmpty() && $incompleteCount === 0;

        return [
            'configuration' => $config,
            'is_weight_valid' => $isWeightValid,
            'can_finalize' => $canFinalize,
            'incomplete_count' => $incompleteCount,
            'applied_adjustment' => $appliedAdjustment,
            'rows' => $rows,
        ];
    }

    /**
     * Finalize and snapshot final grades for a class using a validated 100% configuration.
     *
     * @throws ValidationException
     */
    public function finalizeGrades(
        PracticumClass $class,
        GradeConfiguration $configuration,
        ?GradeScale $scale = null,
    ): int {
        if ((int) $configuration->practicum_class_id !== (int) $class->id) {
            throw ValidationException::withMessages([
                'configuration' => 'Konfigurasi bobot bukan milik kelas yang dipilih.',
            ]);
        }

        if (abs((float) $configuration->total_weight - 100.0) > 0.01) {
            throw ValidationException::withMessages([
                'configuration' => "Total bobot konfigurasi harus 100% sebelum finalisasi (saat ini {$configuration->total_weight}%).",
            ]);
        }

        $computed = $this->computeClassGrades($class, $configuration);

        if ($computed['rows']->isEmpty()) {
            throw ValidationException::withMessages([
                'configuration' => 'Tidak ada praktikan aktif untuk difinalisasi.',
            ]);
        }

        if ($computed['incomplete_count'] > 0) {
            throw ValidationException::withMessages([
                'configuration' => "Masih terdapat {$computed['incomplete_count']} praktikan dengan nilai komponen wajib/berbobot yang belum lengkap.",
            ]);
        }

        $now = Carbon::now();
        $count = 0;

        DB::transaction(function () use ($computed, $configuration, $scale, $class, $now, &$count): void {
            foreach ($computed['rows'] as $row) {
                $rawScore = (float) $row['raw_score'];
                $letterGrade = null;

                if ($scale !== null) {
                    $resolved = $this->gpaCalculator->resolveFromScale($scale, $rawScore);
                    $letterGrade = $resolved['letter_grade'];
                }

                FinalGrade::query()->updateOrCreate(
                    [
                        'enrollment_id' => $row['enrollment']->id,
                        'grade_configuration_id' => $configuration->id,
                    ],
                    [
                        'raw_final_score' => $rawScore,
                        'letter_grade' => $letterGrade,
                        'finalized_at' => $now,
                    ],
                );

                $count++;
            }

            ActivityLog::record(
                action: 'final_grades.finalized',
                description: "Finalisasi nilai {$count} praktikan kelas \"{$class->name}\" dengan konfigurasi \"{$configuration->name}\" v{$configuration->version}.",
                entityType: 'grade_configuration',
                entityId: $configuration->id,
            );
        });

        return $count;
    }
}
