<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\StoreCourseRequest;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $semesters = Semester::query()
            ->orderByDesc('is_active')
            ->orderByDesc('academic_year')
            ->orderByDesc('id')
            ->get();

        $activeSemester = $semesters->firstWhere('is_active', true);
        $selectedSemesterId = $request->filled('semester_id')
            ? $request->integer('semester_id')
            : ($request->has('semester_id') ? null : $activeSemester?->id);

        $search = trim((string) $request->input('q', ''));

        $courses = Course::query()
            ->with(['semester', 'grade', 'schedules'])
            ->when($selectedSemesterId, fn ($q) => $q->where('semester_id', $selectedSemesterId))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('lecturer', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $totalCredits = (int) Course::query()
            ->when($selectedSemesterId, fn ($q) => $q->where('semester_id', $selectedSemesterId))
            ->sum('credits');

        return view('academic.courses.index', [
            'semesters' => $semesters,
            'selectedSemesterId' => $selectedSemesterId,
            'search' => $search,
            'courses' => $courses,
            'totalCredits' => $totalCredits,
        ]);
    }

    public function show(Course $course): View
    {
        $course->load([
            'semester',
            'schedules',
            'grade.gradeScale',
            'tasks.subtasks',
        ]);

        return view('academic.courses.show', [
            'course' => $course,
        ]);
    }

    public function store(StoreCourseRequest $request): RedirectResponse
    {
        $course = Course::query()->create($request->validated());

        ActivityLog::record(
            action: 'course.created',
            description: "Mata kuliah \"{$course->name}\" ({$course->credits} SKS) ditambahkan.",
            entityType: 'course',
            entityId: $course->id,
        );

        return Redirect::route('academic.courses', ['semester_id' => $course->semester_id])
            ->with('status', 'Mata kuliah berhasil ditambahkan.');
    }

    public function update(StoreCourseRequest $request, Course $course): RedirectResponse
    {
        $course->update($request->validated());

        ActivityLog::record(
            action: 'course.updated',
            description: "Mata kuliah \"{$course->name}\" diperbarui.",
            entityType: 'course',
            entityId: $course->id,
        );

        return Redirect::route('academic.courses', ['semester_id' => $course->semester_id])
            ->with('status', 'Mata kuliah berhasil diperbarui.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        $semesterId = $course->semester_id;
        $name = $course->name;

        DB::transaction(function () use ($course, $name): void {
            $course->delete();

            ActivityLog::record(
                action: 'course.deleted',
                description: "Mata kuliah \"{$name}\" dihapus.",
                entityType: 'course',
            );
        });

        return Redirect::route('academic.courses', ['semester_id' => $semesterId])
            ->with('status', "Mata kuliah \"{$name}\" dihapus.");
    }
}
