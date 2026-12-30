<?php

namespace App\Services\Productivity;

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\PomodoroSession;
use App\Models\PomodoroSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PomodoroService
{
    public function getSettings(): PomodoroSetting
    {
        return PomodoroSetting::current();
    }

    /**
     * @param  array{focus_minutes: int, short_break_minutes: int, long_break_minutes: int, sessions_before_long_break: int}  $data
     */
    public function updateSettings(array $data): PomodoroSetting
    {
        return DB::transaction(function () use ($data): PomodoroSetting {
            $setting = $this->getSettings();
            $setting->update($data);

            AppSetting::setValue('pomodoro_focus_minutes', (int) $data['focus_minutes'], 'integer');
            AppSetting::setValue('pomodoro_short_break_minutes', (int) $data['short_break_minutes'], 'integer');
            AppSetting::setValue('pomodoro_long_break_minutes', (int) $data['long_break_minutes'], 'integer');
            AppSetting::setValue('pomodoro_sessions_before_long_break', (int) $data['sessions_before_long_break'], 'integer');

            return $setting->fresh();
        });
    }

    public function activeSession(): ?PomodoroSession
    {
        return PomodoroSession::query()
            ->whereIn('status', ['running', 'paused'])
            ->with(['task', 'course'])
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Compute current elapsed seconds consistently from persisted timestamps.
     */
    public function currentElapsedSeconds(PomodoroSession $session, ?Carbon $now = null): int
    {
        $referenceNow = $now ?? Carbon::now();

        if ($session->status !== 'running') {
            return (int) $session->duration_seconds;
        }

        $anchor = $session->duration_seconds > 0
            ? ($session->updated_at ?? $session->started_at)
            : $session->started_at;

        $delta = max(0, (int) $anchor->diffInSeconds($referenceNow, false));

        return (int) $session->duration_seconds + $delta;
    }

    /**
     * @throws ValidationException
     */
    public function startSession(
        string $sessionType = 'focus',
        ?int $taskId = null,
        ?int $courseId = null,
        ?string $notes = null,
    ): PomodoroSession {
        if ($this->activeSession() !== null) {
            throw ValidationException::withMessages([
                'session' => 'Masih ada sesi Pomodoro yang aktif. Selesaikan atau batalkan sesi sebelumnya terlebih dahulu.',
            ]);
        }

        $settings = $this->getSettings();
        $plannedMinutes = match ($sessionType) {
            'focus' => $settings->focus_minutes,
            'short_break' => $settings->short_break_minutes,
            'long_break' => $settings->long_break_minutes,
            default => throw ValidationException::withMessages([
                'session_type' => 'Jenis sesi Pomodoro tidak valid.',
            ]),
        };

        $now = Carbon::now();

        $session = PomodoroSession::query()->create([
            'task_id' => $taskId,
            'course_id' => $courseId,
            'session_type' => $sessionType,
            'planned_minutes' => $plannedMinutes,
            'started_at' => $now,
            'ended_at' => null,
            'duration_seconds' => 0,
            'status' => 'running',
            'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
        ]);

        return $session->load(['task', 'course']);
    }

    public function pauseSession(PomodoroSession $session): PomodoroSession
    {
        if ($session->status !== 'running') {
            return $session;
        }

        $now = Carbon::now();
        $elapsed = $this->currentElapsedSeconds($session, $now);

        $session->update([
            'duration_seconds' => $elapsed,
            'status' => 'paused',
        ]);

        return $session->fresh(['task', 'course']);
    }

    public function resumeSession(PomodoroSession $session): PomodoroSession
    {
        if ($session->status !== 'paused') {
            return $session;
        }

        $session->status = 'running';
        $session->updated_at = Carbon::now();
        $session->save();

        return $session->fresh(['task', 'course']);
    }

    public function completeSession(PomodoroSession $session): PomodoroSession
    {
        if (in_array($session->status, ['completed', 'cancelled'], true)) {
            return $session;
        }

        $now = Carbon::now();
        $elapsed = $this->currentElapsedSeconds($session, $now);

        $session->update([
            'ended_at' => $now,
            'duration_seconds' => $elapsed,
            'status' => 'completed',
        ]);

        ActivityLog::record(
            action: 'pomodoro.completed',
            description: "Sesi Pomodoro ({$session->typeLabel()}) selesai (".round($elapsed / 60, 1).' menit).',
            entityType: 'pomodoro_session',
            entityId: $session->id,
        );

        return $session->fresh(['task', 'course']);
    }

    public function cancelSession(PomodoroSession $session): PomodoroSession
    {
        if (in_array($session->status, ['completed', 'cancelled'], true)) {
            return $session;
        }

        $now = Carbon::now();
        $elapsed = $this->currentElapsedSeconds($session, $now);

        $session->update([
            'ended_at' => $now,
            'duration_seconds' => $elapsed,
            'status' => 'cancelled',
        ]);

        return $session->fresh(['task', 'course']);
    }

    /**
     * Compute daily and weekly focus statistics.
     *
     * @return array{
     *     today_focus_sessions: int,
     *     today_focus_minutes: int,
     *     week_focus_sessions: int,
     *     week_focus_minutes: int,
     *     cycle_completed: int,
     *     cycle_target: int,
     *     suggested_next_type: string,
     *     daily_breakdown: Collection<int, array{date_label: string, sessions: int, minutes: int}>
     * }
     */
    public function statistics(): array
    {
        $settings = $this->getSettings();
        $now = Carbon::now();
        $todayStart = $now->copy()->startOfDay();
        $weekStart = $now->copy()->startOfWeek(Carbon::MONDAY);

        $recentCompleted = PomodoroSession::query()
            ->where('status', 'completed')
            ->where('session_type', 'focus')
            ->where('started_at', '>=', $weekStart->copy()->subDays(7))
            ->get();

        $todaySessions = $recentCompleted->filter(
            fn (PomodoroSession $s): bool => $s->started_at->gte($todayStart),
        );

        $weekSessions = $recentCompleted->filter(
            fn (PomodoroSession $s): bool => $s->started_at->gte($weekStart),
        );

        $todayCount = $todaySessions->count();
        $todayMinutes = (int) round($todaySessions->sum('duration_seconds') / 60);
        $weekCount = $weekSessions->count();
        $weekMinutes = (int) round($weekSessions->sum('duration_seconds') / 60);

        $target = max(1, $settings->sessions_before_long_break);
        $cycleCompleted = $todayCount % $target;
        $suggestedNext = ($todayCount > 0 && $cycleCompleted === 0) ? 'long_break' : 'short_break';

        $dailyBreakdown = collect();
        for ($i = 6; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i)->startOfDay();
            $dayKey = $day->toDateString();
            $matching = $recentCompleted->filter(
                fn (PomodoroSession $s): bool => $s->started_at->toDateString() === $dayKey,
            );

            $dailyBreakdown->push([
                'date_label' => $day->translatedFormat('D, d M'),
                'sessions' => $matching->count(),
                'minutes' => (int) round($matching->sum('duration_seconds') / 60),
            ]);
        }

        return [
            'today_focus_sessions' => $todayCount,
            'today_focus_minutes' => $todayMinutes,
            'week_focus_sessions' => $weekCount,
            'week_focus_minutes' => $weekMinutes,
            'cycle_completed' => $cycleCompleted,
            'cycle_target' => $target,
            'suggested_next_type' => $suggestedNext,
            'daily_breakdown' => $dailyBreakdown,
        ];
    }
}
