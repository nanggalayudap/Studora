<?php

namespace App\Livewire\Practicum;

use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Enrollment;
use App\Models\Module;
use App\Models\PracticumClass;
use App\Services\Practicum\ScoreEntryService;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;

class ScoreMatrix extends Component
{
    public int $classId;

    public string $search = '';

    public string $completionFilter = 'all';

    public ?int $moduleFilter = null;

    public string $changeReason = '';

    /** @var array<int, array<int, string>> */
    public array $scores = [];

    /** @var array<int, array<int, string>> */
    public array $originalScores = [];

    public ?string $statusMessage = null;

    public function mount(int $classId): void
    {
        $this->classId = $classId;
        $this->loadMatrix();
    }

    public function loadMatrix(): void
    {
        $enrollments = Enrollment::query()
            ->where('practicum_class_id', $this->classId)
            ->pluck('id');

        $assessments = Assessment::query()
            ->where('practicum_class_id', $this->classId)
            ->pluck('id');

        $existingScores = AssessmentScore::query()
            ->whereIn('enrollment_id', $enrollments)
            ->whereIn('assessment_id', $assessments)
            ->get()
            ->groupBy('enrollment_id');

        $matrix = [];

        foreach ($enrollments as $enrollmentId) {
            $byAssessment = $existingScores->get($enrollmentId, collect())->keyBy('assessment_id');
            $matrix[$enrollmentId] = [];

            foreach ($assessments as $assessmentId) {
                $record = $byAssessment->get($assessmentId);
                $matrix[$enrollmentId][$assessmentId] = $record && $record->score !== null
                    ? $this->formatNumericInput((float) $record->score)
                    : '';
            }
        }

        $this->scores = $matrix;
        $this->originalScores = $matrix;
    }

    public function saveScores(ScoreEntryService $scoreService): void
    {
        $this->resetErrorBag();
        $this->statusMessage = null;

        $class = PracticumClass::query()->findOrFail($this->classId);

        try {
            $result = $scoreService->saveClassScores($class, $this->scores, $this->changeReason);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($key, $messages[0]);
            }

            return;
        }

        $this->changeReason = '';
        $this->loadMatrix();

        $this->statusMessage = $result['saved_cells'] > 0
            ? "{$result['saved_cells']} nilai berhasil disimpan dan dicatat ke log perubahan."
            : 'Tidak ada perubahan nilai untuk disimpan.';
    }

    public function discardChanges(): void
    {
        $this->resetErrorBag();
        $this->scores = $this->originalScores;
        $this->statusMessage = 'Perubahan yang belum tersimpan dikembalikan.';
    }

    public function render(): View
    {
        $modules = Module::query()
            ->where('practicum_class_id', $this->classId)
            ->orderBy('sort_order')
            ->orderBy('module_number')
            ->get();

        $assessments = Assessment::query()
            ->where('practicum_class_id', $this->classId)
            ->where('status', 'active')
            ->when($this->moduleFilter !== null, fn ($q) => $q->where('module_id', $this->moduleFilter))
            ->with('module')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $enrollments = Enrollment::query()
            ->where('practicum_class_id', $this->classId)
            ->where('status', 'active')
            ->with('practicant')
            ->when(trim($this->search) !== '', function ($q): void {
                $search = trim($this->search);
                $q->whereHas('practicant', function ($p) use ($search): void {
                    $p->where('nim', 'like', "%{$search}%")
                        ->orWhere('full_name', 'like', "%{$search}%");
                });
            })
            ->get()
            ->sortBy(fn (Enrollment $e): string => $e->practicant->nim)
            ->values();

        $filteredEnrollments = $this->filterByCompletion($enrollments, $assessments);
        $dirtyCount = $this->countDirtyCells();
        $completionStats = $this->computeCompletionStats($enrollments, $assessments);

        return view('livewire.practicum.score-matrix', [
            'modules' => $modules,
            'assessments' => $assessments,
            'enrollments' => $filteredEnrollments,
            'dirtyCount' => $dirtyCount,
            'completionStats' => $completionStats,
        ]);
    }

    /**
     * @param  Collection<int, Enrollment>  $enrollments
     * @param  Collection<int, Assessment>  $assessments
     * @return Collection<int, Enrollment>
     */
    private function filterByCompletion(Collection $enrollments, Collection $assessments): Collection
    {
        if ($this->completionFilter === 'all' || $assessments->isEmpty()) {
            return $enrollments;
        }

        return $enrollments->filter(function (Enrollment $enrollment) use ($assessments): bool {
            $missingCount = 0;

            foreach ($assessments as $assessment) {
                $val = $this->scores[$enrollment->id][$assessment->id] ?? '';

                if (trim((string) $val) === '') {
                    $missingCount++;
                }
            }

            return $this->completionFilter === 'incomplete'
                ? $missingCount > 0
                : $missingCount === 0;
        })->values();
    }

    private function countDirtyCells(): int
    {
        $dirty = 0;

        foreach ($this->scores as $enrollmentId => $assessmentMap) {
            foreach ($assessmentMap as $assessmentId => $val) {
                $orig = $this->originalScores[$enrollmentId][$assessmentId] ?? '';

                if (trim((string) $val) !== trim((string) $orig)) {
                    $dirty++;
                }
            }
        }

        return $dirty;
    }

    /**
     * @param  Collection<int, Enrollment>  $enrollments
     * @param  Collection<int, Assessment>  $assessments
     * @return array{filled: int, expected: int, incomplete: int}
     */
    private function computeCompletionStats(Collection $enrollments, Collection $assessments): array
    {
        $expected = $enrollments->count() * $assessments->count();
        $filled = 0;

        foreach ($enrollments as $enrollment) {
            foreach ($assessments as $assessment) {
                $val = $this->scores[$enrollment->id][$assessment->id] ?? '';

                if (trim((string) $val) !== '') {
                    $filled++;
                }
            }
        }

        return [
            'filled' => $filled,
            'expected' => $expected,
            'incomplete' => max(0, $expected - $filled),
        ];
    }

    private function formatNumericInput(float $value): string
    {
        if (abs($value - round($value)) < 0.0001) {
            return (string) (int) round($value);
        }

        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
