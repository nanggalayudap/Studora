<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ModulePlaceholderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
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
        Route::get('/overview', [ModulePlaceholderController::class, '__invoke'])
            ->defaults('module', 'academic.overview')
            ->name('overview');
        Route::get('/semesters', [ModulePlaceholderController::class, '__invoke'])
            ->defaults('module', 'academic.semesters')
            ->name('semesters');
        Route::get('/courses', [ModulePlaceholderController::class, '__invoke'])
            ->defaults('module', 'academic.courses')
            ->name('courses');
        Route::get('/schedules', [ModulePlaceholderController::class, '__invoke'])
            ->defaults('module', 'academic.schedules')
            ->name('schedules');
        Route::get('/grades', [ModulePlaceholderController::class, '__invoke'])
            ->defaults('module', 'academic.grades')
            ->name('grades');
        Route::get('/gpa-target', [ModulePlaceholderController::class, '__invoke'])
            ->defaults('module', 'academic.gpa-target')
            ->name('gpa-target');
    });

    Route::get('/tasks', [ModulePlaceholderController::class, '__invoke'])
        ->defaults('module', 'tasks.index')
        ->name('tasks.index');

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
