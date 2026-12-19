<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\StoreScheduleRequest;
use App\Models\ActivityLog;
use App\Models\ClassSchedule;
use App\Models\Course;
use App\Models\Semester;
use App\Services\Academic\ScheduleConflictService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request, ScheduleConflictService $conflictService): View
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

        $viewMode = $request->input('view') === 'agenda' ? 'agenda' : 'weekly';

        $courses = $selectedSemesterId
            ? Course::query()->where('semester_id', $selectedSemesterId)->orderBy('name')->get()
            : collect();

        $schedules = $selectedSemesterId
            ? ClassSchedule::query()
                ->whereHas('course', fn ($q) => $q->where('semester_id', $selectedSemesterId))
                ->with('course')
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
            : collect();

        $conflictIds = $selectedSemesterId
            ? $conflictService->detectAllConflictIdsInSemester($selectedSemesterId)
            : [];

        return view('academic.schedules.index', [
            'semesters' => $semesters,
            'selectedSemesterId' => $selectedSemesterId,
            'viewMode' => $viewMode,
            'courses' => $courses,
            'schedules' => $schedules,
            'schedulesByDay' => $schedules->groupBy('day_of_week'),
            'conflictIds' => $conflictIds,
            'dayOptions' => ClassSchedule::dayOptions(),
        ]);
    }

    public function store(StoreScheduleRequest $request, ScheduleConflictService $conflictService): RedirectResponse
    {
        $validated = $request->validated();
        $course = Course::query()->findOrFail($validated['course_id']);

        $conflicts = $conflictService->findConflicts(
            semesterId: $course->semester_id,
            dayOfWeek: (int) $validated['day_of_week'],
            startTime: $validated['start_time'],
            endTime: $validated['end_time'],
            validFrom: $validated['valid_from'] ?? null,
            validUntil: $validated['valid_until'] ?? null,
        );

        if ($conflicts->isNotEmpty() && ! $request->boolean('allow_conflict')) {
            $summary = $conflicts->map(fn (ClassSchedule $item): string => $item->course->name.' ('.$item->formattedTimeRange().')')->implode(', ');

            return Redirect::back()
                ->withInput()
                ->withErrors([
                    'start_time' => "Jadwal bertabrakan dengan: {$summary}. Ubah jam atau centang izin simpan bentrok.",
                ]);
        }

        $schedule = ClassSchedule::query()->create([
            'course_id' => $course->id,
            'day_of_week' => (int) $validated['day_of_week'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'room' => $validated['room'] ?? null,
            'valid_from' => $validated['valid_from'] ?? null,
            'valid_until' => $validated['valid_until'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        ActivityLog::record(
            action: 'schedule.created',
            description: "Jadwal {$course->name} (".ClassSchedule::dayName($schedule->day_of_week)." {$schedule->formattedTimeRange()}) ditambahkan.",
            entityType: 'class_schedule',
            entityId: $schedule->id,
        );

        return Redirect::route('academic.schedules', ['semester_id' => $course->semester_id])
            ->with('status', 'Jadwal kuliah berhasil ditambahkan.');
    }

    public function update(StoreScheduleRequest $request, ClassSchedule $schedule, ScheduleConflictService $conflictService): RedirectResponse
    {
        $validated = $request->validated();
        $course = Course::query()->findOrFail($validated['course_id']);

        $conflicts = $conflictService->findConflicts(
            semesterId: $course->semester_id,
            dayOfWeek: (int) $validated['day_of_week'],
            startTime: $validated['start_time'],
            endTime: $validated['end_time'],
            validFrom: $validated['valid_from'] ?? null,
            validUntil: $validated['valid_until'] ?? null,
            ignoreScheduleId: $schedule->id,
        );

        if ($conflicts->isNotEmpty() && ! $request->boolean('allow_conflict')) {
            $summary = $conflicts->map(fn (ClassSchedule $item): string => $item->course->name.' ('.$item->formattedTimeRange().')')->implode(', ');

            return Redirect::back()
                ->withInput()
                ->withErrors([
                    'start_time' => "Jadwal bertabrakan dengan: {$summary}.",
                ]);
        }

        $schedule->update([
            'course_id' => $course->id,
            'day_of_week' => (int) $validated['day_of_week'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'room' => $validated['room'] ?? null,
            'valid_from' => $validated['valid_from'] ?? null,
            'valid_until' => $validated['valid_until'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        ActivityLog::record(
            action: 'schedule.updated',
            description: "Jadwal {$course->name} diperbarui.",
            entityType: 'class_schedule',
            entityId: $schedule->id,
        );

        return Redirect::route('academic.schedules', ['semester_id' => $course->semester_id])
            ->with('status', 'Jadwal kuliah berhasil diperbarui.');
    }

    public function destroy(ClassSchedule $schedule): RedirectResponse
    {
        $semesterId = $schedule->course->semester_id;
        $courseName = $schedule->course->name;

        $schedule->delete();

        ActivityLog::record(
            action: 'schedule.deleted',
            description: "Jadwal {$courseName} dihapus.",
            entityType: 'class_schedule',
        );

        return Redirect::route('academic.schedules', ['semester_id' => $semesterId])
            ->with('status', 'Jadwal kuliah dihapus.');
    }
}
