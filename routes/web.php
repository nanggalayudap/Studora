<?php

use App\Http\Controllers\Academic\CourseController;
use App\Http\Controllers\Academic\GpaTargetController;
use App\Http\Controllers\Academic\GradeController;
use App\Http\Controllers\Academic\OverviewController;
use App\Http\Controllers\Academic\ScheduleController;
use App\Http\Controllers\Academic\SemesterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ModulePlaceholderController;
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

    Route::get('/calendar', [ModulePlaceholderController::class, '__invoke'])
        ->defaults('module', 'calendar.index')
        ->name('calendar.index');

    Route::prefix('practicum')->name('practicum.')->group(function (): void {
        Route::get('/overview', [ModulePlaceholderController::class, '__invoke'])
            ->defaults('module', 'practicum.overview')
            ->name('overview');
        Route::get('/periods', [ModulePlaceholderController::class, '__invoke'])
            ->defaults('module', 'practicum.periods')
            ->name('periods');
        Route::get('/subjects', [ModulePlaceholderController::class, '__invoke'])
            ->defaults('module', 'practicum.subjects')
            ->name('subjects');
        Route::get('/classes', [ModulePlaceholderController::class, '__invoke'])
            ->defaults('module', 'practicum.classes')
            ->name('classes');
        Route::get('/practicants', [ModulePlaceholderController::class, '__invoke'])
            ->defaults('module', 'practicum.practicants')
            ->name('practicants');
        Route::get('/modules', [ModulePlaceholderController::class, '__invoke'])
            ->defaults('module', 'practicum.modules')
            ->name('modules');
        Route::get('/scores', [ModulePlaceholderController::class, '__invoke'])
            ->defaults('module', 'practicum.scores')
            ->name('scores');
        Route::get('/analytics', [ModulePlaceholderController::class, '__invoke'])
            ->defaults('module', 'practicum.analytics')
            ->name('analytics');
        Route::get('/adjustments', [ModulePlaceholderController::class, '__invoke'])
            ->defaults('module', 'practicum.adjustments')
            ->name('adjustments');
        Route::get('/exports', [ModulePlaceholderController::class, '__invoke'])
            ->defaults('module', 'practicum.exports')
            ->name('exports');
    });

    Route::get('/pomodoro', [ModulePlaceholderController::class, '__invoke'])
        ->defaults('module', 'pomodoro.index')
        ->name('pomodoro.index');

    Route::get('/studora-ai', [ModulePlaceholderController::class, '__invoke'])
        ->defaults('module', 'ai.index')
        ->name('ai.index');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::patch('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
