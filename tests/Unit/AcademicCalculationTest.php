<?php

namespace Tests\Unit;

use App\Models\AcademicGrade;
use App\Models\ClassSchedule;
use App\Models\Course;
use App\Models\GradeScale;
use App\Models\Semester;
use App\Services\Academic\GpaCalculatorService;
use App\Services\Academic\ScheduleConflictService;
use Database\Seeders\GradeScaleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicCalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_ips_and_ipk_are_calculated_deterministically_ignoring_draft_grades(): void
    {
        $sem1 = Semester::query()->create([
            'name' => 'Semester 1',
            'academic_year' => '2025/2026',
            'semester_type' => 'ganjil',
            'is_active' => false,
            'status' => 'archived',
        ]);

        $sem2 = Semester::query()->create([
            'name' => 'Semester 2',
            'academic_year' => '2025/2026',
            'semester_type' => 'genap',
            'is_active' => true,
            'status' => 'active',
        ]);

        $c1 = Course::query()->create(['semester_id' => $sem1->id, 'name' => 'Alpro', 'credits' => 4]);
        $c2 = Course::query()->create(['semester_id' => $sem1->id, 'name' => 'Kalkulus', 'credits' => 3]);
        $c3 = Course::query()->create(['semester_id' => $sem2->id, 'name' => 'Basis Data', 'credits' => 3]);
        $c4 = Course::query()->create(['semester_id' => $sem2->id, 'name' => 'Jarkom', 'credits' => 2]);

        AcademicGrade::query()->create(['course_id' => $c1->id, 'letter_grade' => 'A', 'grade_point' => 4.00, 'status' => 'final']);
        AcademicGrade::query()->create(['course_id' => $c2->id, 'letter_grade' => 'B', 'grade_point' => 3.00, 'status' => 'final']);
        AcademicGrade::query()->create(['course_id' => $c3->id, 'letter_grade' => 'AB', 'grade_point' => 3.50, 'status' => 'final']);
        // Draft grade must not be counted
        AcademicGrade::query()->create(['course_id' => $c4->id, 'letter_grade' => 'E', 'grade_point' => 0.00, 'status' => 'draft']);

        $service = app(GpaCalculatorService::class);

        $ips1 = $service->calculateSemesterIps($sem1);
        $this->assertSame(7, $ips1['counted_credits']);
        $this->assertEqualsWithDelta((4 * 4.0 + 3 * 3.0) / 7, $ips1['ips'], 0.0001);

        $ips2 = $service->calculateSemesterIps($sem2);
        $this->assertSame(3, $ips2['counted_credits']);
        $this->assertEqualsWithDelta(3.5, $ips2['ips'], 0.0001);

        $cumulative = $service->calculateCumulativeGpa();
        $this->assertSame(10, $cumulative['counted_credits']);
        $this->assertEqualsWithDelta((16.0 + 9.0 + 10.5) / 10, $cumulative['ipk'], 0.0001);
    }

    public function test_grade_scale_conversion_resolves_letter_and_point(): void
    {
        $this->seed(GradeScaleSeeder::class);
        $scale = GradeScale::query()->where('is_default', true)->firstOrFail();

        $service = app(GpaCalculatorService::class);

        $high = $service->resolveFromScale($scale, 88.5);
        $this->assertSame('A', $high['letter_grade']);
        $this->assertSame(4.0, $high['grade_point']);

        $mid = $service->resolveFromScale($scale, 76.0);
        $this->assertSame('AB', $mid['letter_grade']);
        $this->assertSame(3.5, $mid['grade_point']);

        $byLetter = $service->resolveFromScale($scale, null, 'bc');
        $this->assertSame('BC', $byLetter['letter_grade']);
        $this->assertSame(2.5, $byLetter['grade_point']);
    }

    public function test_target_gpa_simulation_calculates_required_ips_and_feasibility(): void
    {
        $sem = Semester::query()->create([
            'name' => 'Semester 1',
            'academic_year' => '2025/2026',
            'semester_type' => 'ganjil',
            'is_active' => true,
            'status' => 'active',
        ]);
        $course = Course::query()->create(['semester_id' => $sem->id, 'name' => 'Algoritma', 'credits' => 10]);
        AcademicGrade::query()->create(['course_id' => $course->id, 'letter_grade' => 'B', 'grade_point' => 3.00, 'status' => 'final']);

        $service = app(GpaCalculatorService::class);

        $achievable = $service->simulateTargetGpa(
            targetGpa: 3.40,
            plannedCourses: [['credits' => 10, 'grade_point' => 3.80]],
            maxGradePoint: 4.00,
        );

        $this->assertSame('achievable', $achievable['feasibility']);
        $this->assertEqualsWithDelta(3.80, $achievable['required_average_ips'], 0.0001);
        $this->assertEqualsWithDelta(3.40, $achievable['projected_ipk'], 0.0001);

        $impossible = $service->simulateTargetGpa(
            targetGpa: 3.90,
            plannedCourses: [['credits' => 5, 'grade_point' => 4.00]],
            maxGradePoint: 4.00,
        );

        $this->assertSame('impossible_above_max', $impossible['feasibility']);
        $this->assertGreaterThan(4.00, $impossible['required_average_ips']);
    }

    public function test_schedule_conflict_service_detects_overlapping_schedules(): void
    {
        $sem = Semester::query()->create([
            'name' => 'Semester 1',
            'academic_year' => '2026/2027',
            'semester_type' => 'ganjil',
            'is_active' => true,
            'status' => 'active',
        ]);
        $c1 = Course::query()->create(['semester_id' => $sem->id, 'name' => 'Basis Data', 'credits' => 3]);
        $c2 = Course::query()->create(['semester_id' => $sem->id, 'name' => 'PBO', 'credits' => 3]);

        $existing = ClassSchedule::query()->create([
            'course_id' => $c1->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);

        $service = app(ScheduleConflictService::class);

        // Overlapping 09:00-11:00 on Monday
        $conflicts = $service->findConflicts($sem->id, 1, '09:00', '11:00');
        $this->assertCount(1, $conflicts);

        // Adjacent 10:00-12:00 does NOT conflict
        $adjacent = $service->findConflicts($sem->id, 1, '10:00', '12:00');
        $this->assertCount(0, $adjacent);

        // Different day does NOT conflict
        $otherDay = $service->findConflicts($sem->id, 2, '08:30', '09:30');
        $this->assertCount(0, $otherDay);

        // Ignoring self when editing
        $selfIgnored = $service->findConflicts($sem->id, 1, '08:00', '10:00', ignoreScheduleId: $existing->id);
        $this->assertCount(0, $selfIgnored);

        // Creating second overlapping schedule shows both in detectAllConflictIdsInSemester
        $second = ClassSchedule::query()->create([
            'course_id' => $c2->id,
            'day_of_week' => 1,
            'start_time' => '09:30',
            'end_time' => '11:30',
        ]);

        $ids = $service->detectAllConflictIdsInSemester($sem->id);
        $this->assertEqualsCanonicalizing([$existing->id, $second->id], $ids);
    }
}
