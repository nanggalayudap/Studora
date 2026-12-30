<?php

namespace App\Services\Practicum;

use App\Models\ActivityLog;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Enrollment;
use App\Models\GradeChangeLog;
use App\Models\PracticumClass;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScoreEntryService
{
    /**
     * Save a batch of assessment scores for a practicum class inside a DB transaction.
     * Empty strings / null stay null and are never silently converted to 0.
     *
     * @param  array<int|string, array<int|string, mixed>>  $matrix  [enrollment_id][assessment_id] => score
     * @return array{saved_cells: int, logged_changes: int}
     *
     * @throws ValidationException
     */
    public function saveClassScores(PracticumClass $class, array $matrix, ?string $reason = null): array
    {
        $validEnrollments = Enrollment::query()
            ->where('practicum_class_id', $class->id)
            ->with('practicant:id,nim,full_name')
            ->get()
            ->keyBy('id');

        $validAssessments = Assessment::query()
            ->where('practicum_class_id', $class->id)
            ->get()
            ->keyBy('id');

        $errors = [];
        $normalizedEntries = [];

        foreach ($matrix as $enrollmentId => $assessmentMap) {
            $enrollmentIdInt = (int) $enrollmentId;

            if (! $validEnrollments->has($enrollmentIdInt) || ! is_array($assessmentMap)) {
                continue;
            }

            $enrollment = $validEnrollments->get($enrollmentIdInt);

            foreach ($assessmentMap as $assessmentId => $rawValue) {
                $assessmentIdInt = (int) $assessmentId;

                if (! $validAssessments->has($assessmentIdInt)) {
                    continue;
                }

                $assessment = $validAssessments->get($assessmentIdInt);
                $trimmed = $rawValue === null ? '' : trim((string) $rawValue);

                if ($trimmed === '') {
                    $parsedScore = null;
                } elseif (! is_numeric($trimmed)) {
                    $errors["scores.{$enrollmentIdInt}.{$assessmentIdInt}"] = "Nilai {$enrollment->practicant->full_name} pada {$assessment->name} harus berupa angka.";

                    continue;
                } else {
                    $parsedScore = round((float) $trimmed, 2);

                    if ($parsedScore < 0 || $parsedScore > (float) $assessment->max_score) {
                        $errors["scores.{$enrollmentIdInt}.{$assessmentIdInt}"] = "Nilai {$enrollment->practicant->full_name} pada {$assessment->name} harus antara 0 dan {$assessment->max_score}.";

                        continue;
                    }
                }

                $normalizedEntries[] = [
                    'enrollment_id' => $enrollmentIdInt,
                    'assessment_id' => $assessmentIdInt,
                    'score' => $parsedScore,
                ];
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $savedCells = 0;
        $loggedChanges = 0;
        $cleanReason = $reason !== null && trim($reason) !== '' ? trim($reason) : null;
        $now = Carbon::now();

        DB::transaction(function () use ($normalizedEntries, $class, $cleanReason, $now, &$savedCells, &$loggedChanges): void {
            foreach ($normalizedEntries as $entry) {
                $existing = AssessmentScore::query()
                    ->where('enrollment_id', $entry['enrollment_id'])
                    ->where('assessment_id', $entry['assessment_id'])
                    ->first();

                $oldScore = $existing?->score;
                $newScore = $entry['score'];

                if ($existing === null && $newScore === null) {
                    continue;
                }

                $hasChanged = $this->scoresDiffer($oldScore, $newScore);

                if (! $hasChanged) {
                    continue;
                }

                $record = AssessmentScore::query()->updateOrCreate(
                    [
                        'enrollment_id' => $entry['enrollment_id'],
                        'assessment_id' => $entry['assessment_id'],
                    ],
                    [
                        'score' => $newScore,
                        'entered_at' => $newScore !== null ? $now : null,
                    ],
                );

                GradeChangeLog::query()->create([
                    'assessment_score_id' => $record->id,
                    'old_score' => $oldScore,
                    'new_score' => $newScore,
                    'reason' => $cleanReason,
                    'changed_at' => $now,
                ]);

                $savedCells++;
                $loggedChanges++;
            }

            if ($savedCells > 0) {
                ActivityLog::record(
                    action: 'practicum_scores.saved',
                    description: "{$savedCells} perubahan nilai praktikum pada kelas \"{$class->name}\" disimpan.",
                    entityType: 'practicum_class',
                    entityId: $class->id,
                );
            }
        });

        return [
            'saved_cells' => $savedCells,
            'logged_changes' => $loggedChanges,
        ];
    }

    /**
     * Parse manual multi-row practicant entries (one per line: NIM, Full Name or tab/semicolon separated).
     *
     * @return array{rows: array<int, array{nim: string, full_name: string}>, errors: array<int, string>}
     */
    public function parseBulkPracticants(string $rawText): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $rawText) ?: [];
        $rows = [];
        $errors = [];
        $seenNims = [];

        foreach ($lines as $idx => $line) {
            $lineNum = $idx + 1;
            $trimmed = trim($line);

            if ($trimmed === '') {
                continue;
            }

            $parts = preg_split('/[\t,;]+/', $trimmed, 2);

            if (! $parts || count($parts) < 2) {
                $errors[] = "Baris {$lineNum}: format harus 'NIM, Nama Lengkap' atau dipisah tab.";

                continue;
            }

            $nim = strtoupper(trim($parts[0]));
            $fullName = trim($parts[1]);

            if ($nim === '' || strlen($nim) > 40 || ! preg_match('/^[A-Za-z0-9.\-_\/]+$/', $nim)) {
                $errors[] = "Baris {$lineNum}: NIM \"{$nim}\" tidak valid.";

                continue;
            }

            if ($fullName === '' || mb_strlen($fullName) < 2) {
                $errors[] = "Baris {$lineNum}: Nama lengkap untuk NIM {$nim} tidak valid.";

                continue;
            }

            if (isset($seenNims[$nim])) {
                $errors[] = "Baris {$lineNum}: NIM {$nim} duplikat dalam input massal.";

                continue;
            }

            $seenNims[$nim] = true;
            $rows[] = [
                'nim' => $nim,
                'full_name' => $fullName,
            ];
        }

        return [
            'rows' => $rows,
            'errors' => $errors,
        ];
    }

    private function scoresDiffer(?float $oldScore, ?float $newScore): bool
    {
        if ($oldScore === null && $newScore === null) {
            return false;
        }

        if ($oldScore === null || $newScore === null) {
            return true;
        }

        return abs($oldScore - $newScore) > 0.0001;
    }
}
