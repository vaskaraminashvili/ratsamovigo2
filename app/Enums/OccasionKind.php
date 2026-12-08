<?php

namespace App\Enums;

/**
 * How an occasion's date is known: the same day every year, or set by hand for the year (Easter).
 */
enum OccasionKind: string
{
    case FixedDate = 'fixed_date';
    case Movable = 'movable';
}
