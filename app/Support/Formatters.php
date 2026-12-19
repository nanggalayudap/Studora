<?php

namespace App\Support;

use App\Models\AppSetting;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class Formatters
{
    /**
     * Get the active application timezone (defaults to Asia/Jakarta).
     */
    public static function timezone(): string
    {
        return (string) AppSetting::getValue('timezone', config('app.timezone', 'Asia/Jakarta'));
    }

    /**
     * Format a date according to Studora standard: dd MMM yyyy (Asia/Jakarta).
     */
    public static function date(?CarbonInterface $date, string $fallback = '-'): string
    {
        if ($date === null) {
            return $fallback;
        }

        return $date->copy()
            ->setTimezone(self::timezone())
            ->locale('id')
            ->translatedFormat('d M Y');
    }

    /**
     * Format a full date with weekday in Bahasa Indonesia.
     */
    public static function fullDate(?CarbonInterface $date = null): string
    {
        $target = ($date ?? Carbon::now())->copy()->setTimezone(self::timezone())->locale('id');

        return $target->translatedFormat('l, d M Y');
    }

    /**
     * Format date and time in Asia/Jakarta.
     */
    public static function dateTime(?CarbonInterface $date, string $fallback = '-'): string
    {
        if ($date === null) {
            return $fallback;
        }

        return $date->copy()
            ->setTimezone(self::timezone())
            ->locale('id')
            ->translatedFormat('d M Y, H:i').' WIB';
    }

    /**
     * Return time-of-day greeting in Bahasa Indonesia.
     */
    public static function greeting(?CarbonInterface $now = null): string
    {
        $hour = ($now ?? Carbon::now())->copy()->setTimezone(self::timezone())->hour;

        if ($hour >= 4 && $hour < 11) {
            return 'Selamat pagi';
        }

        if ($hour >= 11 && $hour < 15) {
            return 'Selamat siang';
        }

        if ($hour >= 15 && $hour < 18) {
            return 'Selamat sore';
        }

        return 'Selamat malam';
    }
}
