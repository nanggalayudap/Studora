<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PomodoroSetting extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'focus_minutes',
        'short_break_minutes',
        'long_break_minutes',
        'sessions_before_long_break',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'focus_minutes' => 'integer',
            'short_break_minutes' => 'integer',
            'long_break_minutes' => 'integer',
            'sessions_before_long_break' => 'integer',
        ];
    }

    /**
     * Return singleton setting row, falling back to AppSetting defaults when first created.
     */
    public static function current(): self
    {
        $existing = self::query()->first();

        if ($existing !== null) {
            return $existing;
        }

        return self::query()->create([
            'focus_minutes' => (int) AppSetting::getValue('pomodoro_focus_minutes', 25),
            'short_break_minutes' => (int) AppSetting::getValue('pomodoro_short_break_minutes', 5),
            'long_break_minutes' => (int) AppSetting::getValue('pomodoro_long_break_minutes', 15),
            'sessions_before_long_break' => (int) AppSetting::getValue('pomodoro_sessions_before_long_break', 4),
        ]);
    }
}
