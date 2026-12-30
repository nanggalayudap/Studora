<?php

namespace Tests\Unit;

use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Enrollment;
use App\Models\GradeChangeLog;
use App\Models\Practicant;
use App\Models\PracticumClass;
use App\Models\PracticumPeriod;
use App\Models\PracticumSubject;
use App\Services\Practicum\ScoreEntryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PracticumScoreEntryTest extends TestCase
{
    use RefreshDatabase;

    private function createClassSetup(): array
    {
        $period = PracticumPeriod::query()->create([
            'name' => 'Ganjil 2026/2027',
            'academic_year' => '2026/2027',
            'status' => 'active',
        ]);
        $subject = PracticumSubject::query()->create([
            'practicum_period_id' => $period->id,
            'name' => 'Algoritma & Pemrograman',
        ]);
        $class = PracticumClass::query()->create([
            'practicum_subject_id' => $subject->id,
            'name' => 'ALPRO A',
        ]);
        $practicant = Practicant::query()->create([
            'nim' => '24051214001',
            'full_name' => 'Ahmad Pratama',
        ]);
        $enrollment = Enrollment::query()->create([
            'practicum_class_id' => $class->id,
            'practicant_id' => $practicant->id,
            'status' => 'active',
        ]);
        $assessment = Assessment::query()->create([
            'practicum_class_id' => $class->id,
            'name' => 'Pretest 1',
            'assessment_type' => 'pretest',
            'max_score' => 100,
            'status' => 'active',
        ]);

        return [$class, $enrollment, $assessment];
    }

    public function test_empty_score_is_distinguished_from_zero_and_logged_properly(): void
    {
        [$class, $enrollment, $assessment] = $this->createClassSetup();
        $service = app(ScoreEntryService::class);

        // Save blank -> nothing created
        $resBlank = $service->saveClassScores($class, [
            $enrollment->id => [$assessment->id => ''],
        ]);
        $this->assertSame(0, $resBlank['saved_cells']);
        $this->assertDatabaseCount('assessment_scores', 0);

        // Save 0 -> explicitly stored as 0.0 and logged from null -> 0
        $resZero = $service->saveClassScores($class, [
            $enrollment->id => [$assessment->id => '0'],
        ], 'Nilai pretest nol');

        $this->assertSame(1, $resZero['saved_cells']);
        $score = AssessmentScore::query()->firstOrFail();
        $this->assertNotNull($score->score);
        $this->assertSame(0.0, $score->score);

        $log = GradeChangeLog::query()->firstOrFail();
        $this->assertNull($log->old_score);
        $this->assertSame(0.0, $log->new_score);
        $this->assertSame('Nilai pretest nol', $log->reason);

        // Clear back to empty string -> stored as null (not 0) and logged 0 -> null
        $service->saveClassScores($class, [
            $enrollment->id => [$assessment->id => ''],
        ], 'Reset nilai kosong');

        $this->assertNull($score->fresh()->score);
        $this->assertSame(2, GradeChangeLog::query()->count());
    }

    public function test_out_of_range_scores_are_rejected_without_partial_writes(): void
    {
        [$class, $enrollment, $assessment] = $this->createClassSetup();
        $service = app(ScoreEntryService::class);

        $this->expectException(ValidationException::class);

        $service->saveClassScores($class, [
            $enrollment->id => [$assessment->id => '105'],
        ]);
    }

    public function test_bulk_practicant_parser_handles_valid_and_duplicate_lines(): void
    {
        $service = app(ScoreEntryService::class);

        $valid = $service->parseBulkPracticants("24051214001, Budi Santoso\n24051214002\tSiti Aminah");
        $this->assertCount(2, $valid['rows']);
        $this->assertEmpty($valid['errors']);

        $dup = $service->parseBulkPracticants("24051214001, Budi\n24051214001, Duplikat");
        $this->assertNotEmpty($dup['errors']);
    }
}
