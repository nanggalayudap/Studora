<?php

use App\Http\Controllers\Academic\CourseController;
use App\Http\Controllers\Academic\GpaTargetController;
use App\Http\Controllers\Academic\GradeController;
use App\Http\Controllers\Academic\OverviewController;
use App\Http\Controllers\Academic\ScheduleController;
use App\Http\Controllers\Academic\SemesterController;
use App\Http\Controllers\AI\AiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Practicum\AdjustmentController as PracticumAdjustmentController;
use App\Http\Controllers\Practicum\AnalyticsController as PracticumAnalyticsController;
use App\Http\Controllers\Practicum\ClassController as PracticumClassController;
use App\Http\Controllers\Practicum\ExportController as PracticumExportController;
use App\Http\Controllers\Practicum\GradingController as PracticumGradingController;
use App\Http\Controllers\Practicum\ModuleController as PracticumModuleController;
use App\Http\Controllers\Practicum\OverviewController as PracticumOverviewController;
use App\Http\Controllers\Practicum\PeriodController as PracticumPeriodController;
use App\Http\Controllers\Practicum\PracticantController;
use App\Http\Controllers\Practicum\ScoreController as PracticumScoreController;
use App\Http\Controllers\Practicum\SubjectController as PracticumSubjectController;
use App\Http\Controllers\Productivity\CalendarController;
use App\Http\Controllers\Productivity\PomodoroController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TaskController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): RedirectResponse {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('academic')->name('academic.')->group(function (): void {
        Route::get('/overview', OverviewController::class)->name('overview');

        Route::get('/semesters', [SemesterController::class, 'index'])->name('semesters');
        Route::post('/semesters', [SemesterController::class, 'store'])->name('semesters.store');
        Route::put('/semesters/{semester}', [SemesterController::class, 'update'])->name('semesters.update');
        Route::patch('/semesters/{semester}/activate', [SemesterController::class, 'activate'])->name('semesters.activate');
        Route::patch('/semesters/{semester}/archive', [SemesterController::class, 'archive'])->name('semesters.archive');
        Route::delete('/semesters/{semester}', [SemesterController::class, 'destroy'])->name('semesters.destroy');

        Route::get('/courses', [CourseController::class, 'index'])->name('courses');
        Route::post('/courses', [CourseController::class, 'store'])->name('courses.store');
        Route::get('/courses/{course}', [CourseController::class, 'show'])->name('courses.show');
        Route::put('/courses/{course}', [CourseController::class, 'update'])->name('courses.update');
        Route::delete('/courses/{course}', [CourseController::class, 'destroy'])->name('courses.destroy');

        Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules');
        Route::post('/schedules', [ScheduleController::class, 'store'])->name('schedules.store');
        Route::put('/schedules/{schedule}', [ScheduleController::class, 'update'])->name('schedules.update');
        Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');

        Route::get('/grades', [GradeController::class, 'index'])->name('grades');
        Route::put('/grades/{course}', [GradeController::class, 'upsert'])->name('grades.upsert');
        Route::post('/grade-scales', [GradeController::class, 'storeScale'])->name('grade-scales.store');
        Route::patch('/grade-scales/{gradeScale}/default', [GradeController::class, 'setDefaultScale'])->name('grade-scales.default');
        Route::delete('/grade-scales/{gradeScale}', [GradeController::class, 'destroyScale'])->name('grade-scales.destroy');

        Route::get('/gpa-target', [GpaTargetController::class, 'index'])->name('gpa-target');
        Route::post('/gpa-target', [GpaTargetController::class, 'saveTarget'])->name('gpa-target.save');
    });

    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
    Route::post('/tasks/{task}/subtasks', [TaskController::class, 'storeSubtask'])->name('tasks.subtasks.store');
    Route::patch('/subtasks/{subtask}/toggle', [TaskController::class, 'toggleSubtask'])->name('subtasks.toggle');
    Route::delete('/subtasks/{subtask}', [TaskController::class, 'destroySubtask'])->name('subtasks.destroy');

    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::post('/calendar/events', [CalendarController::class, 'store'])->name('calendar.store');
    Route::put('/calendar/events/{calendarEvent}', [CalendarController::class, 'update'])->name('calendar.update');
    Route::delete('/calendar/events/{calendarEvent}', [CalendarController::class, 'destroy'])->name('calendar.destroy');

    Route::prefix('practicum')->name('practicum.')->group(function (): void {
        Route::get('/overview', PracticumOverviewController::class)->name('overview');

        Route::get('/periods', [PracticumPeriodController::class, 'index'])->name('periods');
        Route::post('/periods', [PracticumPeriodController::class, 'store'])->name('periods.store');
        Route::put('/periods/{period}', [PracticumPeriodController::class, 'update'])->name('periods.update');
        Route::patch('/periods/{period}/archive', [PracticumPeriodController::class, 'archive'])->name('periods.archive');
        Route::delete('/periods/{period}', [PracticumPeriodController::class, 'destroy'])->name('periods.destroy');

        Route::get('/subjects', [PracticumSubjectController::class, 'index'])->name('subjects');
        Route::post('/subjects', [PracticumSubjectController::class, 'store'])->name('subjects.store');
        Route::put('/subjects/{subject}', [PracticumSubjectController::class, 'update'])->name('subjects.update');
        Route::delete('/subjects/{subject}', [PracticumSubjectController::class, 'destroy'])->name('subjects.destroy');

        Route::get('/classes', [PracticumClassController::class, 'index'])->name('classes');
        Route::post('/classes', [PracticumClassController::class, 'store'])->name('classes.store');
        Route::get('/classes/{practicumClass}', [PracticumClassController::class, 'show'])->name('classes.show');
        Route::put('/classes/{practicumClass}', [PracticumClassController::class, 'update'])->name('classes.update');
        Route::delete('/classes/{practicumClass}', [PracticumClassController::class, 'destroy'])->name('classes.destroy');
        Route::post('/classes/{practicumClass}/enroll-existing', [PracticumClassController::class, 'enrollExisting'])->name('classes.enroll-existing');
        Route::post('/classes/{practicumClass}/enroll-manual', [PracticumClassController::class, 'enrollManual'])->name('classes.enroll-manual');
        Route::post('/classes/{practicumClass}/bulk-enroll', [PracticumClassController::class, 'bulkEnroll'])->name('classes.bulk-enroll');
        Route::patch('/enrollments/{enrollment}/status', [PracticumClassController::class, 'updateEnrollmentStatus'])->name('enrollments.status');
        Route::delete('/enrollments/{enrollment}', [PracticumClassController::class, 'unenroll'])->name('enrollments.destroy');

        Route::get('/practicants', [PracticantController::class, 'index'])->name('practicants');
        Route::post('/practicants', [PracticantController::class, 'store'])->name('practicants.store');
        Route::post('/practicants/bulk', [PracticantController::class, 'bulkStore'])->name('practicants.bulk');
        Route::put('/practicants/{practicant}', [PracticantController::class, 'update'])->name('practicants.update');
        Route::delete('/practicants/{practicant}', [PracticantController::class, 'destroy'])->name('practicants.destroy');

        Route::get('/modules', [PracticumModuleController::class, 'index'])->name('modules');
        Route::post('/modules', [PracticumModuleController::class, 'storeModule'])->name('modules.store');
        Route::put('/modules/{module}', [PracticumModuleController::class, 'updateModule'])->name('modules.update');
        Route::patch('/modules/{module}/move', [PracticumModuleController::class, 'moveModule'])->name('modules.move');
        Route::delete('/modules/{module}', [PracticumModuleController::class, 'destroyModule'])->name('modules.destroy');
        Route::post('/assessments', [PracticumModuleController::class, 'storeAssessment'])->name('assessments.store');
        Route::put('/assessments/{assessment}', [PracticumModuleController::class, 'updateAssessment'])->name('assessments.update');
        Route::delete('/assessments/{assessment}', [PracticumModuleController::class, 'destroyAssessment'])->name('assessments.destroy');
        Route::post('/classes/{practicumClass}/copy-structure', [PracticumModuleController::class, 'copyStructure'])->name('classes.copy-structure');

        Route::get('/scores', [PracticumScoreController::class, 'index'])->name('scores');

        Route::get('/grading', [PracticumGradingController::class, 'index'])->name('grading');
        Route::post('/classes/{practicumClass}/grade-configurations', [PracticumGradingController::class, 'storeConfiguration'])->name('grading.store');
        Route::patch('/grade-configurations/{configuration}/activate', [PracticumGradingController::class, 'activateConfiguration'])->name('grading.activate');
        Route::post('/classes/{practicumClass}/finalize-grades', [PracticumGradingController::class, 'finalize'])->name('grading.finalize');

        Route::get('/analytics', PracticumAnalyticsController::class)->name('analytics');

        Route::get('/adjustments', [PracticumAdjustmentController::class, 'index'])->name('adjustments');
        Route::post('/classes/{practicumClass}/adjustments', [PracticumAdjustmentController::class, 'simulate'])->name('adjustments.simulate');
        Route::patch('/adjustments/{adjustmentRun}/apply', [PracticumAdjustmentController::class, 'apply'])->name('adjustments.apply');

        Route::get('/exports', [PracticumExportController::class, 'index'])->name('exports');
        Route::get('/exports/download', [PracticumExportController::class, 'download'])->name('exports.download');
    });

    Route::get('/pomodoro', [PomodoroController::class, 'index'])->name('pomodoro.index');
    Route::post('/pomodoro/start', [PomodoroController::class, 'start'])->name('pomodoro.start');
    Route::patch('/pomodoro/{pomodoroSession}/pause', [PomodoroController::class, 'pause'])->name('pomodoro.pause');
    Route::patch('/pomodoro/{pomodoroSession}/resume', [PomodoroController::class, 'resume'])->name('pomodoro.resume');
    Route::patch('/pomodoro/{pomodoroSession}/complete', [PomodoroController::class, 'complete'])->name('pomodoro.complete');
    Route::patch('/pomodoro/{pomodoroSession}/cancel', [PomodoroController::class, 'cancel'])->name('pomodoro.cancel');
    Route::put('/pomodoro/settings', [PomodoroController::class, 'updateSettings'])->name('pomodoro.settings.update');

    Route::get('/studora-ai', [AiController::class, 'index'])->name('ai.index');
    Route::post('/studora-ai/conversations', [AiController::class, 'storeConversation'])->name('ai.conversations.store');
    Route::delete('/studora-ai/conversations/clear', [AiController::class, 'clearHistory'])->name('ai.conversations.clear');
    Route::delete('/studora-ai/conversations/{aiConversation}', [AiController::class, 'destroyConversation'])->name('ai.conversations.destroy');
    Route::post('/studora-ai/send', [AiController::class, 'send'])->name('ai.send');
    Route::post('/studora-ai/messages/{aiMessage}/confirm', [AiController::class, 'confirmAction'])->name('ai.actions.confirm');
    Route::post('/studora-ai/messages/{aiMessage}/cancel', [AiController::class, 'cancelAction'])->name('ai.actions.cancel');
    Route::patch('/studora-ai/toggle', [AiController::class, 'toggle'])->name('ai.toggle');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::patch('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
