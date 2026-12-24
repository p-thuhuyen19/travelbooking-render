<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** Business dates for the local presentation; never use this clock for TTLs or audit timestamps. */
class TravelClock
{
    private static function presentationDate(): ?CarbonImmutable
    {
        if (!(app()->environment('local') || config('travel_demo.on_server')) || !config('travel_demo.enabled')) return null;
        $value = config('travel_demo.date');
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) return null;
        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value, 'Asia/Ho_Chi_Minh');
            return $date && $date->format('Y-m-d') === $value ? $date : null;
        } catch (\Throwable) { return null; }
    }

    public static function isDemo(): bool { return self::presentationDate() !== null; }
    public static function today(): CarbonImmutable { return self::presentationDate() ?? CarbonImmutable::today('Asia/Ho_Chi_Minh'); }
    public static function nowUtc(): CarbonImmutable { $real=CarbonImmutable::now('UTC'); return self::presentationDate()?->utc()->max($real) ?? $real; }
    public static function defaultDeparture(): string { return (self::isDemo() ? self::today() : self::today()->addDay())->toDateString(); }
}
