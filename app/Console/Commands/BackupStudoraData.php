<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class BackupStudoraData extends Command
{
    protected $signature = 'studora:backup-json {--path= : Optional custom output file path}';

    protected $description = 'Export non-secret Studora application data tables to a JSON snapshot for portable backup.';

    public function handle(): int
    {
        $tables = [
            'app_settings',
            'semesters',
            'courses',
            'class_schedules',
            'grade_scales',
            'grade_scale_items',
            'academic_grades',
            'tasks',
            'task_subtasks',
            'practicum_periods',
            'practicum_subjects',
            'practicum_classes',
            'practicants',
            'enrollments',
            'modules',
            'assessments',
            'assessment_scores',
            'grade_change_logs',
            'grade_configurations',
            'grade_weights',
            'final_grades',
            'adjustment_runs',
            'adjustment_results',
            'calendar_events',
            'pomodoro_settings',
            'pomodoro_sessions',
            'ai_conversations',
            'ai_messages',
            'activity_logs',
        ];

        $payload = [
            'generated_at' => Carbon::now()->toIso8601String(),
            'app' => config('app.name', 'Studora'),
            'tables' => [],
        ];

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $payload['tables'][$table] = DB::table($table)->orderBy('id')->get()->all();
        }

        $targetPath = $this->option('path') ?: storage_path('app/backups/studora-backup-'.Carbon::now()->format('Ymd-His').'.json');
        File::ensureDirectoryExists(dirname($targetPath));

        $encoded = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        if ($encoded === false) {
            $this->error('Failed to encode backup payload.');

            return self::FAILURE;
        }

        File::put($targetPath, $encoded);

        $this->info('Portable JSON backup saved: '.$targetPath);

        return self::SUCCESS;
    }
}
