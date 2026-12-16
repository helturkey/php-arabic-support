<?php

declare(strict_types=1);

namespace ArabicSupport\Date;

use ArabicSupport\Enums\DigitSet;
use ArabicSupport\Enums\HijriCalendar;
use ArabicSupport\Enums\MonthNames;
use ArabicSupport\Numbers\ArabicDigits;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use Stringable;

/**
 * Immutable Hijri (Islamic) calendar date.
 *
 * Only the calendar day is represented. The Hijri day begins at sunset, which
 * is not modeled; use $adjustDays or addDays() when a moon-sighting offset is
 * needed.
 */
final class HijriDate implements Stringable
{
    /**
     * @throws InvalidArgumentException When the date does not exist in the chosen calendar.
     */
    public function __construct(
        public readonly int $year,
        public readonly int $month,
        public readonly int $day,
        public readonly HijriCalendar $calendar = HijriCalendar::UmmAlQura,
    ) {
        if ($year < 1) {
            throw new InvalidArgumentException('The Hijri year must be at least 1.');
        }

        if ($month < 1 || $month > 12) {
            throw new InvalidArgumentException('The Hijri month must be between 1 and 12.');
        }

        $length = HijriConverter::daysInMonth($year, $month, $calendar);

        if ($day < 1 || $day > $length) {
            throw new InvalidArgumentException(sprintf('Month %d of %d AH has %d days.', $month, $year, $length));
        }
    }

    /**
     * Create a Hijri date from a Gregorian date, DateTime object, or date string.
     *
     * @param  int  $adjustDays  Offset in days for moon-sighting differences (for example -1 or 1).
     */
    public static function fromGregorian(DateTimeInterface|string $date, HijriCalendar $calendar = HijriCalendar::UmmAlQura, int $adjustDays = 0): self
    {
        $date = is_string($date) ? new DateTimeImmutable($date) : $date;

        $jdn = JulianDay::fromGregorian((int) $date->format('Y'), (int) $date->format('n'), (int) $date->format('j')) + $adjustDays;

        return self::fromJdn($jdn, $calendar);
    }

    /**
     * Create a Hijri date from a Julian Day Number.
     */
    public static function fromJdn(int $jdn, HijriCalendar $calendar = HijriCalendar::UmmAlQura): self
    {
        [$year, $month, $day] = HijriConverter::fromJdn($jdn, $calendar);

        return new self($year, $month, $day, $calendar);
    }

    /**
     * Parse a "YYYY-MM-DD" (or "YYYY/MM/DD") Hijri date; Arabic digits are accepted.
     */
    public static function parse(string $value, HijriCalendar $calendar = HijriCalendar::UmmAlQura): self
    {
        $normalized = (new ArabicDigits)->toLatin(trim($value));

        if (preg_match('/^(\d{1,4})[-\/](\d{1,2})[-\/](\d{1,2})$/', $normalized, $matches) !== 1) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid Hijri date. Use YYYY-MM-DD.', $value));
        }

        return new self((int) $matches[1], (int) $matches[2], (int) $matches[3], $calendar);
    }

    /**
     * Check whether a string is a valid Hijri date without throwing.
     */
    public static function isValid(string $value, HijriCalendar $calendar = HijriCalendar::UmmAlQura): bool
    {
        try {
            self::parse($value, $calendar);
        } catch (InvalidArgumentException) {
            return false;
        }

        return true;
    }

    /**
     * Get the Julian Day Number of this date.
     */
    public function jdn(): int
    {
        return HijriConverter::toJdn($this->year, $this->month, $this->day, $this->calendar);
    }

    /**
     * Convert to a Gregorian date at midnight in the default timezone.
     */
    public function toGregorian(): DateTimeImmutable
    {
        [$year, $month, $day] = JulianDay::toGregorian($this->jdn());

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d 00:00:00', $year, $month, $day));
    }

    /**
     * Get the weekday (0 = Sunday ... 6 = Saturday).
     */
    public function weekday(): int
    {
        return JulianDay::weekday($this->jdn());
    }

    /**
     * Get the number of days in this date's month.
     */
    public function daysInMonth(): int
    {
        return HijriConverter::daysInMonth($this->year, $this->month, $this->calendar);
    }

    /**
     * Get the Arabic name of this date's month.
     */
    public function monthName(): string
    {
        return ArabicDateNames::hijriMonth($this->month);
    }

    /**
     * Get the Arabic name of this date's weekday.
     */
    public function weekdayName(): string
    {
        return ArabicDateNames::weekday($this->weekday());
    }

    /**
     * Return a new date moved by a number of days (negative moves backwards).
     */
    public function addDays(int $days): self
    {
        return self::fromJdn($this->jdn() + $days, $this->calendar);
    }

    /**
     * Format the date. See ArabicDateFormatter for the supported tokens.
     */
    public function format(string $pattern = 'j F Y', DigitSet $digits = DigitSet::Latin, MonthNames $names = MonthNames::Standard): string
    {
        return (new ArabicDateFormatter)->format($this, $pattern, $names, $digits);
    }

    /**
     * Get the ISO-like "YYYY-MM-DD" representation.
     */
    public function __toString(): string
    {
        return sprintf('%04d-%02d-%02d', $this->year, $this->month, $this->day);
    }
}
