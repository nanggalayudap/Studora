<?php

namespace App\Http\Controllers\Productivity;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CalendarEvent;
use App\Models\Course;
use App\Models\PracticumClass;
use App\Models\Task;
use App\Services\Productivity\CalendarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request, CalendarService $calendarService): View
    {
        $viewMode = in_array($request->input('view'), ['month', 'week', 'agenda'], true)
            ? (string) $request->input('view')
            : 'month';

        $category = $request->filled('category') ? (string) $request->input('category') : 'all';

        try {
            $anchorDate = $request->filled('date')
                ? Carbon::parse((string) $request->input('date'))->startOfDay()
                : Carbon::now()->startOfDay();
        } catch (\Throwable) {
            $anchorDate = Carbon::now()->startOfDay();
        }

        if ($viewMode === 'month') {
            $monthCells = $calendarService->buildMonthGrid($anchorDate, $category);
            $weekDays = [];
            $agendaItems = collect();
            $prevDate = $anchorDate->copy()->startOfMonth()->subMonth()->toDateString();
            $nextDate = $anchorDate->copy()->startOfMonth()->addMonth()->toDateString();
            $periodTitle = $anchorDate->translatedFormat('F Y');
        } elseif ($viewMode === 'week') {
            $monthCells = [];
            $weekDays = $calendarService->buildWeekDays($anchorDate, $category);
            $agendaItems = collect();
            $prevDate = $anchorDate->copy()->subWeek()->toDateString();
            $nextDate = $anchorDate->copy()->addWeek()->toDateString();
            $weekStart = $anchorDate->copy()->startOfWeek(Carbon::MONDAY);
            $weekEnd = $anchorDate->copy()->endOfWeek(Carbon::SUNDAY);
            $periodTitle = $weekStart->translatedFormat('d M').' – '.$weekEnd->translatedFormat('d M Y');
        } else {
            $monthCells = [];
            $weekDays = [];
            $agendaStart = $anchorDate->copy()->startOfDay();
            $agendaEnd = $anchorDate->copy()->addDays(13)->endOfDay();
            $agendaItems = $calendarService->eventsInRange($agendaStart, $agendaEnd, $category)->groupBy('date_key');
            $prevDate = $anchorDate->copy()->subDays(14)->toDateString();
            $nextDate = $anchorDate->copy()->addDays(14)->toDateString();
            $periodTitle = 'Agenda 14 Hari ('.$agendaStart->translatedFormat('d M').' – '.$agendaEnd->translatedFormat('d M Y').')';
        }

        $editingEvent = $request->filled('edit_event')
            ? CalendarEvent::query()->find($request->integer('edit_event'))
            : null;

        return view('calendar.index', [
            'viewMode' => $viewMode,
            'category' => $category,
            'anchorDate' => $anchorDate,
            'prevDate' => $prevDate,
            'nextDate' => $nextDate,
            'periodTitle' => $periodTitle,
            'monthCells' => $monthCells,
            'weekDays' => $weekDays,
            'agendaItems' => $agendaItems,
            'editingEvent' => $editingEvent,
            'categoryOptions' => CalendarService::categoryFilterOptions(),
            'eventTypeOptions' => CalendarEvent::typeOptions(),
            'courses' => Course::query()->orderBy('name')->get(),
            'tasks' => Task::query()->whereIn('status', ['todo', 'in_progress'])->orderBy('due_at')->get(),
            'practicumClasses' => PracticumClass::query()->with('subject')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, CalendarService $calendarService): RedirectResponse
    {
        $validated = $this->validateEvent($request);

        $calendarService->createEvent($validated);

        return Redirect::route('calendar.index', [
            'view' => $request->input('redirect_view', 'month'),
            'date' => Carbon::parse($validated['starts_at'])->toDateString(),
        ])->with('status', 'Agenda baru berhasil ditambahkan ke kalender.');
    }

    public function update(Request $request, CalendarEvent $calendarEvent): RedirectResponse
    {
        $validated = $this->validateEvent($request);

        $calendarEvent->update($validated);

        ActivityLog::record(
            action: 'calendar.event_updated',
            description: "Agenda kalender \"{$calendarEvent->title}\" diperbarui.",
            entityType: 'calendar_event',
            entityId: $calendarEvent->id,
        );

        return Redirect::route('calendar.index', [
            'view' => $request->input('redirect_view', 'month'),
            'date' => $calendarEvent->starts_at->toDateString(),
        ])->with('status', 'Agenda kalender berhasil diperbarui.');
    }

    public function destroy(Request $request, CalendarEvent $calendarEvent): RedirectResponse
    {
        $title = $calendarEvent->title;
        $date = $calendarEvent->starts_at->toDateString();
        $calendarEvent->delete();

        ActivityLog::record(
            action: 'calendar.event_deleted',
            description: "Agenda kalender \"{$title}\" dihapus.",
            entityType: 'calendar_event',
        );

        return Redirect::route('calendar.index', [
            'view' => $request->input('redirect_view', 'month'),
            'date' => $date,
        ])->with('status', 'Agenda kalender dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateEvent(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'event_type' => ['required', 'string', Rule::in(array_keys(CalendarEvent::typeOptions()))],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'description' => ['nullable', 'string', 'max:2000'],
            'related_task_id' => ['nullable', 'integer', 'exists:tasks,id'],
            'related_course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'related_practicum_class_id' => ['nullable', 'integer', 'exists:practicum_classes,id'],
        ]);
    }
}
