<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use Illuminate\Database\Seeder;

class AppSettingsSeeder extends Seeder
{
    /**
     * Seed default non-sensitive application preferences idempotently.
     */
    public function run(): void
    {
        $defaults = [
            ['key' => 'timezone', 'value' => 'Asia/Jakarta', 'type' => 'string'],
            ['key' => 'theme', 'value' => 'system', 'type' => 'string'],
            ['key' => 'ai_enabled', 'value' => '0', 'type' => 'boolean'],
            ['key' => 'practicum_default_max_score', 'value' => '100', 'type' => 'integer'],
            ['key' => 'pomodoro_focus_minutes', 'value' => '25', 'type' => 'integer'],
            ['key' => 'pomodoro_short_break_minutes', 'value' => '5', 'type' => 'integer'],
            ['key' => 'pomodoro_long_break_minutes', 'value' => '15', 'type' => 'integer'],
            ['key' => 'pomodoro_sessions_before_long_break', 'value' => '4', 'type' => 'integer'],
        ];

        foreach ($defaults as $item) {
            AppSetting::query()->firstOrCreate(
                ['key' => $item['key']],
                ['value' => $item['value'], 'type' => $item['type']],
            );
        }
    }
}
