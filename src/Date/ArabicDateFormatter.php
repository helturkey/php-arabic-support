<?php

declare(strict_types=1);

namespace ArabicSupport\Date;

use ArabicSupport\Enums\DigitSet;
use ArabicSupport\Enums\MonthNames;
use ArabicSupport\Numbers\ArabicDigits;
use DateTimeInterface;

/**
 * Formats Gregorian and Hijri dates with Arabic month and weekday names.
 *
 * Supported tokens (a subset of PHP's date() format):
 *
 *   d  day with leading zero          j  day without leading zero
 *   m  month with leading zero        n  month without leading zero
 *   F  month name                     M  month name (same as F)
 *   Y  four-digit year                y  two-digit year
 *   l  weekday name                   D  weekday name (same as l)
 *   H  24-hour with leading zero      G  24-hour without leading zero
 *   h  12-hour with leading zero      g  12-hour without leading zero
 *   i  minutes                        s  seconds
 *   A  ص or م                         a  ص or م (same as A)
 *
 * Escape literal characters with a backslash. HijriDate values have no time, so
 * time tokens print zeros for them.
 */
final class ArabicDateFormatter
{
    /**
     * Format a date or HijriDate.
     */
    public function format(
        DateTimeInterface|HijriDate $date,
        string $pattern = 'l j F Y',
        MonthNames $names = MonthNames::Standard,
        DigitSet $digits = DigitSet::Latin,
    ): string {
        $parts = $this->parts($date, $names);
        $output = '';
        $length = strlen($pattern);

        for ($i = 0; $i < $length; $i++) {
            $char = $pattern[$i];

            if ($char === '\\' && $i + 1 < $length) {
                $output .= $pattern[++$i];

                continue;
            }

            $output .= $parts[$char] ?? $char;
        }

        return (new ArabicDigits)->normalize($output, $digits);
    }

    /**
     * Build the token table for a date.
     *
     * @return array<string,string>
     */
    private function parts(DateTimeInterface|HijriDate $date, MonthNames $names): array
    {
        if ($date instanceof HijriDate) {
            $year = $date->year;
            $month = $date->month;
            $day = $date->day;
            $monthName = $date->monthName();
            $weekday = $date->weekday();
            $hour = $minute = $second = 0;
        } else {
            $year = (int) $date->format('Y');
            $month = (int) $date->format('n');
            $day = (int) $date->format('j');
            $monthName = ArabicDateNames::gregorianMonth($month, $names);
            $weekday = (int) $date->format('w');
            $hour = (int) $date->format('G');
            $minute = (int) $date->format('i');
            $second = (int) $date->format('s');
        }

        $hour12 = $hour % 12 === 0 ? 12 : $hour % 12;
        $meridiem = $hour < 12 ? 'ص' : 'م';
        $weekdayName = ArabicDateNames::weekday($weekday);

        return [
            'd' => sprintf('%02d', $day),
            'j' => (string) $day,
            'm' => sprintf('%02d', $month),
            'n' => (string) $month,
            'F' => $monthName,
            'M' => $monthName,
            'Y' => sprintf('%04d', $year),
            'y' => sprintf('%02d', $year % 100),
            'l' => $weekdayName,
            'D' => $weekdayName,
            'H' => sprintf('%02d', $hour),
            'G' => (string) $hour,
            'h' => sprintf('%02d', $hour12),
            'g' => (string) $hour12,
            'i' => sprintf('%02d', $minute),
            's' => sprintf('%02d', $second),
            'A' => $meridiem,
            'a' => $meridiem,
        ];
    }
}
