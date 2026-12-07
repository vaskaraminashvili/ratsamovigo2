<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * "Today", "tonight" and "tomorrow" as the users live them. Times are stored in UTC, but the day
 * changes at midnight in the display timezone (Asia/Tbilisi unless APP_DISPLAY_TIMEZONE says otherwise).
 */
class DisplayTime
{
    public static function timezone(): string
    {
        return config('app.display_timezone');
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::timezone());
    }

    /**
     * The last second of a day in the display timezone, as an instant in the app timezone (ready to store).
     */
    public static function endOfDay(int $daysFromToday = 0): CarbonImmutable
    {
        return self::now()->addDays($daysFromToday)->endOfDay()->setTimezone(config('app.timezone'));
    }

    /**
     * Whole calendar days between the moment and today, in the display timezone. Today is 0.
     */
    public static function daysAgo(DateTimeInterface $moment): int
    {
        $day = CarbonImmutable::instance($moment)->setTimezone(self::timezone())->startOfDay();

        return (int) round($day->diffInDays(self::now()->startOfDay()));
    }

    /**
     * Whole calendar days from today to the moment. Today is 0, tomorrow 1, yesterday -1.
     */
    public static function daysUntil(DateTimeInterface $moment): int
    {
        return -self::daysAgo($moment);
    }
}
