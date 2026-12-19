<?php

namespace App\Services\Academic;

use App\Models\ClassSchedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ScheduleConflictService
{
    /**
     * Find conflicting schedules within the same semester, weekday, overlapping time, and overlapping validity dates.
     *
     * @return Collection<int, ClassSchedule>
     */
    public function findConflicts(
        int $semesterId,
        int $dayOfWeek,
        string $startTime,
        string $endTime,
        ?string $validFrom = null,
        ?string $validUntil = null,
        ?int $ignoreScheduleId = null,
    ): Collection {
        $normalizedStart = $this->normalizeTime($startTime);
        $normalizedEnd = $this->normalizeTime($endTime);

        $candidates = ClassSchedule::query()
            ->where('day_of_week', $dayOfWeek)
            ->when($ignoreScheduleId !== null, fn ($q) => $q->where('id', '!=', $ignoreScheduleId))
            ->whereHas('course', fn ($q) => $q->where('semester_id', $semesterId))
            ->with('course')
            ->orderBy('start_time')
            ->get();

        return $candidates->filter(function (ClassSchedule $existing) use ($normalizedStart, $normalizedEnd, $validFrom, $validUntil): bool {
            $existingStart = $this->normalizeTime((string) $existing->start_time);
            $existingEnd = $this->normalizeTime((string) $existing->end_time);

            $timeOverlaps = $existingStart < $normalizedEnd && $existingEnd > $normalizedStart;

            if (! $timeOverlaps) {
                return false;
            }

            return $this->dateRangesOverlap(
                $existing->valid_from?->toDateString(),
                $existing->valid_until?->toDateString(),
                $validFrom,
                $validUntil,
            );
        })->values();
    }

    /**
     * Return IDs of all schedules in a semester that overlap with at least one other schedule.
     *
     * @return array<int, int>
     */
    public function detectAllConflictIdsInSemester(int $semesterId): array
    {
        $schedules = ClassSchedule::query()
            ->whereHas('course', fn ($q) => $q->where('semester_id', $semesterId))
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        $conflictIds = [];

        foreach ($schedules as $i => $first) {
            foreach ($schedules->slice($i + 1) as $second) {
                if ($first->day_of_week !== $second->day_of_week) {
                    continue;
                }

                $firstStart = $this->normalizeTime((string) $first->start_time);
                $firstEnd = $this->normalizeTime((string) $first->end_time);
                $secondStart = $this->normalizeTime((string) $second->start_time);
                $secondEnd = $this->normalizeTime((string) $second->end_time);

                if ($firstStart < $secondEnd && $firstEnd > $secondStart
                    && $this->dateRangesOverlap(
                        $first->valid_from?->toDateString(),
                        $first->valid_until?->toDateString(),
                        $second->valid_from?->toDateString(),
                        $second->valid_until?->toDateString(),
                    )) {
                    $conflictIds[$first->id] = $first->id;
                    $conflictIds[$second->id] = $second->id;
                }
            }
        }

        return array_values($conflictIds);
    }

    private function normalizeTime(string $time): string
    {
        return strlen($time) === 5 ? $time.':00' : substr($time, 0, 8);
    }

    private function dateRangesOverlap(?string $aStart, ?string $aEnd, ?string $bStart, ?string $bEnd): bool
    {
        $startA = $aStart ? Carbon::parse($aStart)->startOfDay() : null;
        $endA = $aEnd ? Carbon::parse($aEnd)->endOfDay() : null;
        $startB = $bStart ? Carbon::parse($bStart)->startOfDay() : null;
        $endB = $bEnd ? Carbon::parse($bEnd)->endOfDay() : null;

        if ($startA !== null && $endB !== null && $startA->gt($endB)) {
            return false;
        }

        if ($endA !== null && $startB !== null && $endA->lt($startB)) {
            return false;
        }

        return true;
    }
}
