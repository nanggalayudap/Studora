<?php

namespace App\Services\Practicum;

use App\Models\ActivityLog;
use App\Models\AdjustmentResult;
use App\Models\AdjustmentRun;
use App\Models\GradeConfiguration;
use App\Models\PracticumClass;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GradeAdjustmentService
{
    public function __construct(
        private readonly GradingConfigurationService $gradingService,
    ) {}

    /**
     * Deterministic grade adjustment calculation bounded within [0, 100].
     */
    public function calculateAdjustedScore(float $originalScore, string $method, float $parameter): float
    {
        $clampedOriginal = min(100.0, max(0.0, $originalScore));
        $clampedParam = min(100.0, max(0.0, $parameter));

        $adjusted = match ($method) {
            'fixed' => min(100.0, $clampedOriginal + $clampedParam),
            'proportional' => min(100.0, $clampedOriginal + ($clampedParam * (1.0 - ($clampedOriginal / 100.0)))),
            default => throw new \InvalidArgumentException("Unsupported adjustment method: {$method}"),
        };

        return round(max(0.0, $adjusted), 2);
    }

    /**
     * Simulate a grade adjustment run without overwriting original scores.
     *
     * @throws ValidationException
     */
    public function createSimulation(
        PracticumClass $class,
        ?GradeConfiguration $configuration,
        string $method,
        float $parameter,
        ?string $reason = null,
    ): AdjustmentRun {
        if (! in_array($method, ['fixed', 'proportional'], true)) {
            throw ValidationException::withMessages([
                'method' => 'Metode penyesuaian harus Fixed atau Proportional.',
            ]);
        }

        if ($parameter < 0 || $parameter > 100) {
            throw ValidationException::withMessages([
                'parameter_value' => 'Parameter penyesuaian harus bernilai antara 0 dan 100.',
            ]);
        }

        $computed = $this->gradingService->computeClassGrades($class, $configuration);
        $activeConfig = $computed['configuration'];

        if (! $activeConfig) {
            throw ValidationException::withMessages([
                'configuration' => 'Konfigurasi bobot kelas belum tersedia.',
            ]);
        }

        $eligibleRows = $computed['rows']->filter(function (array $row): bool {
            return $row['finalized_grade'] !== null || $row['raw_score'] !== null;
        })->values();

        if ($eligibleRows->isEmpty()) {
            throw ValidationException::withMessages([
                'configuration' => 'Belum ada nilai akhir (final atau lengkap) yang dapat disimulasikan.',
            ]);
        }

        return DB::transaction(function () use ($class, $activeConfig, $method, $parameter, $reason, $eligibleRows): AdjustmentRun {
            $run = AdjustmentRun::query()->create([
                'practicum_class_id' => $class->id,
                'grade_configuration_id' => $activeConfig->id,
                'method' => $method,
                'parameter_value' => round($parameter, 2),
                'reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
                'status' => 'simulation',
            ]);

            foreach ($eligibleRows as $row) {
                $originalScore = $row['finalized_grade']
                    ? (float) $row['finalized_grade']->raw_final_score
                    : (float) $row['raw_score'];

                $adjustedScore = $this->calculateAdjustedScore($originalScore, $method, $parameter);

                AdjustmentResult::query()->create([
                    'adjustment_run_id' => $run->id,
                    'enrollment_id' => $row['enrollment']->id,
                    'original_score' => round($originalScore, 2),
                    'adjusted_score' => $adjustedScore,
                ]);
            }

            ActivityLog::record(
                action: 'grade_adjustment.simulated',
                description: "Simulasi katrol ({$run->methodLabel()}, parameter {$run->parameter_value}) dibuat untuk kelas \"{$class->name}\".",
                entityType: 'adjustment_run',
                entityId: $run->id,
            );

            return $run->load('results.enrollment.practicant');
        });
    }

    /**
     * Confirm and mark an adjustment simulation run as applied while preserving original scores.
     */
    public function applyRun(AdjustmentRun $run): AdjustmentRun
    {
        if ($run->status === 'applied') {
            return $run;
        }

        DB::transaction(function () use ($run): void {
            $run->update([
                'status' => 'applied',
                'applied_at' => Carbon::now(),
            ]);

            ActivityLog::record(
                action: 'grade_adjustment.applied',
                description: "Penyesuaian nilai katrol ({$run->methodLabel()}, parameter {$run->parameter_value}) diterapkan pada kelas \"{$run->practicumClass->name}\".",
                entityType: 'adjustment_run',
                entityId: $run->id,
            );
        });

        return $run->fresh(['results.enrollment.practicant', 'practicumClass']);
    }
}
