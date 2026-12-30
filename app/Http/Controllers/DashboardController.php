<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Services\Academic\AcademicSummaryService;
use App\Services\Practicum\PracticumOverviewService;
use App\Services\Productivity\PomodoroService;
use App\Support\Formatters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the primary Studora dashboard.
     */
    public function __invoke(
        Request $request,
        AcademicSummaryService $academicSummary,
        PracticumOverviewService $practicumOverview,
        PomodoroService $pomodoroService,
    ): View {
        $aiEnabled = (bool) AppSetting::getValue('ai_enabled', false);
        $openRouterConfigured = filled(config('services.openrouter.api_key'));

        $recentActivities = Schema::hasTable('activity_logs')
            ? ActivityLog::query()->latest('created_at')->limit(6)->get()
            : collect();

        $summary = $academicSummary->dashboardSummary();
        $practicumSummary = $practicumOverview->summary();
        $pomodoroStats = Schema::hasTable('pomodoro_sessions')
            ? $pomodoroService->statistics()
            : ['today_focus_sessions' => 0, 'today_focus_minutes' => 0, 'week_focus_minutes' => 0];

        return view('dashboard', [
            'user' => $request->user(),
            'greeting' => Formatters::greeting(),
            'todayFormatted' => Formatters::fullDate(),
            'aiEnabled' => $aiEnabled,
            'openRouterConfigured' => $openRouterConfigured,
            'recentActivities' => $recentActivities,
            'summary' => $summary,
            'practicumSummary' => $practicumSummary,
            'pomodoroStats' => $pomodoroStats,
        ]);
    }
}
