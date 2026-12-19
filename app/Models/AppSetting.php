<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AppSetting extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'key',
        'value',
        'type',
    ];

    /**
     * Retrieve a typed setting value by key.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        if (! Schema::hasTable('app_settings')) {
            return $default;
        }

        $setting = static::query()->where('key', $key)->first();

        if (! $setting) {
            return $default;
        }

        return match ($setting->type) {
            'boolean' => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $setting->value,
            'float' => (float) $setting->value,
            'json' => json_decode((string) $setting->value, true) ?? $default,
            default => $setting->value ?? $default,
        };
    }

    /**
     * Persist a setting value safely (never store secrets or API keys here).
     */
    public static function setValue(string $key, mixed $value, string $type = 'string'): self
    {
        $serialized = match ($type) {
            'boolean' => $value ? '1' : '0',
            'json' => json_encode($value, JSON_THROW_ON_ERROR),
            default => $value === null ? null : (string) $value,
        };

        return static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $serialized, 'type' => $type],
        );
    }
}
