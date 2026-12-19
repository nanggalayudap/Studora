<?php

namespace Tests\Feature;

use App\Livewire\Academic\GpaSimulator;
use App\Models\Course;
use App\Models\GradeScale;
use App\Models\Semester;
use App\Models\User;
use App\Support\Formatters;
use Database\Seeders\GradeScaleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class AcademicManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->seed(GradeScaleSeeder::class);
    }

    public function test_only_one_semester_can_be_active_and_old_semester_can_be_archived(): void
    {
        $this->actingAs($this->owner)->post(route('academic.semesters.store'), [
            'name' => 'Semester 1',
            'academic_year' => '2025/2026',
            'semester_type' => 'ganjil',
            'is_active' => '1',
        ])->assertRedirect(route('academic.semesters'));

        $this->actingAs($this->owner)->post(route('academic.semesters.store'), [
            'name' => 'Semester 2',
            'academic_year' => '2025/2026',
            'semester_type' => 'genap',
            'is_active' => '1',
        ])->assertRedirect(route('academic.semesters'));

        $sem1 = Semester::query()->where('name', 'Semester 1')->firstOrFail();
        $sem2 = Semester::query()->where('name', 'Semester 2')->firstOrFail();

        $this->assertFalse($sem1->is_active);
        $this->assertTrue($sem2->is_active);

        $this->actingAs($this->owner)->patch(route('academic.semesters.archive', $sem1))
            ->assertRedirect(route('academic.semesters'));

        $this->assertSame('archived', $sem1->fresh()->status);
    }

    public function test_courses_crud_filter_and_detail_view_work(): void
    {
        $sem = Semester::query()->create([
            'name' => 'Semester 3',
            'academic_year' => '2026/2027',
            'semester_type' => 'ganjil',
            'is_active' => true,
            'status' => 'active',
        ]);

        $this->actingAs($this->owner)->post(route('academic.courses.store'), [
            'semester_id' => $sem->id,
            'code' => 'SIF301',
            'name' => 'Rekayasa Perangkat Lunak',
            'credits' => 3,
            'lecturer' => 'Dr. Budi',
        ])->assertRedirect(route('academic.courses', ['semester_id' => $sem->id]));

        $course = Course::query()->where('name', 'Rekayasa Perangkat Lunak')->firstOrFail();

        $this->actingAs($this->owner)
            ->get(route('academic.courses', ['q' => 'SIF301']))
            ->assertOk()
            ->assertSee('Rekayasa Perangkat Lunak');

        $this->actingAs($this->owner)
            ->get(route('academic.courses.show', $course))
            ->assertOk()
            ->assertSee('Dr. Budi');
    }

    public function test_conflicting_class_schedule_is_blocked_unless_explicitly_allowed(): void
    {
        $sem = Semester::query()->create([
            'name' => 'Semester 4',
            'academic_year' => '2026/2027',
            'semester_type' => 'genap',
            'is_active' => true,
            'status' => 'active',
        ]);

        $c1 = Course::query()->create(['semester_id' => $sem->id, 'name' => 'Sistem Operasi', 'credits' => 3]);
        $c2 = Course::query()->create(['semester_id' => $sem->id, 'name' => 'Jaringan Komputer', 'credits' => 3]);

        $this->actingAs($this->owner)->post(route('academic.schedules.store'), [
            'course_id' => $c1->id,
            'day_of_week' => 3,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'room' => 'R.201',
        ])->assertRedirect(route('academic.schedules', ['semester_id' => $sem->id]));

        $this->actingAs($this->owner)->post(route('academic.schedules.store'), [
            'course_id' => $c2->id,
            'day_of_week' => 3,
            'start_time' => '09:00',
            'end_time' => '11:00',
        ])->assertSessionHasErrors('start_time');

        $this->assertDatabaseCount('class_schedules', 1);
    }

    public function test_academic_grades_and_custom_grade_scale_update_ips_and_dashboard(): void
    {
        $sem = Semester::query()->create([
            'name' => 'Semester Ganjil 2026',
            'academic_year' => '2026/2027',
            'semester_type' => 'ganjil',
            'is_active' => true,
            'status' => 'active',
        ]);

        $course = Course::query()->create(['semester_id' => $sem->id, 'name' => 'Manajemen Proyek SI', 'credits' => 3]);
        $scale = GradeScale::query()->firstOrFail();

        $this->actingAs($this->owner)->put(route('academic.grades.upsert', $course), [
            'grade_scale_id' => $scale->id,
            'numeric_score' => 90,
            'status' => 'final',
            'is_included_in_gpa' => '1',
        ])->assertRedirect(route('academic.grades', ['semester_id' => $sem->id]));

        $this->assertDatabaseHas('academic_grades', [
            'course_id' => $course->id,
            'letter_grade' => 'A',
            'status' => 'final',
        ]);

        $todayDay = (int) Carbon::now(Formatters::timezone())->isoWeekday();

        $this->actingAs($this->owner)->post(route('academic.schedules.store'), [
            'course_id' => $course->id,
            'day_of_week' => $todayDay,
            'start_time' => '13:00',
            'end_time' => '15:00',
            'room' => 'Lab SI',
        ])->assertRedirect();

        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Semester Ganjil 2026')
            ->assertSee('4.00')
            ->assertSee('Manajemen Proyek SI');

        $this->actingAs($this->owner)->post(route('academic.grade-scales.store'), [
            'name' => 'Skala Khusus',
            'items' => [
                ['letter_grade' => 'A', 'min_score' => 80, 'max_score' => 100, 'grade_point' => 4.00],
            ],
        ])->assertRedirect(route('academic.grades'));

        $this->assertDatabaseHas('grade_scales', ['name' => 'Skala Khusus']);
    }

    public function test_target_gpa_and_livewire_simulator_work(): void
    {
        $this->actingAs($this->owner)->post(route('academic.gpa-target.save'), [
            'target_gpa' => 3.75,
        ])->assertRedirect(route('academic.gpa-target'));

        $this->actingAs($this->owner)
            ->get(route('academic.gpa-target'))
            ->assertOk()
            ->assertSee('3.75');

        Livewire::actingAs($this->owner)
            ->test(GpaSimulator::class)
            ->assertSet('targetGpa', 3.75)
            ->call('addRow')
            ->assertCount('plannedCourses', 4);
    }
}
