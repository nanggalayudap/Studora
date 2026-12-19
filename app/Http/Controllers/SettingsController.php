<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingsRequest;
use App\Models\ActivityLog;
use App\Models\AppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Display Studora application settings and account overview.
     */
    public function index(Request $request): View
    {
        return view('settings.index', [
            'user' => $request->user(),
            'settings' => [
                'timezone' => (string) AppSetting::getValue('timezone', config('app.timezone', 'Asia/Jakarta')),
                'theme' => (string) AppSetting::getValue('theme', 'system'),
                'ai_enabled' => (bool) AppSetting::getValue('ai_enabled', false),
                'practicum_default_max_score' => (int) AppSetting::getValue('practicum_default_max_score', 100),
                'pomodoro_focus_minutes' => (int) AppSetting::getValue('pomodoro_focus_minutes', 25),
                'pomodoro_short_break_minutes' => (int) AppSetting::getValue('pomodoro_short_break_minutes', 5),
                'pomodoro_long_break_minutes' => (int) AppSetting::getValue('pomodoro_long_break_minutes', 15),
                'pomodoro_sessions_before_long_break' => (int) AppSetting::getValue('pomodoro_sessions_before_long_break', 4),
            ],
            'systemInfo' => [
                'database_driver' => DB::connection()->getDriverName(),
                'openrouter_configured' => filled(config('services.openrouter.api_key')),
                'openrouter_model' => config('services.openrouter.model') ?: 'Belum diatur di .env',
            ],
        ]);
    }

    /**
     * Update non-sensitive application preferences.
     */
    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $request): void {
            AppSetting::setValue('timezone', $validated['timezone'], 'string');
            AppSetting::setValue('theme', $validated['theme'], 'string');
            AppSetting::setValue('ai_enabled', $request->boolean('ai_enabled'), 'boolean');
            AppSetting::setValue('practicum_default_max_score', (int) $validated['practicum_default_max_score'], 'integer');
            AppSetting::setValue('pomodoro_focus_minutes', (int) $validated['pomodoro_focus_minutes'], 'integer');
            AppSetting::setValue('pomodoro_short_break_minutes', (int) $validated['pomodoro_short_break_minutes'], 'integer');
            AppSetting::setValue('pomodoro_long_break_minutes', (int) $validated['pomodoro_long_break_minutes'], 'integer');
            AppSetting::setValue('pomodoro_sessions_before_long_break', (int) $validated['pomodoro_sessions_before_long_break'], 'integer');

            ActivityLog::record(
                action: 'settings.updated',
                description: 'Pengaturan aplikasi Studora diperbarui.',
                entityType: 'app_settings',
            );
        });

        return Redirect::route('settings.index')->with('status', 'settings-updated');
    }
}
