<?php

declare(strict_types=1);

namespace ArabicSupport\Date;

use ArabicSupport\Date\Data\UmmAlQuraTable;
use ArabicSupport\Enums\HijriCalendar;

/**
 * Converts between Hijri dates and Julian Day Numbers.
 */
final class HijriConverter
{
    /** Julian Day Number of 1 Muharram 1 AH in the tabular civil calendar. */
    private const CIVIL_EPOCH = 1948440;

    /** @var list<int>|null Julian Day Number of 1 Muharram for each table year, plus one end sentinel. */
    private static ?array $yearStarts = null;

    /**
     * This class exposes static helpers only.
     */
    private function __construct() {}

    /**
     * Determine whether the calendar uses its own data for the given Hijri year.
     */
    public static function hasData(HijriCalendar $calendar, int $year): bool
    {
        return $calendar === HijriCalendar::Civil
            || ($year >= UmmAlQuraTable::FIRST_YEAR && $year <= UmmAlQuraTable::LAST_YEAR);
    }

    /**
     * Get the number of days in a Hijri month.
     */
    public static function daysInMonth(int $year, int $month, HijriCalendar $calendar): int
    {
        if ($calendar === HijriCalendar::UmmAlQura && self::hasData($calendar, $year)) {
            return ((UmmAlQuraTable::MASKS[$year - UmmAlQuraTable::FIRST_YEAR] >> ($month - 1)) & 1) === 1 ? 30 : 29;
        }

        // Civil: odd months have 30 days; the 12th has 30 days in leap years.
        if ($month === 12) {
            return self::isCivilLeapYear($year) ? 30 : 29;
        }

        return $month % 2 === 1 ? 30 : 29;
    }

    /**
     * Convert a Hijri date to a Julian Day Number.
     */
    public static function toJdn(int $year, int $month, int $day, HijriCalendar $calendar): int
    {
        if ($calendar === HijriCalendar::UmmAlQura && self::hasData($calendar, $year)) {
            $jdn = self::yearStarts()[$year - UmmAlQuraTable::FIRST_YEAR];
            $mask = UmmAlQuraTable::MASKS[$year - UmmAlQuraTable::FIRST_YEAR];

            for ($m = 1; $m < $month; $m++) {
                $jdn += (($mask >> ($m - 1)) & 1) === 1 ? 30 : 29;
            }

            return $jdn + $day - 1;
        }

        return self::civilToJdn($year, $month, $day);
    }

    /**
     * Convert a Julian Day Number to a Hijri date.
     *
     * @return array{int,int,int} Year, month, day.
     */
    public static function fromJdn(int $jdn, HijriCalendar $calendar): array
    {
        if ($calendar === HijriCalendar::UmmAlQura) {
            $starts = self::yearStarts();
            $last = count($starts) - 1;

            if ($jdn >= $starts[0] && $jdn < $starts[$last]) {
                $index = 0;

                for ($i = $last - 1; $i >= 0; $i--) {
                    if ($jdn >= $starts[$i]) {
                        $index = $i;
                        break;
                    }
                }

                $mask = UmmAlQuraTable::MASKS[$index];
                $day = $jdn - $starts[$index];
                $month = 1;

                while ($month < 12) {
                    $length = (($mask >> ($month - 1)) & 1) === 1 ? 30 : 29;

                    if ($day < $length) {
                        break;
                    }

                    $day -= $length;
                    $month++;
                }

                return [UmmAlQuraTable::FIRST_YEAR + $index, $month, $day + 1];
            }
        }

        return self::civilFromJdn($jdn);
    }

    /**
     * Determine whether a year is a leap year in the tabular civil calendar.
     */
    public static function isCivilLeapYear(int $year): bool
    {
        return (((11 * $year) + 14) % 30 + 30) % 30 < 11;
    }

    /**
     * Convert a tabular civil Hijri date to a Julian Day Number.
     */
    private static function civilToJdn(int $year, int $month, int $day): int
    {
        return self::CIVIL_EPOCH - 1
            + ($year - 1) * 354
            + intdiv(3 + 11 * $year, 30)
            + 29 * ($month - 1)
            + intdiv($month, 2)
            + $day;
    }

    /**
     * Convert a Julian Day Number to a tabular civil Hijri date.
     *
     * @return array{int,int,int}
     */
    private static function civilFromJdn(int $jdn): array
    {
        $year = intdiv(30 * ($jdn - self::CIVIL_EPOCH) + 10646, 10631);
        $month = 12;

        for ($m = 1; $m <= 12; $m++) {
            if ($m === 12 || $jdn < self::civilToJdn($year, $m + 1, 1)) {
                $month = $m;
                break;
            }
        }

        return [$year, $month, $jdn - self::civilToJdn($year, $month, 1) + 1];
    }

    /**
     * Build the cumulative year-start table once.
     *
     * @return list<int>
     */
    private static function yearStarts(): array
    {
        if (self::$yearStarts !== null) {
            return self::$yearStarts;
        }

        $starts = [];
        $jdn = UmmAlQuraTable::FIRST_JDN;

        foreach (UmmAlQuraTable::MASKS as $mask) {
            $starts[] = $jdn;
            $jdn += 348 + substr_count(decbin($mask), '1');
        }

        $starts[] = $jdn;

        return self::$yearStarts = $starts;
    }
}
