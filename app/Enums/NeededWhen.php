<?php

namespace App\Enums;

use App\Support\DisplayTime;
use Carbon\CarbonImmutable;

/**
 * When an item stops being needed: the end of today or the end of tomorrow, in the display timezone.
 */
enum NeededWhen: string
{
    case Today = 'today';
    case Tomorrow = 'tomorrow';

    public function deadline(): CarbonImmutable
    {
        return DisplayTime::endOfDay($this === self::Today ? 0 : 1);
    }

    public function label(): string
    {
        return match ($this) {
            self::Today => 'დღეს',
            self::Tomorrow => 'ხვალ',
        };
    }
}
