<?php

namespace Tests\Feature;

use App\Models\AdjustmentRun;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Enrollment;
use App\Models\GradeConfiguration;
use App\Models\GradeScale;
use App\Models\Module;
use App\Models\Practicant;
use App\Models\PracticumClass;
use App\Models\PracticumPeriod;
use App\Models\PracticumSubject;
use App\Models\User;
use Database\Seeders\GradeScaleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PracticumGradingAnalyticsExportTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->seed(GradeScaleSeeder::class);
    }

    /**
     * @return array{period: PracticumPeriod, subject: PracticumSubject, classA: PracticumClass, classB: PracticumClass, uts: Assessment, uas: Assessment}
     */
    private function seedTwoClasses(): array
    {
        $period = PracticumPeriod::query()->create([
            'name' => 'Ganjil 2026/2027',
            'academic_year' => '2026/2027',
            'status' => 'active',
        ]);
        $subject = PracticumSubject::query()->create([
            'practicum_period_id' => $period->id,
            'code' => 'PRK-WEB',
            'name' => 'Pemrograman Web',
        ]);

        $classA = PracticumClass::query()->create([
            'practicum_subject_id' => $subject->id,
            'name' => 'WEB A',
            'room' => 'Lab 1',
        ]);
        $classB = PracticumClass::query()->create([
            'practicum_subject_id' => $subject->id,
            'name' => 'WEB B',
            'room' => 'Lab 2',
        ]);

        $mod1 = Module::query()->create(['practicum_class_id' => $classA->id, 'module_number' => 1, 'name' => 'HTML & CSS', 'sort_order' => 1]);

        $uts = Assessment::query()->create([
            'practicum_class_id' => $classA->id,
            'module_id' => $mod1->id,
            'name' => 'UTS Praktikum',
            'assessment_type' => 'uts',
            'max_score' => 100,
            'included_in_final' => true,
            'status' => 'active',
        ]);
        $uas = Assessment::query()->create([
            'practicum_class_id' => $classA->id,
            'name' => 'UAS Praktikum',
            'assessment_type' => 'uas',
            'max_score' => 100,
            'included_in_final' => true,
            'status' => 'active',
        ]);

        $p1 = Practicant::query()->create(['nim' => '2405001', 'full_name' => 'Nadia Putri']);
        $p2 = Practicant::query()->create(['nim' => '2405002', 'full_name' => 'Rafi Akbar']);
        $pOther = Practicant::query()->create(['nim' => '2405999', 'full_name' => 'Zaki Kelas Lain']);

        $e1 = Enrollment::query()->create(['practicum_class_id' => $classA->id, 'practicant_id' => $p1->id, 'status' => 'active']);
        $e2 = Enrollment::query()->create(['practicum_class_id' => $classA->id, 'practicant_id' => $p2->id, 'status' => 'active']);
        $eOther = Enrollment::query()->create(['practicum_class_id' => $classB->id, 'practicant_id' => $pOther->id, 'status' => 'active']);

        AssessmentScore::query()->create(['enrollment_id' => $e1->id, 'assessment_id' => $uts->id, 'score' => 90]);
        AssessmentScore::query()->create(['enrollment_id' => $e1->id, 'assessment_id' => $uas->id, 'score' => 86]);
        AssessmentScore::query()->create(['enrollment_id' => $e2->id, 'assessment_id' => $uts->id, 'score' => 70]);
        AssessmentScore::query()->create(['enrollment_id' => $e2->id, 'assessment_id' => $uas->id, 'score' => 78]);

        $bAssessment = Assessment::query()->create([
            'practicum_class_id' => $classB->id,
            'name' => 'UAS B',
            'assessment_type' => 'uas',
            'max_score' => 100,
            'included_in_final' => true,
            'status' => 'active',
        ]);
        AssessmentScore::query()->create(['enrollment_id' => $eOther->id, 'assessment_id' => $bAssessment->id, 'score' => 95]);

        return [
            'period' => $period,
            'subject' => $subject,
            'classA' => $classA,
            'classB' => $classB,
            'uts' => $uts,
            'uas' => $uas,
        ];
    }

    public function test_grading_configuration_versioning_activation_and_finalization_flow(): void
    {
        $setup = $this->seedTwoClasses();
        $classA = $setup['classA'];
        $uts = $setup['uts'];
        $uas = $setup['uas'];
        $scale = GradeScale::query()->where('is_default', true)->firstOrFail();

        $this->actingAs($this->owner)
            ->get(route('practicum.grading', ['class_id' => $classA->id]))
            ->assertOk()
            ->assertSee('UTS Praktikum');

        // Store v1 (50/50)
        $this->actingAs($this->owner)
            ->post(route('practicum.grading.store', $classA), [
                'name' => 'Skema Awal',
                'weights' => [
                    $uts->id => 50,
                    $uas->id => 50,
                ],
            ])
            ->assertRedirect(route('practicum.grading', ['class_id' => $classA->id]));

        $v1 = GradeConfiguration::query()->where('practicum_class_id', $classA->id)->where('version', 1)->firstOrFail();

        // Finalize v1
        $this->actingAs($this->owner)
            ->post(route('practicum.grading.finalize', $classA), [
                'grade_configuration_id' => $v1->id,
                'grade_scale_id' => $scale->id,
            ])
            ->assertRedirect(route('practicum.grading', ['class_id' => $classA->id]));

        $this->assertDatabaseCount('final_grades', 2);

        // Store v2 (30/70) and verify v1 becomes inactive
        $this->actingAs($this->owner)
            ->post(route('practicum.grading.store', $classA), [
                'name' => 'Skema Revisi',
                'weights' => [
                    $uts->id => 30,
                    $uas->id => 70,
                ],
            ])
            ->assertRedirect(route('practicum.grading', ['class_id' => $classA->id]));

        $v2 = GradeConfiguration::query()->where('practicum_class_id', $classA->id)->where('version', 2)->firstOrFail();
        $this->assertFalse($v1->fresh()->is_active);
        $this->assertTrue($v2->fresh()->is_active);

        // Switch back to v1 cleanly
        $this->actingAs($this->owner)
            ->patch(route('practicum.grading.activate', $v1))
            ->assertRedirect(route('practicum.grading', ['class_id' => $classA->id]));

        $this->assertTrue($v1->fresh()->is_active);
        $this->assertFalse($v2->fresh()->is_active);
    }

    public function test_adjustment_simulation_apply_and_analytics_pages_work(): void
    {
        $setup = $this->seedTwoClasses();
        $classA = $setup['classA'];
        $uts = $setup['uts'];
        $uas = $setup['uas'];

        $this->actingAs($this->owner)->post(route('practicum.grading.store', $classA), [
            'name' => 'Skema Utama',
            'weights' => [$uts->id => 50, $uas->id => 50],
        ]);

        // Simulate adjustment
        $this->actingAs($this->owner)
            ->post(route('practicum.adjustments.simulate', $classA), [
                'method' => 'fixed',
                'parameter_value' => 5,
                'reason' => 'Bonus keaktifan kelas',
            ])
            ->assertRedirect();

        $run = AdjustmentRun::query()->where('practicum_class_id', $classA->id)->firstOrFail();
        $this->assertSame('simulation', $run->status);

        // Apply adjustment
        $this->actingAs($this->owner)
            ->patch(route('practicum.adjustments.apply', $run))
            ->assertRedirect(route('practicum.adjustments', ['class_id' => $classA->id, 'run_id' => $run->id]));

        $this->assertSame('applied', $run->fresh()->status);

        // Analytics page renders with & without filters
        $this->actingAs($this->owner)
            ->get(route('practicum.analytics', ['class_id' => $classA->id]))
            ->assertOk()
            ->assertSee('Nadia Putri')
            ->assertSee('Rafi Akbar');

        $this->actingAs($this->owner)
            ->get(route('practicum.analytics', ['class_id' => $classA->id, 'assessment_type' => 'uts']))
            ->assertOk()
            ->assertSee('UTS Praktikum');
    }

    public function test_exports_support_xlsx_csv_and_pdf_with_strict_class_isolation(): void
    {
        $setup = $this->seedTwoClasses();
        $classA = $setup['classA'];
        $uts = $setup['uts'];
        $uas = $setup['uas'];

        $this->actingAs($this->owner)->post(route('practicum.grading.store', $classA), [
            'name' => 'Utama',
            'weights' => [$uts->id => 40, $uas->id => 60],
        ]);

        $this->actingAs($this->owner)
            ->get(route('practicum.exports', ['class_id' => $classA->id, 'report_type' => 'all_scores']))
            ->assertOk()
            ->assertSee('Nadia Putri')
            ->assertDontSee('Zaki Kelas Lain');

        // 1. CSV download: UTF-8 BOM + strict class scope
        $csvResponse = $this->actingAs($this->owner)->get(route('practicum.exports.download', [
            'class_id' => $classA->id,
            'report_type' => 'all_scores',
            'format' => 'csv',
        ]));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString('Nadia Putri', $csvContent);
        $this->assertStringNotContainsString('Zaki Kelas Lain', $csvContent);

        // 2. XLSX download: valid OOXML zip binary ('PK')
        $xlsxResponse = $this->actingAs($this->owner)->get(route('practicum.exports.download', [
            'class_id' => $classA->id,
            'report_type' => 'final_grades',
            'format' => 'xlsx',
            'include_letter' => 1,
        ]));
        $xlsxResponse->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $xlsxResponse->headers->get('content-disposition'));
        $this->assertStringStartsWith('PK', (string) $xlsxResponse->getContent());

        // 3. PDF download: valid PDF header ('%PDF-')
        $pdfResponse = $this->actingAs($this->owner)->get(route('practicum.exports.download', [
            'class_id' => $classA->id,
            'report_type' => 'analytics',
            'format' => 'pdf',
        ]));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('.pdf', (string) $pdfResponse->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());
    }
}
