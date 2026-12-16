<?php

declare(strict_types=1);

namespace ArabicSupport\Enums;

/**
 * Hijri calendar variants.
 */
enum HijriCalendar: string
{
    /**
     * Umm al-Qura, the official calendar of Saudi Arabia.
     *
     * Uses an embedded table for 1300-1600 AH (1882-2174 CE). Dates outside
     * that range fall back to the Civil calendar.
     */
    case UmmAlQura = 'umm_al_qura';

    /**
     * Tabular Islamic civil calendar (arithmetical, 30-year cycle).
     *
     * Works for every year and needs no data, but can differ from observed
     * calendars by one or two days.
     */
    case Civil = 'civil';
}
