<?php

namespace App\Services\Productivity;

use App\Models\ActivityLog;
use App\Models\Assessment;
use App\Models\CalendarEvent;
use App\Models\ClassSchedule;
use App\Models\Module;
use App\Models\Task;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class CalendarService
{
    /**
     * @return array<string, string>
     */
    public static function categoryFilterOptions(): array
    {
        return [
            'all' => 'Semua Sumber & Kategori',
            'class_schedule' => 'Jadwal Kuliah',
            'task_deadline' => 'Deadline Tugas',
            'practicum_schedule' => 'Jadwal Praktikum',
            'study_session' => 'Sesi Belajar',
            'personal' => 'Agenda Pribadi',
            'academic_event' => 'Agenda Akademik',
        ];
    }

    /**
     * Aggregate unified calendar items from canonical sources (no duplication of class schedules or tasks).
     *
     * @return Collection<int, array{
     *     uid: string,
     *     source: string,
     *     source_id: int,
     *     category: string,
     *     category_label: string,
     *     title: string,
     *     description: ?string,
     *     location: ?string,
     *     starts_at: Carbon,
     *     ends_at: ?Carbon,
     *     date_key: string,
     *     time_label: string,
     *     is_editable: bool,
     *     is_completed: bool,
     *     route_url: ?string,
     *     event_model: ?CalendarEvent
     * }>
     */
    public function eventsInRange(Carbon $rangeStart, Carbon $rangeEnd, ?string $categoryFilter = null): Collection
    {
        $start = $rangeStart->copy()->startOfDay();
        $end = $rangeEnd->copy()->endOfDay();
        $items = collect();

        $wants = static function (string $category) use ($categoryFilter): bool {
            return $categoryFilter === null || $categoryFilter === '' || $categoryFilter === 'all' || $categoryFilter === $category;
        };

        // 1. Canonical Class Schedules (active semester courses, expanded without duplicating rows)
        if ($wants('class_schedule')) {
            $schedules = ClassSchedule::query()
                ->whereHas('course.semester', fn ($q) => $q->where('is_active', true))
                ->with('course')
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get();

            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $isoDay = (int) $cursor->dayOfWeekIso;

                foreach ($schedules as $schedule) {
                    if ((int) $schedule->day_of_week !== $isoDay) {
                        continue;
                    }

                    if ($schedule->valid_from !== null && $cursor->lt($schedule->valid_from->copy()->startOfDay())) {
                        continue;
                    }

                    if ($schedule->valid_until !== null && $cursor->gt($schedule->valid_until->copy()->endOfDay())) {
                        continue;
                    }

                    $startsAt = Carbon::parse($cursor->toDateString().' '.substr((string) $schedule->start_time, 0, 8));
                    $endsAt = $schedule->end_time
                        ? Carbon::parse($cursor->toDateString().' '.substr((string) $schedule->end_time, 0, 8))
                        : null;

                    $items->push([
                        'uid' => 'cs-'.$schedule->id.'-'.$cursor->toDateString(),
                        'source' => 'class_schedule',
                        'source_id' => $schedule->id,
                        'category' => 'class_schedule',
                        'category_label' => 'Jadwal Kuliah',
                        'title' => ($schedule->course->code ? $schedule->course->code.' — ' : '').$schedule->course->name,
                        'description' => $schedule->notes,
                        'location' => $schedule->room,
                        'starts_at' => $startsAt,
                        'ends_at' => $endsAt,
                        'date_key' => $startsAt->toDateString(),
                        'time_label' => $startsAt->format('H:i').($endsAt ? ' – '.$endsAt->format('H:i') : ''),
                        'is_editable' => false,
                        'is_completed' => false,
                        'route_url' => route('academic.schedules'),
                        'event_model' => null,
                    ]);
                }

                $cursor->addDay();
            }
        }

        // 2. Canonical Tasks (deadlines inside range)
        if ($wants('task_deadline')) {
            $tasks = Task::query()
                ->whereNotNull('due_at')
                ->whereBetween('due_at', [$start, $end])
                ->where('status', '!=', 'cancelled')
                ->with('course')
                ->orderBy('due_at')
                ->get();

            foreach ($tasks as $task) {
                $startsAt = $task->due_at->copy();
                $items->push([
                    'uid' => 'task-'.$task->id,
                    'source' => 'task_deadline',
                    'source_id' => $task->id,
                    'category' => 'task_deadline',
                    'category_label' => 'Deadline Tugas',
                    'title' => $task->title,
                    'description' => $task->course ? 'Mata kuliah: '.$task->course->name : $task->description,
                    'location' => null,
                    'starts_at' => $startsAt,
                    'ends_at' => null,
                    'date_key' => $startsAt->toDateString(),
                    'time_label' => $startsAt->format('H:i'),
                    'is_editable' => false,
                    'is_completed' => $task->status === 'done',
                    'route_url' => route('tasks.index'),
                    'event_model' => null,
                ]);
            }
        }

        // 3. Canonical Practicum Modules & Assessments with scheduled_at inside range
        if ($wants('practicum_schedule')) {
            $modules = Module::query()
                ->whereNotNull('scheduled_at')
                ->whereBetween('scheduled_at', [$start->toDateString(), $end->toDateString()])
                ->whereHas('practicumClass.subject.period', fn ($q) => $q->whereIn('status', ['active', 'planned']))
                ->with('practicumClass.subject')
                ->get();

            foreach ($modules as $module) {
                $startsAt = $module->scheduled_at->copy()->setTime(9, 0);
                $items->push([
                    'uid' => 'mod-'.$module->id,
                    'source' => 'practicum_module',
                    'source_id' => $module->id,
                    'category' => 'practicum_schedule',
                    'category_label' => 'Praktikum (Modul)',
                    'title' => "{$module->practicumClass->name}: Modul {$module->module_number} — {$module->name}",
                    'description' => $module->practicumClass->subject->name,
                    'location' => $module->practicumClass->room,
                    'starts_at' => $startsAt,
                    'ends_at' => null,
                    'date_key' => $startsAt->toDateString(),
                    'time_label' => $module->practicumClass->schedule_text ?: 'Terjadwal',
                    'is_editable' => false,
                    'is_completed' => $module->status === 'completed',
                    'route_url' => route('practicum.modules', ['class_id' => $module->practicum_class_id]),
                    'event_model' => null,
                ]);
            }

            $assessments = Assessment::query()
                ->whereNotNull('scheduled_at')
                ->whereBetween('scheduled_at', [$start->toDateString(), $end->toDateString()])
                ->where('status', 'active')
                ->whereHas('practicumClass.subject.period', fn ($q) => $q->whereIn('status', ['active', 'planned']))
                ->with('practicumClass.subject')
                ->get();

            foreach ($assessments as $assessment) {
                $startsAt = $assessment->scheduled_at->copy()->setTime(10, 0);
                $items->push([
                    'uid' => 'ass-'.$assessment->id,
                    'source' => 'practicum_assessment',
                    'source_id' => $assessment->id,
                    'category' => 'practicum_schedule',
                    'category_label' => 'Praktikum ('.$assessment->typeLabel().')',
                    'title' => "{$assessment->practicumClass->name}: {$assessment->name}",
                    'description' => $assessment->practicumClass->subject->name,
                    'location' => $assessment->practicumClass->room,
                    'starts_at' => $startsAt,
                    'ends_at' => null,
                    'date_key' => $startsAt->toDateString(),
                    'time_label' => $assessment->typeLabel(),
                    'is_editable' => false,
                    'is_completed' => false,
                    'route_url' => route('practicum.scores', ['class_id' => $assessment->practicum_class_id]),
                    'event_model' => null,
                ]);
            }
        }

        // 4. Custom Calendar Events (personal, study_session, practicum_schedule, academic_event)
        $events = CalendarEvent::query()
            ->where('starts_at', '<=', $end)
            ->where(function ($q) use ($start): void {
                $q->where('ends_at', '>=', $start)->orWhere(function ($sub) use ($start): void {
                    $sub->whereNull('ends_at')->where('starts_at', '>=', $start);
                });
            })
            ->when(
                $categoryFilter !== null && $categoryFilter !== '' && $categoryFilter !== 'all',
                fn ($q) => $q->where('event_type', $categoryFilter),
            )
            ->with(['relatedTask', 'relatedCourse', 'relatedPracticumClass'])
            ->orderBy('starts_at')
            ->get();

        foreach ($events as $event) {
            $startsAt = $event->starts_at->copy();
            $endsAt = $event->ends_at?->copy();

            $items->push([
                'uid' => 'ce-'.$event->id,
                'source' => 'calendar_event',
                'source_id' => $event->id,
                'category' => $event->event_type,
                'category_label' => $event->typeLabel(),
                'title' => $event->title,
                'description' => $event->description,
                'location' => $event->relatedPracticumClass?->room,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'date_key' => $startsAt->toDateString(),
                'time_label' => $startsAt->format('H:i').($endsAt ? ' – '.$endsAt->format('H:i') : ''),
                'is_editable' => true,
                'is_completed' => false,
                'route_url' => null,
                'event_model' => $event,
            ]);
        }

        return $items->sortBy(fn (array $item): int => $item['starts_at']->getTimestamp())->values();
    }

    /**
     * Build monthly calendar grid cells (Monday–Sunday) populated with events.
     *
     * @return array<int, array{date: Carbon, in_month: bool, is_today: bool, items: Collection<int, array<string, mixed>>}>
     */
    public function buildMonthGrid(Carbon $anchorMonth, ?string $categoryFilter = null): array
    {
        $monthStart = $anchorMonth->copy()->startOfMonth();
        $monthEnd = $anchorMonth->copy()->endOfMonth();

        $gridStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);

        $grouped = $this->eventsInRange($gridStart, $gridEnd, $categoryFilter)->groupBy('date_key');
        $todayKey = Carbon::now()->toDateString();

        $cells = [];
        $cursor = $gridStart->copy();
        while ($cursor->lte($gridEnd)) {
            $key = $cursor->toDateString();
            $cells[] = [
                'date' => $cursor->copy(),
                'in_month' => $cursor->month === $anchorMonth->month,
                'is_today' => $key === $todayKey,
                'items' => $grouped->get($key, collect()),
            ];
            $cursor->addDay();
        }

        return $cells;
    }

    /**
     * Build 7-day weekly columns (Monday–Sunday) populated with events.
     *
     * @return array<int, array{date: Carbon, is_today: bool, items: Collection<int, array<string, mixed>>}>
     */
    public function buildWeekDays(Carbon $anchorDate, ?string $categoryFilter = null): array
    {
        $weekStart = $anchorDate->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $anchorDate->copy()->endOfWeek(Carbon::SUNDAY);

        $grouped = $this->eventsInRange($weekStart, $weekEnd, $categoryFilter)->groupBy('date_key');
        $todayKey = Carbon::now()->toDateString();

        $days = [];
        $cursor = $weekStart->copy();
        while ($cursor->lte($weekEnd)) {
            $key = $cursor->toDateString();
            $days[] = [
                'date' => $cursor->copy(),
                'is_today' => $key === $todayKey,
                'items' => $grouped->get($key, collect()),
            ];
            $cursor->addDay();
        }

        return $days;
    }

    public function createEvent(array $data): CalendarEvent
    {
        $event = CalendarEvent::query()->create($data);

        ActivityLog::record(
            action: 'calendar.event_created',
            description: "Agenda kalender \"{$event->title}\" ({$event->typeLabel()}) ditambahkan.",
            entityType: 'calendar_event',
            entityId: $event->id,
        );

        return $event;
    }
}
