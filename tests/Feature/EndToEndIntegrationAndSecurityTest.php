<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\GradeConfiguration;
use App\Models\GradeScale;
use App\Models\Practicant;
use App\Models\PracticumClass;
use App\Models\PracticumPeriod;
use App\Models\PracticumSubject;
use App\Models\Semester;
use App\Models\User;
use Database\Seeders\GradeScaleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class EndToEndIntegrationAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_registration_lock_and_guest_isolation(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Intruder',
            'email' => 'intruder@example.com',
            'password' => 'SecretPassword123!',
            'password_confirmation' => 'SecretPassword123!',
        ])->assertNotFound();

        $loginResponse = $this->get(route('login'));
        $loginResponse->assertOk()
            ->assertSee('<html lang="id" class="h-full dark">', false)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Confirm every private module enforces authentication
        foreach ([
            route('dashboard'),
            route('academic.overview'),
            route('tasks.index'),
            route('calendar.index'),
            route('practicum.overview'),
            route('practicum.grading'),
            route('practicum.analytics'),
            route('practicum.adjustments'),
            route('practicum.exports'),
            route('pomodoro.index'),
            route('ai.index'),
            route('settings.index'),
        ] as $privateUrl) {
            $this->get($privateUrl)->assertRedirect(route('login'));
        }
    }

    public function test_full_end_to_end_academic_practicum_and_productivity_workflow(): void
    {
        $this->seed(GradeScaleSeeder::class);
        $owner = User::factory()->create(['name' => 'Nanggala']);

        // 1. Academic flow: Semester -> Course -> Schedule -> Grade
        $this->actingAs($owner)->post(route('academic.semesters.store'), [
            'name' => 'Ganjil 2026/2027',
            'academic_year' => '2026/2027',
            'semester_type' => 'ganjil',
            'is_active' => 1,
        ])->assertRedirect();

        $semester = Semester::query()->firstOrFail();

        $this->actingAs($owner)->post(route('academic.courses.store'), [
            'semester_id' => $semester->id,
            'code' => 'IF301',
            'name' => 'Rekayasa Perangkat Lunak',
            'credits' => 3,
        ])->assertRedirect();

        $course = Course::query()->firstOrFail();
        $scale = GradeScale::query()->where('is_default', true)->firstOrFail();

        $this->actingAs($owner)->put(route('academic.grades.upsert', $course), [
            'grade_scale_id' => $scale->id,
            'numeric_score' => 88,
            'status' => 'final',
            'is_included_in_gpa' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        // 2. Practicum flow: Period -> Subject -> Class -> Practicant -> Assessment -> Score -> Weight -> Finalize -> Export
        $this->actingAs($owner)->post(route('practicum.periods.store'), [
            'name' => 'Ganjil 2026/2027',
            'academic_year' => '2026/2027',
            'status' => 'active',
        ])->assertRedirect();

        $period = PracticumPeriod::query()->firstOrFail();

        $this->actingAs($owner)->post(route('practicum.subjects.store'), [
            'practicum_period_id' => $period->id,
            'code' => 'PRK-RPL',
            'name' => 'Praktikum RPL',
        ])->assertRedirect();

        $subject = PracticumSubject::query()->firstOrFail();

        $this->actingAs($owner)->post(route('practicum.classes.store'), [
            'practicum_subject_id' => $subject->id,
            'name' => 'RPL A',
        ])->assertRedirect();

        $class = PracticumClass::query()->firstOrFail();

        $this->actingAs($owner)->post(route('practicum.classes.enroll-manual', $class), [
            'nim' => '24051214099',
            'full_name' => 'Bima Sakti',
        ])->assertRedirect();

        $enrollment = Enrollment::query()->where('practicum_class_id', $class->id)->firstOrFail();

        $this->actingAs($owner)->post(route('practicum.assessments.store'), [
            'practicum_class_id' => $class->id,
            'name' => 'UAS Praktikum',
            'assessment_type' => 'uas',
            'max_score' => 100,
            'is_required' => 1,
            'included_in_final' => 1,
            'status' => 'active',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $assessment = Assessment::query()->firstOrFail();
        AssessmentScore::query()->create([
            'enrollment_id' => $enrollment->id,
            'assessment_id' => $assessment->id,
            'score' => 92,
        ]);

        $this->actingAs($owner)->post(route('practicum.grading.store', $class), [
            'name' => 'Utama',
            'weights' => [$assessment->id => 100],
        ])->assertRedirect();

        $config = GradeConfiguration::query()->firstOrFail();
        $this->actingAs($owner)->post(route('practicum.grading.finalize', $class), [
            'grade_configuration_id' => $config->id,
            'grade_scale_id' => $scale->id,
        ])->assertRedirect();

        // 3. Dashboard reflects both academic & practicum data
        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<html lang="id" class="h-full dark">', false)
            ->assertDontSee('Ganti Mode Malam')
            ->assertSee('Ganjil 2026/2027')
            ->assertSee('4.00');

        // 4. Health & Backup commands execute cleanly
        $this->artisan('studora:verify-health')->assertExitCode(0);

        $backupPath = storage_path('framework/testing/studora-test-backup.json');
        File::delete($backupPath);

        $this->artisan('studora:backup-json', ['--path' => $backupPath])->assertExitCode(0);
        $this->assertFileExists($backupPath);

        $decoded = json_decode((string) File::get($backupPath), true);
        $this->assertIsArray($decoded);
        $this->assertArrayHasKey('final_grades', $decoded['tables']);
        $this->assertCount(1, $decoded['tables']['final_grades']);
        File::delete($backupPath);

        // Verify practicant was not leaked in backup exclusions check (users table intentionally excluded)
        $this->assertArrayNotHasKey('users', $decoded['tables']);
    }
}
