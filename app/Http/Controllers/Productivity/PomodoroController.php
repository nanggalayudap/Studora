<?php

namespace App\Http\Controllers\Productivity;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\PomodoroSession;
use App\Models\Task;
use App\Services\Productivity\PomodoroService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PomodoroController extends Controller
{
    public function index(PomodoroService $pomodoroService): View
    {
        $settings = $pomodoroService->getSettings();
        $activeSession = $pomodoroService->activeSession();
        $elapsedSeconds = $activeSession ? $pomodoroService->currentElapsedSeconds($activeSession) : 0;
        $remainingSeconds = $activeSession
            ? max(0, ($activeSession->planned_minutes * 60) - $elapsedSeconds)
            : ($settings->focus_minutes * 60);

        $history = PomodoroSession::query()
            ->whereIn('status', ['completed', 'cancelled'])
            ->with(['task', 'course'])
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return view('pomodoro.index', [
            'settings' => $settings,
            'activeSession' => $activeSession,
            'elapsedSeconds' => $elapsedSeconds,
            'remainingSeconds' => $remainingSeconds,
            'stats' => $pomodoroService->statistics(),
            'history' => $history,
            'tasks' => Task::query()->whereIn('status', ['todo', 'in_progress'])->orderBy('due_at')->get(),
            'courses' => Course::query()->orderBy('name')->get(),
            'sessionTypes' => PomodoroSession::typeOptions(),
        ]);
    }

    public function start(Request $request, PomodoroService $pomodoroService): RedirectResponse
    {
        $validated = $request->validate([
            'session_type' => ['required', 'string', Rule::in(array_keys(PomodoroSession::typeOptions()))],
            'task_id' => ['nullable', 'integer', 'exists:tasks,id'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $pomodoroService->startSession(
                sessionType: $validated['session_type'],
                taskId: isset($validated['task_id']) ? (int) $validated['task_id'] : null,
                courseId: isset($validated['course_id']) ? (int) $validated['course_id'] : null,
                notes: $validated['notes'] ?? null,
            );
        } catch (ValidationException $e) {
            return Redirect::back()->withErrors($e->errors());
        }

        return Redirect::route('pomodoro.index')
            ->with('status', 'Sesi Pomodoro dimulai dan tersimpan di server.');
    }

    public function pause(PomodoroSession $pomodoroSession, PomodoroService $pomodoroService): RedirectResponse
    {
        $pomodoroService->pauseSession($pomodoroSession);

        return Redirect::route('pomodoro.index')
            ->with('status', 'Sesi Pomodoro dijeda.');
    }

    public function resume(PomodoroSession $pomodoroSession, PomodoroService $pomodoroService): RedirectResponse
    {
        $pomodoroService->resumeSession($pomodoroSession);

        return Redirect::route('pomodoro.index')
            ->with('status', 'Sesi Pomodoro dilanjutkan.');
    }

    public function complete(PomodoroSession $pomodoroSession, PomodoroService $pomodoroService): RedirectResponse
    {
        $pomodoroService->completeSession($pomodoroSession);

        return Redirect::route('pomodoro.index')
            ->with('status', 'Sesi Pomodoro diselesaikan dan dicatat pada riwayat.');
    }

    public function cancel(PomodoroSession $pomodoroSession, PomodoroService $pomodoroService): RedirectResponse
    {
        $pomodoroService->cancelSession($pomodoroSession);

        return Redirect::route('pomodoro.index')
            ->with('status', 'Sesi Pomodoro dibatalkan.');
    }

    public function updateSettings(Request $request, PomodoroService $pomodoroService): RedirectResponse
    {
        $validated = $request->validate([
            'focus_minutes' => ['required', 'integer', 'min:5', 'max:120'],
            'short_break_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'long_break_minutes' => ['required', 'integer', 'min:5', 'max:90'],
            'sessions_before_long_break' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $pomodoroService->updateSettings([
            'focus_minutes' => (int) $validated['focus_minutes'],
            'short_break_minutes' => (int) $validated['short_break_minutes'],
            'long_break_minutes' => (int) $validated['long_break_minutes'],
            'sessions_before_long_break' => (int) $validated['sessions_before_long_break'],
        ]);

        return Redirect::route('pomodoro.index')
            ->with('status', 'Pengaturan durasi Pomodoro diperbarui.');
    }
}
