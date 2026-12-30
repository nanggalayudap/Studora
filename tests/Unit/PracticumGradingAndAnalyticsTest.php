<?php

namespace Tests\Unit;

use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Enrollment;
use App\Models\FinalGrade;
use App\Models\Module;
use App\Models\Practicant;
use App\Models\PracticumClass;
use App\Models\PracticumPeriod;
use App\Models\PracticumSubject;
use App\Services\Practicum\GradeAdjustmentService;
use App\Services\Practicum\GradingConfigurationService;
use App\Services\Practicum\PracticumAnalyticsService;
use Database\Seeders\GradeScaleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PracticumGradingAndAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_weight_validation_normalization_and_incomplete_components_block_finalization(): void
    {
        $this->seed(GradeScaleSeeder::class);

        $period = PracticumPeriod::query()->create([
            'name' => 'Ganjil 2026/2027',
            'academic_year' => '2026/2027',
            'status' => 'active',
        ]);
        $subject = PracticumSubject::query()->create([
            'practicum_period_id' => $period->id,
            'name' => 'Struktur Data',
        ]);
        $class = PracticumClass::query()->create([
            'practicum_subject_id' => $subject->id,
            'name' => 'SD A',
        ]);

        $alice = Practicant::query()->create(['nim' => '24001', 'full_name' => 'Alice']);
        $budi = Practicant::query()->create(['nim' => '24002', 'full_name' => 'Budi']);

        $enrollAlice = Enrollment::query()->create(['practicum_class_id' => $class->id, 'practicant_id' => $alice->id, 'status' => 'active']);
        $enrollBudi = Enrollment::query()->create(['practicum_class_id' => $class->id, 'practicant_id' => $budi->id, 'status' => 'active']);

        $quiz = Assessment::query()->create([
            'practicum_class_id' => $class->id,
            'name' => 'Kuis Modul 1',
            'assessment_type' => 'pretest',
            'max_score' => 20,
            'is_required' => true,
            'included_in_final' => true,
            'status' => 'active',
        ]);
        $uas = Assessment::query()->create([
            'practicum_class_id' => $class->id,
            'name' => 'UAS',
            'assessment_type' => 'uas',
            'max_score' => 100,
            'is_required' => true,
            'included_in_final' => true,
            'status' => 'active',
        ]);
        $responsi = Assessment::query()->create([
            'practicum_class_id' => $class->id,
            'name' => 'Responsi Wajib',
            'assessment_type' => 'responsi',
            'max_score' => 100,
            'is_required' => true,
            'included_in_final' => false,
            'status' => 'active',
        ]);

        // Alice complete: 20/20 (=100%) on quiz, 80 on UAS, 75 on Responsi
        AssessmentScore::query()->create(['enrollment_id' => $enrollAlice->id, 'assessment_id' => $quiz->id, 'score' => 20]);
        AssessmentScore::query()->create(['enrollment_id' => $enrollAlice->id, 'assessment_id' => $uas->id, 'score' => 80]);
        AssessmentScore::query()->create(['enrollment_id' => $enrollAlice->id, 'assessment_id' => $responsi->id, 'score' => 75]);

        // Budi incomplete: 16/20 (=80%) on quiz, 90 on UAS, missing Responsi (null)
        AssessmentScore::query()->create(['enrollment_id' => $enrollBudi->id, 'assessment_id' => $quiz->id, 'score' => 16]);
        AssessmentScore::query()->create(['enrollment_id' => $enrollBudi->id, 'assessment_id' => $uas->id, 'score' => 90]);

        $gradingService = app(GradingConfigurationService::class);

        // Save invalid total weight (90%) -> allowed as draft config version, blocked at finalize
        $v1 = $gradingService->createConfigurationVersion($class, 'Draft 90%', [
            $quiz->id => 40,
            $uas->id => 50,
        ]);

        $computedV1 = $gradingService->computeClassGrades($class, $v1);
        $this->assertFalse($computedV1['is_weight_valid']);
        $this->assertFalse($computedV1['can_finalize']);

        try {
            $gradingService->finalizeGrades($class, $v1);
            $this->fail('Expected ValidationException when total weight != 100%');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('configuration', $e->errors());
        }

        // Save valid 100% config (40/60) while Budi still missing required Responsi
        $v2 = $gradingService->createConfigurationVersion($class, 'Final 40/60', [
            $quiz->id => 40,
            $uas->id => 60,
        ]);

        $computedV2 = $gradingService->computeClassGrades($class, $v2);
        $this->assertTrue($computedV2['is_weight_valid']);
        $this->assertFalse($computedV2['can_finalize']);
        $this->assertSame(1, $computedV2['incomplete_count']);

        $budiRow = $computedV2['rows']->firstWhere('enrollment.id', $enrollBudi->id);
        $this->assertFalse($budiRow['is_complete']);
        $this->assertNull($budiRow['raw_score']);
        $this->assertContains('Responsi Wajib', $budiRow['missing_components']);

        try {
            $gradingService->finalizeGrades($class, $v2);
            $this->fail('Expected ValidationException when required component is missing');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('configuration', $e->errors());
        }

        // Fill Budi's missing required score -> finalize should now succeed
        AssessmentScore::query()->create(['enrollment_id' => $enrollBudi->id, 'assessment_id' => $responsi->id, 'score' => 70]);

        $computedReady = $gradingService->computeClassGrades($class, $v2);
        $this->assertTrue($computedReady['can_finalize']);

        $aliceRow = $computedReady['rows']->firstWhere('enrollment.id', $enrollAlice->id);
        $budiReadyRow = $computedReady['rows']->firstWhere('enrollment.id', $enrollBudi->id);
        // Alice: (100 * 40 / 100) + (80 * 60 / 100) = 40 + 48 = 88.0
        // Budi:  (80 * 40 / 100) + (90 * 60 / 100) = 32 + 54 = 86.0
        $this->assertSame(88.0, $aliceRow['raw_score']);
        $this->assertSame(86.0, $budiReadyRow['raw_score']);

        $finalizedCount = $gradingService->finalizeGrades($class, $v2);
        $this->assertSame(2, $finalizedCount);
        $this->assertDatabaseHas('final_grades', [
            'enrollment_id' => $enrollAlice->id,
            'grade_configuration_id' => $v2->id,
            'raw_final_score' => 88.00,
        ]);
    }

    public function test_new_configuration_version_preserves_previous_finalized_snapshots(): void
    {
        $period = PracticumPeriod::query()->create([
            'name' => 'Ganjil 2026/2027',
            'academic_year' => '2026/2027',
            'status' => 'active',
        ]);
        $subject = PracticumSubject::query()->create([
            'practicum_period_id' => $period->id,
            'name' => 'Basis Data',
        ]);
        $class = PracticumClass::query()->create([
            'practicum_subject_id' => $subject->id,
            'name' => 'BD A',
        ]);
        $practicant = Practicant::query()->create(['nim' => '24010', 'full_name' => 'Citra']);
        $enrollment = Enrollment::query()->create(['practicum_class_id' => $class->id, 'practicant_id' => $practicant->id, 'status' => 'active']);

        $uts = Assessment::query()->create([
            'practicum_class_id' => $class->id,
            'name' => 'UTS',
            'assessment_type' => 'uts',
            'max_score' => 100,
            'included_in_final' => true,
            'status' => 'active',
        ]);
        $uas = Assessment::query()->create([
            'practicum_class_id' => $class->id,
            'name' => 'UAS',
            'assessment_type' => 'uas',
            'max_score' => 100,
            'included_in_final' => true,
            'status' => 'active',
        ]);

        AssessmentScore::query()->create(['enrollment_id' => $enrollment->id, 'assessment_id' => $uts->id, 'score' => 60]);
        AssessmentScore::query()->create(['enrollment_id' => $enrollment->id, 'assessment_id' => $uas->id, 'score' => 90]);

        $gradingService = app(GradingConfigurationService::class);

        $v1 = $gradingService->createConfigurationVersion($class, 'Bobot 50/50', [
            $uts->id => 50,
            $uas->id => 50,
        ]);
        $gradingService->finalizeGrades($class, $v1);

        $v2 = $gradingService->createConfigurationVersion($class, 'Bobot 20/80', [
            $uts->id => 20,
            $uas->id => 80,
        ]);
        $gradingService->finalizeGrades($class, $v2);

        $snapshotV1 = FinalGrade::query()->where('grade_configuration_id', $v1->id)->firstOrFail();
        $snapshotV2 = FinalGrade::query()->where('grade_configuration_id', $v2->id)->firstOrFail();

        $this->assertEquals(75.0, (float) $snapshotV1->raw_final_score);
        $this->assertEquals(84.0, (float) $snapshotV2->raw_final_score);
        $this->assertFalse($v1->fresh()->is_active);
        $this->assertTrue($v2->fresh()->is_active);
    }

    public function test_fixed_and_proportional_adjustments_respect_bounds_monotonicity_and_preserve_originals(): void
    {
        $adjustmentService = app(GradeAdjustmentService::class);

        // Bounds [0, 100] & deterministic formulas
        $this->assertSame(80.0, $adjustmentService->calculateAdjustedScore(70.0, 'fixed', 10.0));
        $this->assertSame(100.0, $adjustmentService->calculateAdjustedScore(96.0, 'fixed', 10.0));
        $this->assertSame(85.0, $adjustmentService->calculateAdjustedScore(50.0, 'fixed', 35.0));

        // Proportional: N + K * (1 - N/100)
        // For N=60, K=20 -> 60 + 20 * 0.4 = 68.0
        $this->assertSame(68.0, $adjustmentService->calculateAdjustedScore(60.0, 'proportional', 20.0));
        // For N=100, K=20 -> 100.0
        $this->assertSame(100.0, $adjustmentService->calculateAdjustedScore(100.0, 'proportional', 20.0));

        // Monotonicity check: if A <= B then adjusted(A) <= adjusted(B)
        $lowAdj = $adjustmentService->calculateAdjustedScore(45.0, 'proportional', 25.0);
        $highAdj = $adjustmentService->calculateAdjustedScore(82.0, 'proportional', 25.0);
        $this->assertLessThanOrEqual($highAdj, $lowAdj);

        // DB simulation & apply preserve original scores
        $period = PracticumPeriod::query()->create(['name' => 'Ganjil', 'academic_year' => '2026/2027', 'status' => 'active']);
        $subject = PracticumSubject::query()->create(['practicum_period_id' => $period->id, 'name' => 'Jarkom']);
        $class = PracticumClass::query()->create(['practicum_subject_id' => $subject->id, 'name' => 'JK A']);
        $practicant = Practicant::query()->create(['nim' => '24020', 'full_name' => 'Dimas']);
        $enrollment = Enrollment::query()->create(['practicum_class_id' => $class->id, 'practicant_id' => $practicant->id, 'status' => 'active']);
        $uas = Assessment::query()->create([
            'practicum_class_id' => $class->id,
            'name' => 'UAS',
            'assessment_type' => 'uas',
            'max_score' => 100,
            'included_in_final' => true,
            'status' => 'active',
        ]);
        AssessmentScore::query()->create(['enrollment_id' => $enrollment->id, 'assessment_id' => $uas->id, 'score' => 60]);

        $gradingService = app(GradingConfigurationService::class);
        $config = $gradingService->createConfigurationVersion($class, 'Utama', [$uas->id => 100]);
        $gradingService->finalizeGrades($class, $config);

        $sim = $adjustmentService->createSimulation($class, $config, 'proportional', 20.0, 'Katrol proporsional');
        $this->assertSame('simulation', $sim->status);
        $this->assertEquals(68.0, (float) $sim->results->first()->adjusted_score);

        $applied = $adjustmentService->applyRun($sim);
        $this->assertSame('applied', $applied->status);
        $this->assertNotNull($applied->applied_at);

        // Original final grade and assessment score remain untouched
        $this->assertDatabaseHas('final_grades', [
            'enrollment_id' => $enrollment->id,
            'raw_final_score' => 60.00,
        ]);
        $this->assertDatabaseHas('assessment_scores', [
            'enrollment_id' => $enrollment->id,
            'assessment_id' => $uas->id,
            'score' => 60.00,
        ]);
    }

    public function test_analytics_service_computes_stats_distribution_ranking_modules_and_class_comparison(): void
    {
        $period = PracticumPeriod::query()->create(['name' => 'Ganjil', 'academic_year' => '2026/2027', 'status' => 'active']);
        $subject = PracticumSubject::query()->create(['practicum_period_id' => $period->id, 'name' => 'PBO']);
        $classA = PracticumClass::query()->create(['practicum_subject_id' => $subject->id, 'name' => 'PBO A']);
        $classB = PracticumClass::query()->create(['practicum_subject_id' => $subject->id, 'name' => 'PBO B']);

        $mod1 = Module::query()->create(['practicum_class_id' => $classA->id, 'module_number' => 1, 'name' => 'OOP Dasar', 'sort_order' => 1]);
        $mod2 = Module::query()->create(['practicum_class_id' => $classA->id, 'module_number' => 2, 'name' => 'Polimorfisme', 'sort_order' => 2]);

        $a1 = Assessment::query()->create(['practicum_class_id' => $classA->id, 'module_id' => $mod1->id, 'name' => 'Laporan M1', 'assessment_type' => 'report', 'max_score' => 100, 'included_in_final' => true, 'status' => 'active']);
        $a2 = Assessment::query()->create(['practicum_class_id' => $classA->id, 'module_id' => $mod2->id, 'name' => 'Laporan M2', 'assessment_type' => 'report', 'max_score' => 100, 'included_in_final' => true, 'status' => 'active']);

        $p1 = Practicant::query()->create(['nim' => '24101', 'full_name' => 'Eka']);
        $p2 = Practicant::query()->create(['nim' => '24102', 'full_name' => 'Fajar']);
        $p3 = Practicant::query()->create(['nim' => '24103', 'full_name' => 'Gita']);
        $p4 = Practicant::query()->create(['nim' => '24104', 'full_name' => 'Hani']);

        $e1 = Enrollment::query()->create(['practicum_class_id' => $classA->id, 'practicant_id' => $p1->id, 'status' => 'active']);
        $e2 = Enrollment::query()->create(['practicum_class_id' => $classA->id, 'practicant_id' => $p2->id, 'status' => 'active']);
        $e3 = Enrollment::query()->create(['practicum_class_id' => $classA->id, 'practicant_id' => $p3->id, 'status' => 'active']);
        $e4 = Enrollment::query()->create(['practicum_class_id' => $classA->id, 'practicant_id' => $p4->id, 'status' => 'active']); // incomplete

        // Eka: M1=95, M2=85 -> final=90
        AssessmentScore::query()->create(['enrollment_id' => $e1->id, 'assessment_id' => $a1->id, 'score' => 95]);
        AssessmentScore::query()->create(['enrollment_id' => $e1->id, 'assessment_id' => $a2->id, 'score' => 85]);

        // Fajar: M1=95, M2=85 -> final=90 (tied rank 1!)
        AssessmentScore::query()->create(['enrollment_id' => $e2->id, 'assessment_id' => $a1->id, 'score' => 95]);
        AssessmentScore::query()->create(['enrollment_id' => $e2->id, 'assessment_id' => $a2->id, 'score' => 85]);

        // Gita: M1=80, M2=70 -> final=75 (rank 3!)
        AssessmentScore::query()->create(['enrollment_id' => $e3->id, 'assessment_id' => $a1->id, 'score' => 80]);
        AssessmentScore::query()->create(['enrollment_id' => $e3->id, 'assessment_id' => $a2->id, 'score' => 70]);

        // Hani: M1=90, M2=null -> incomplete
        AssessmentScore::query()->create(['enrollment_id' => $e4->id, 'assessment_id' => $a1->id, 'score' => 90]);

        $gradingService = app(GradingConfigurationService::class);
        $gradingService->createConfigurationVersion($classA, 'Utama', [$a1->id => 50, $a2->id => 50]);

        // Peer class B setup
        $bAss = Assessment::query()->create(['practicum_class_id' => $classB->id, 'name' => 'UAS B', 'assessment_type' => 'uas', 'max_score' => 100, 'included_in_final' => true, 'status' => 'active']);
        $eb = Enrollment::query()->create(['practicum_class_id' => $classB->id, 'practicant_id' => $p4->id, 'status' => 'active']);
        AssessmentScore::query()->create(['enrollment_id' => $eb->id, 'assessment_id' => $bAss->id, 'score' => 65]);
        $gradingService->createConfigurationVersion($classB, 'Utama B', [$bAss->id => 100]);

        $analytics = app(PracticumAnalyticsService::class)->classAnalytics($classA);

        // Class A complete scores: [90, 90, 75] -> mean=85.0, median=90.0, min=75.0, max=90.0
        $this->assertSame(3, $analytics['class_stats']['count']);
        $this->assertSame(85.0, $analytics['class_stats']['mean']);
        $this->assertSame(90.0, $analytics['class_stats']['median']);
        $this->assertSame(75.0, $analytics['class_stats']['min']);
        $this->assertSame(90.0, $analytics['class_stats']['max']);

        // Distribution: 2 in 85–100, 1 in 75–84
        $this->assertSame(2, $analytics['distribution']['85–100']);
        $this->assertSame(1, $analytics['distribution']['75–84']);

        // Competition ranking: 1, 1, 3, and incomplete=null
        $ranksByNim = $analytics['rankings']->mapWithKeys(fn (array $row): array => [
            $row['enrollment']->practicant->nim => $row['original_rank'],
        ]);
        $this->assertSame(1, $ranksByNim['24101']);
        $this->assertSame(1, $ranksByNim['24102']);
        $this->assertSame(3, $ranksByNim['24103']);
        $this->assertNull($ranksByNim['24104']);

        // Module comparison: Mod 1 mean = (95+95+80+90)/4 = 90.0, Mod 2 mean = (85+85+70)/3 = 80.0
        $this->assertSame('OOP Dasar', $analytics['highest_module']['module']->name);
        $this->assertSame('Polimorfisme', $analytics['lowest_module']['module']->name);

        // Incomplete practicants list contains only Hani
        $this->assertCount(1, $analytics['incomplete_practicants']);
        $this->assertSame('24104', $analytics['incomplete_practicants']->first()['enrollment']->practicant->nim);

        // Class comparison includes both PBO A and PBO B
        $this->assertCount(2, $analytics['class_comparison']);
    }
}
