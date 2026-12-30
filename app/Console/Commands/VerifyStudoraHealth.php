<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use App\Models\GradeScale;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VerifyStudoraHealth extends Command
{
    protected $signature = 'studora:verify-health';

    protected $description = 'Verify Studora database connectivity, schema readiness, owner account, and non-secret service configuration.';

    public function handle(): int
    {
        try {
            DB::connection()->getPdo();
            $driver = DB::connection()->getDriverName();
            $this->info("Database connected ({$driver}).");
        } catch (\Throwable $e) {
            $this->error('Database connection failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $requiredTables = [
            'users',
            'app_settings',
            'semesters',
            'courses',
            'class_schedules',
            'grade_scales',
            'academic_grades',
            'tasks',
            'practicum_periods',
            'practicum_subjects',
            'practicum_classes',
            'practicants',
            'enrollments',
            'modules',
            'assessments',
            'assessment_scores',
            'grade_configurations',
            'final_grades',
            'adjustment_runs',
            'calendar_events',
            'pomodoro_sessions',
            'ai_conversations',
            'ai_messages',
        ];

        $missing = collect($requiredTables)->reject(fn (string $table): bool => Schema::hasTable($table))->values();

        if ($missing->isNotEmpty()) {
            $this->error('Missing required tables: '.$missing->implode(', '));

            return self::FAILURE;
        }

        $this->info('All '.count($requiredTables).' core tables exist.');
        $this->line('Owner accounts: '.User::query()->count());
        $this->line('Grade scales: '.GradeScale::query()->count());
        $this->line('Studora AI enabled: '.(AppSetting::getValue('ai_enabled', false) ? 'yes' : 'no'));
        $this->line('OpenRouter API key configured: '.(filled(config('services.openrouter.api_key')) ? 'yes' : 'no'));
        $this->line('OpenRouter model: '.(config('services.openrouter.model') ?: 'openrouter/free'));

        return self::SUCCESS;
    }
}
