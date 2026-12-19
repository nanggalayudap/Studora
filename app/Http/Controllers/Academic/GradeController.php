<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\StoreGradeScaleRequest;
use App\Http\Requests\Academic\UpsertAcademicGradeRequest;
use App\Models\AcademicGrade;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\GradeScale;
use App\Models\Semester;
use App\Services\Academic\GpaCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class GradeController extends Controller
{
    public function index(Request $request, GpaCalculatorService $gpaCalculator): View
    {
        $semesters = Semester::query()
            ->orderByDesc('is_active')
            ->orderByDesc('academic_year')
            ->orderByDesc('id')
            ->get();

        $activeSemester = $semesters->firstWhere('is_active', true);
        $selectedSemesterId = $request->filled('semester_id')
            ? $request->integer('semester_id')
            : ($activeSemester?->id ?? $semesters->first()?->id);

        $selectedSemester = $selectedSemesterId ? $semesters->firstWhere('id', $selectedSemesterId) : null;

        $courses = $selectedSemester
            ? Course::query()
                ->where('semester_id', $selectedSemester->id)
                ->with('grade.gradeScale')
                ->orderBy('name')
                ->get()
            : collect();

        $gradeScales = GradeScale::query()->with('items')->orderByDesc('is_default')->orderBy('name')->get();
        $defaultScale = $gradeScales->firstWhere('is_default', true) ?? $gradeScales->first();

        $semesterIps = $selectedSemester
            ? $gpaCalculator->calculateSemesterIps($selectedSemester)
            : ['ips' => null, 'counted_credits' => 0, 'total_points' => 0.0, 'final_courses_count' => 0];

        $cumulativeGpa = $gpaCalculator->calculateCumulativeGpa();

        return view('academic.grades.index', [
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'courses' => $courses,
            'gradeScales' => $gradeScales,
            'defaultScale' => $defaultScale,
            'semesterIps' => $semesterIps,
            'cumulativeGpa' => $cumulativeGpa,
        ]);
    }

    public function upsert(
        UpsertAcademicGradeRequest $request,
        Course $course,
        GpaCalculatorService $gpaCalculator,
    ): RedirectResponse {
        $validated = $request->validated();

        $scale = isset($validated['grade_scale_id'])
            ? GradeScale::query()->find($validated['grade_scale_id'])
            : GradeScale::query()->where('is_default', true)->first();

        $numericScore = isset($validated['numeric_score']) && $validated['numeric_score'] !== ''
            ? (float) $validated['numeric_score']
            : null;
        $letterGrade = isset($validated['letter_grade']) && trim((string) $validated['letter_grade']) !== ''
            ? strtoupper(trim((string) $validated['letter_grade']))
            : null;
        $gradePoint = isset($validated['grade_point']) && $validated['grade_point'] !== ''
            ? (float) $validated['grade_point']
            : null;

        if ($scale) {
            $resolved = $gpaCalculator->resolveFromScale($scale, $numericScore, $letterGrade);

            if ($numericScore !== null && $resolved['letter_grade'] !== null) {
                $letterGrade = $resolved['letter_grade'];
                $gradePoint = $gradePoint ?? $resolved['grade_point'];
            } elseif ($letterGrade !== null && $gradePoint === null) {
                $gradePoint = $resolved['grade_point'];
            }
        }

        if ($validated['status'] === 'final' && $gradePoint === null) {
            return Redirect::back()
                ->withInput()
                ->withErrors(['grade_point' => 'Nilai berstatus Final harus memiliki bobot nilai (grade point) yang valid.']);
        }

        $grade = AcademicGrade::query()->updateOrCreate(
            ['course_id' => $course->id],
            [
                'grade_scale_id' => $scale?->id,
                'numeric_score' => $numericScore,
                'letter_grade' => $letterGrade,
                'grade_point' => $gradePoint,
                'status' => $validated['status'],
                'is_included_in_gpa' => $request->has('is_included_in_gpa')
                    ? $request->boolean('is_included_in_gpa')
                    : true,
                'notes' => $validated['notes'] ?? null,
            ],
        );

        ActivityLog::record(
            action: 'academic_grade.saved',
            description: "Nilai mata kuliah \"{$course->name}\" disimpan ({$grade->status}).",
            entityType: 'academic_grade',
            entityId: $grade->id,
        );

        return Redirect::route('academic.grades', ['semester_id' => $course->semester_id])
            ->with('status', "Nilai untuk \"{$course->name}\" berhasil disimpan.");
    }

    public function storeScale(StoreGradeScaleRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $isDefault = $request->boolean('is_default');

        DB::transaction(function () use ($validated, $isDefault): void {
            if ($isDefault) {
                GradeScale::query()->where('is_default', true)->update(['is_default' => false]);
            }

            $scale = GradeScale::query()->create([
                'name' => $validated['name'],
                'is_default' => $isDefault || ! GradeScale::query()->exists(),
            ]);

            $scale->items()->createMany($validated['items']);

            ActivityLog::record(
                action: 'grade_scale.created',
                description: "Skala nilai \"{$scale->name}\" ditambahkan.",
                entityType: 'grade_scale',
                entityId: $scale->id,
            );
        });

        return Redirect::route('academic.grades')->with('status', 'Skala nilai berhasil ditambahkan.');
    }

    public function setDefaultScale(GradeScale $gradeScale): RedirectResponse
    {
        DB::transaction(function () use ($gradeScale): void {
            GradeScale::query()->where('is_default', true)->update(['is_default' => false]);
            $gradeScale->update(['is_default' => true]);

            ActivityLog::record(
                action: 'grade_scale.default_updated',
                description: "Skala nilai \"{$gradeScale->name}\" dijadikan skala default.",
                entityType: 'grade_scale',
                entityId: $gradeScale->id,
            );
        });

        return Redirect::route('academic.grades')->with('status', "Skala \"{$gradeScale->name}\" ditetapkan sebagai default.");
    }

    public function destroyScale(GradeScale $gradeScale): RedirectResponse
    {
        if (GradeScale::query()->count() <= 1) {
            return Redirect::route('academic.grades')->withErrors([
                'scale' => 'Minimal harus tersedia satu skala nilai.',
            ]);
        }

        $name = $gradeScale->name;
        $wasDefault = $gradeScale->is_default;

        DB::transaction(function () use ($gradeScale, $wasDefault, $name): void {
            $gradeScale->delete();

            if ($wasDefault) {
                GradeScale::query()->first()?->update(['is_default' => true]);
            }

            ActivityLog::record(
                action: 'grade_scale.deleted',
                description: "Skala nilai \"{$name}\" dihapus.",
                entityType: 'grade_scale',
            );
        });

        return Redirect::route('academic.grades')->with('status', "Skala nilai \"{$name}\" dihapus.");
    }
}
