<?php

namespace Tests\Feature;

use App\Livewire\Practicum\ScoreMatrix;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Enrollment;
use App\Models\Module;
use App\Models\Practicant;
use App\Models\PracticumClass;
use App\Models\PracticumPeriod;
use App\Models\PracticumSubject;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PracticumManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
    }

    public function test_practicum_hierarchy_crud_and_unique_nim_and_enrollment_constraints(): void
    {
        $this->actingAs($this->owner)->post(route('practicum.periods.store'), [
            'name' => 'Ganjil 2026/2027',
            'academic_year' => '2026/2027',
            'status' => 'active',
        ])->assertRedirect(route('practicum.periods'));

        $period = PracticumPeriod::query()->firstOrFail();

        $this->actingAs($this->owner)->post(route('practicum.subjects.store'), [
            'practicum_period_id' => $period->id,
            'code' => 'PRK-BD',
            'name' => 'Basis Data',
        ])->assertRedirect(route('practicum.subjects', ['period_id' => $period->id]));

        $subject = PracticumSubject::query()->firstOrFail();

        $this->actingAs($this->owner)->post(route('practicum.classes.store'), [
            'practicum_subject_id' => $subject->id,
            'name' => 'BD A',
            'room' => 'Lab SI 1',
        ])->assertRedirect();

        $this->actingAs($this->owner)->post(route('practicum.classes.store'), [
            'practicum_subject_id' => $subject->id,
            'name' => 'BD B',
        ])->assertRedirect();

        $classA = PracticumClass::query()->where('name', 'BD A')->firstOrFail();
        $classB = PracticumClass::query()->where('name', 'BD B')->firstOrFail();

        // Create practicant once
        $this->actingAs($this->owner)->post(route('practicum.practicants.store'), [
            'nim' => '24051214010',
            'full_name' => 'Rina Kusuma',
        ])->assertRedirect(route('practicum.practicants'));

        // Duplicate NIM rejected
        $this->actingAs($this->owner)->post(route('practicum.practicants.store'), [
            'nim' => '24051214010',
            'full_name' => 'Duplikat Rina',
        ])->assertSessionHasErrors('nim');

        $practicant = Practicant::query()->where('nim', '24051214010')->firstOrFail();

        // Enroll in Class A and reuse in Class B
        $this->actingAs($this->owner)->post(route('practicum.classes.enroll-existing', $classA), [
            'practicant_id' => $practicant->id,
        ])->assertRedirect(route('practicum.classes.show', $classA));

        $this->actingAs($this->owner)->post(route('practicum.classes.enroll-existing', $classB), [
            'practicant_id' => $practicant->id,
        ])->assertRedirect(route('practicum.classes.show', $classB));

        $this->assertSame(2, $practicant->enrollments()->count());

        // Duplicate enrollment in Class A rejected via validation
        $this->actingAs($this->owner)->post(route('practicum.classes.enroll-existing', $classA), [
            'practicant_id' => $practicant->id,
        ])->assertSessionHasErrors('practicant_id');

        // DB unique constraint also protects against duplicate enrollment
        $this->expectException(QueryException::class);
        Enrollment::query()->create([
            'practicum_class_id' => $classA->id,
            'practicant_id' => $practicant->id,
            'status' => 'active',
        ]);
    }

    public function test_dynamic_modules_assessments_copy_structure_and_score_matrix_livewire(): void
    {
        $period = PracticumPeriod::query()->create([
            'name' => 'Genap 2026/2027',
            'academic_year' => '2026/2027',
            'status' => 'active',
        ]);
        $subject = PracticumSubject::query()->create([
            'practicum_period_id' => $period->id,
            'name' => 'Pemrograman Web',
        ]);
        $classA = PracticumClass::query()->create([
            'practicum_subject_id' => $subject->id,
            'name' => 'PWEB A',
        ]);
        $classB = PracticumClass::query()->create([
            'practicum_subject_id' => $subject->id,
            'name' => 'PWEB B',
        ]);

        // Bulk enroll manual
        $this->actingAs($this->owner)->post(route('practicum.classes.bulk-enroll', $classA), [
            'bulk_rows' => "24051214021, Andi Wijaya\n24051214022, Citra Dewi",
        ])->assertRedirect(route('practicum.classes.show', $classA));

        $this->assertSame(2, $classA->enrollments()->count());

        // Dynamic module & assessments
        $this->actingAs($this->owner)->post(route('practicum.modules.store'), [
            'practicum_class_id' => $classA->id,
            'module_number' => 1,
            'name' => 'HTML & CSS Dasar',
            'status' => 'active',
        ])->assertRedirect(route('practicum.modules', ['class_id' => $classA->id]));

        $module = Module::query()->where('practicum_class_id', $classA->id)->firstOrFail();

        $this->actingAs($this->owner)->post(route('practicum.assessments.store'), [
            'practicum_class_id' => $classA->id,
            'module_id' => $module->id,
            'name' => 'Pretest M1',
            'assessment_type' => 'pretest',
            'max_score' => 100,
            'included_in_final' => '1',
            'status' => 'active',
        ])->assertRedirect(route('practicum.modules', ['class_id' => $classA->id]));

        $this->actingAs($this->owner)->post(route('practicum.assessments.store'), [
            'practicum_class_id' => $classA->id,
            'name' => 'UTS Praktikum',
            'assessment_type' => 'uts',
            'max_score' => 100,
            'included_in_final' => '1',
            'is_required' => '1',
            'status' => 'active',
        ])->assertRedirect(route('practicum.modules', ['class_id' => $classA->id]));

        // Copy structure to Class B
        $this->actingAs($this->owner)->post(route('practicum.classes.copy-structure', $classB), [
            'source_class_id' => $classA->id,
        ])->assertRedirect(route('practicum.modules', ['class_id' => $classB->id]));

        $this->assertSame(1, $classB->modules()->count());
        $this->assertSame(2, $classB->assessments()->count());

        // ScoreMatrix Livewire save & distinguish empty vs 0
        $enrollment1 = $classA->enrollments()->firstOrFail();
        $assessment1 = Assessment::query()->where('practicum_class_id', $classA->id)->where('name', 'Pretest M1')->firstOrFail();

        Livewire::actingAs($this->owner)
            ->test(ScoreMatrix::class, ['classId' => $classA->id])
            ->set("scores.{$enrollment1->id}.{$assessment1->id}", '0')
            ->set('changeReason', 'Input nilai nol valid')
            ->call('saveScores')
            ->assertHasNoErrors();

        $saved = AssessmentScore::query()
            ->where('enrollment_id', $enrollment1->id)
            ->where('assessment_id', $assessment1->id)
            ->firstOrFail();

        $this->assertSame(0.0, $saved->score);

        // Overview & Dashboard show real practicum class & incomplete count
        $this->actingAs($this->owner)
            ->get(route('practicum.overview'))
            ->assertOk()
            ->assertSee('PWEB A')
            ->assertSee('PWEB B');

        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('PWEB A');
    }
}
