<?php

declare(strict_types=1);

namespace ArabicSupport\Enums;

/**
 * Regional naming set for Gregorian month names.
 */
enum MonthNames: string
{
    /** Gulf, Egypt, Sudan, Yemen, and Iraq-style names: يناير، فبراير، مارس. */
    case Standard = 'standard';

    /** Levant names (Syria, Lebanon, Jordan, Palestine, Iraq): كانون الثاني، شباط، آذار. */
    case Levant = 'levant';

    /** Maghreb names (Algeria, Tunisia, Morocco): جانفي، فيفري، مارس. */
    case Maghreb = 'maghreb';
}
