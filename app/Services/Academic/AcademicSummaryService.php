<?php

namespace App\Services\Academic;

use App\Models\ClassSchedule;
use App\Models\Semester;
use App\Models\Task;
use App\Support\Formatters;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AcademicSummaryService
{
    public function __construct(
        private readonly GpaCalculatorService $gpaCalculator,
    ) {}

    public function activeSemester(): ?Semester
    {
        return Semester::query()
            ->where('is_active', true)
            ->first();
    }

    /**
     * Get today's recurring class schedules for the active semester in the configured timezone.
     *
     * @return Collection<int, ClassSchedule>
     */
    public function todaySchedules(?Carbon $reference = null): Collection
    {
        $activeSemester = $this->activeSemester();

        if (! $activeSemester) {
            return collect();
        }

        $now = ($reference ?? Carbon::now())->copy()->setTimezone(Formatters::timezone());
        $dayOfWeek = (int) $now->isoWeekday();
        $todayDate = $now->toDateString();

        return ClassSchedule::query()
            ->where('day_of_week', $dayOfWeek)
            ->whereHas('course', fn ($q) => $q->where('semester_id', $activeSemester->id))
            ->where(function ($q) use ($todayDate): void {
                $q->whereNull('valid_from')->orWhereDate('valid_from', '<=', $todayDate);
            })
            ->where(function ($q) use ($todayDate): void {
                $q->whereNull('valid_until')->orWhereDate('valid_until', '>=', $todayDate);
            })
            ->with('course')
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Get summary data for Dashboard and Academic Overview.
     *
     * @return array{
     *     active_semester: ?Semester,
     *     active_semester_credits: int,
     *     active_semester_ips: ?float,
     *     latest_ips: ?float,
     *     latest_ips_semester: ?Semester,
     *     cumulative_ipk: ?float,
     *     counted_credits: int,
     *     today_schedules: Collection<int, ClassSchedule>,
     *     upcoming_tasks: Collection<int, Task>,
     *     overdue_tasks_count: int,
     *     due_soon_tasks_count: int
     * }
     */
    public function dashboardSummary(?Carbon $reference = null): array
    {
        $now = ($reference ?? Carbon::now())->copy()->setTimezone(Formatters::timezone());
        $activeSemester = $this->activeSemester();

        $activeSemesterCredits = $activeSemester
            ? (int) $activeSemester->courses()->sum('credits')
            : 0;

        $activeSemesterIpsData = $activeSemester
            ? $this->gpaCalculator->calculateSemesterIps($activeSemester)
            : ['ips' => null];

        $cumulative = $this->gpaCalculator->calculateCumulativeGpa();

        $latestIps = $activeSemesterIpsData['ips'];
        $latestIpsSemester = $latestIps !== null ? $activeSemester : null;

        if ($latestIps === null) {
            $semesters = Semester::query()
                ->orderByDesc('academic_year')
                ->orderByDesc('id')
                ->get();

            foreach ($semesters as $semester) {
                $ipsData = $this->gpaCalculator->calculateSemesterIps($semester);

                if ($ipsData['ips'] !== null) {
                    $latestIps = $ipsData['ips'];
                    $latestIpsSemester = $semester;
                    break;
                }
            }
        }

        $openTasks = Task::query()
            ->whereNotIn('status', ['done', 'cancelled'])
            ->with(['course', 'subtasks'])
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_at')
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
            ->get();

        $overdueCount = $openTasks->filter(fn (Task $task): bool => $task->isOverdue($now))->count();
        $dueSoonLimit = $now->copy()->addDays(7)->endOfDay();
        $dueSoonCount = $openTasks->filter(function (Task $task) use ($now, $dueSoonLimit): bool {
            return $task->due_at !== null && $task->due_at->gte($now) && $task->due_at->lte($dueSoonLimit);
        })->count();

        return [
            'active_semester' => $activeSemester,
            'active_semester_credits' => $activeSemesterCredits,
            'active_semester_ips' => $activeSemesterIpsData['ips'],
            'latest_ips' => $latestIps,
            'latest_ips_semester' => $latestIpsSemester,
            'cumulative_ipk' => $cumulative['ipk'],
            'counted_credits' => $cumulative['counted_credits'],
            'today_schedules' => $this->todaySchedules($now),
            'upcoming_tasks' => $openTasks->take(6),
            'overdue_tasks_count' => $overdueCount,
            'due_soon_tasks_count' => $dueSoonCount,
        ];
    }
}
