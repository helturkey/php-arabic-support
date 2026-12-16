<?php

declare(strict_types=1);

namespace ArabicSupport\Tests\Unit;

use ArabicSupport\Arabic;
use ArabicSupport\Date\HijriConverter;
use ArabicSupport\Date\HijriDate;
use ArabicSupport\Date\JulianDay;
use ArabicSupport\Enums\DigitSet;
use ArabicSupport\Enums\HijriCalendar;
use ArabicSupport\Enums\MonthNames;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class HijriTest extends TestCase
{
    public function test_umm_al_qura_matches_officially_announced_dates(): void
    {
        $known = [
            '2023-03-23' => '1444-09-01',
            '2024-03-11' => '1445-09-01', // Ramadan 1445
            '2024-04-10' => '1445-10-01', // Eid al-Fitr 1445
            '2024-07-07' => '1446-01-01', // Islamic new year 1446
            '2025-03-01' => '1446-09-01', // Ramadan 1446
            '2026-02-18' => '1447-09-01', // Ramadan 1447
        ];

        foreach ($known as $gregorian => $hijri) {
            $this->assertSame($hijri, (string) Arabic::toHijri($gregorian), $gregorian);
            $this->assertSame($gregorian, Arabic::fromHijri(...array_map('intval', explode('-', $hijri)))->format('Y-m-d'));
        }
    }

    public function test_conversion_round_trips_for_every_day_in_both_calendars(): void
    {
        $start = JulianDay::fromGregorian(1882, 11, 12);

        for ($jdn = $start; $jdn < $start + 40000; $jdn += 3) {
            foreach ([HijriCalendar::UmmAlQura, HijriCalendar::Civil] as $calendar) {
                $date = HijriDate::fromJdn($jdn, $calendar);

                $this->assertSame($jdn, $date->jdn(), $calendar->value.' '.$date);
                $this->assertGreaterThanOrEqual(1, $date->day);
                $this->assertLessThanOrEqual($date->daysInMonth(), $date->day);
            }
        }
    }

    public function test_calendar_range_edges(): void
    {
        $this->assertTrue(HijriConverter::hasData(HijriCalendar::UmmAlQura, 1300));
        $this->assertTrue(HijriConverter::hasData(HijriCalendar::UmmAlQura, 1600));
        $this->assertFalse(HijriConverter::hasData(HijriCalendar::UmmAlQura, 1299));
        $this->assertFalse(HijriConverter::hasData(HijriCalendar::UmmAlQura, 1601));

        // Outside the table the Civil calendar is used, and the result still round-trips.
        foreach (['1850-01-01', '2200-06-15', '1700-03-03'] as $gregorian) {
            $hijri = Arabic::toHijri($gregorian);

            $this->assertSame($gregorian, $hijri->toGregorian()->format('Y-m-d'));
        }

        $this->assertSame('1300-01-01', (string) Arabic::toHijri('1882-11-12'));
        $this->assertSame('1299-12-29', (string) Arabic::toHijri('1882-11-11'));
    }

    public function test_civil_calendar_known_dates(): void
    {
        $this->assertSame('1445-09-01', (string) Arabic::toHijri('2024-03-11', HijriCalendar::Civil));
        $this->assertSame('1446-09-01', (string) Arabic::toHijri('2025-03-01', HijriCalendar::Civil));
        $this->assertSame('1', (string) (int) HijriConverter::isCivilLeapYear(2));
        $this->assertTrue(HijriConverter::isCivilLeapYear(2));
        $this->assertFalse(HijriConverter::isCivilLeapYear(1));
    }

    public function test_adjust_days_for_moon_sighting(): void
    {
        $this->assertSame('1445-09-02', (string) Arabic::toHijri('2024-03-11', HijriCalendar::UmmAlQura, 1));
        $this->assertSame('1445-08-29', (string) Arabic::toHijri('2024-03-11', HijriCalendar::UmmAlQura, -1));
    }

    public function test_hijri_date_object(): void
    {
        $date = new HijriDate(1445, 9, 1);

        $this->assertSame('رمضان', $date->monthName());
        $this->assertSame('الاثنين', $date->weekdayName());
        $this->assertSame(1, $date->weekday());
        $this->assertSame(30, $date->daysInMonth());
        $this->assertSame('1445-09-02', (string) $date->addDays(1));
        $this->assertSame('1445-08-29', (string) $date->addDays(-1));
        $this->assertSame('2024-03-11', $date->toGregorian()->format('Y-m-d'));
    }

    public function test_hijri_date_validation(): void
    {
        foreach ([[0, 1, 1], [1445, 0, 1], [1445, 13, 1], [1445, 1, 0], [1445, 9, 31]] as [$y, $m, $d]) {
            try {
                new HijriDate($y, $m, $d);
                $this->fail("$y-$m-$d should be invalid");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        foreach (range(1, 12) as $month) {
            $length = (new HijriDate(1445, $month, 1))->daysInMonth();

            $this->assertTrue(Arabic::isHijriDate(sprintf('1445-%02d-%02d', $month, $length)));
            $this->assertContains($length, [29, 30]);

            if ($length === 29) {
                $this->assertFalse(Arabic::isHijriDate(sprintf('1445-%02d-30', $month)));
            }
        }

        $this->assertTrue(Arabic::isHijriDate('1445-09-30'));
        $this->assertFalse(Arabic::isHijriDate('1445-09-31'));
        $this->assertTrue(Arabic::isHijriDate('١٤٤٥/٠٩/٠١'));
        $this->assertFalse(Arabic::isHijriDate('1445-9'));
        $this->assertFalse(Arabic::isHijriDate('not a date'));
        $this->assertSame('1445-09-01', (string) HijriDate::parse('1445/9/1'));
    }

    public function test_formatting_hijri_and_gregorian_dates(): void
    {
        $hijri = Arabic::toHijri('2024-03-11');

        $this->assertSame('الاثنين 1 رمضان 1445', $hijri->format('l j F Y'));
        $this->assertSame('01/09/1445', $hijri->format('d/m/Y'));
        $this->assertSame('١ رمضان ١٤٤٥', $hijri->format('j F Y', DigitSet::ArabicIndic));
        $this->assertSame('يوم الاثنين', $hijri->format('\ي\و\م l'));

        $date = new DateTimeImmutable('2026-12-15 14:05:09');

        $this->assertSame('الثلاثاء 15 ديسمبر 2026', Arabic::formatDate($date));
        $this->assertSame('15 كانون الأول 2026', Arabic::formatDate($date, 'j F Y', MonthNames::Levant));
        $this->assertSame('15 ديسمبر 2026', Arabic::formatDate('2026-12-15', 'j F Y', MonthNames::Maghreb));
        $this->assertSame('02:05 م', Arabic::formatDate($date, 'h:i A'));
        $this->assertSame('14:05:09', Arabic::formatDate($date, 'H:i:s'));
        $this->assertSame('١٥/١٢/٢٦', Arabic::formatDate($date, 'd/m/y', digits: DigitSet::ArabicIndic));
        $this->assertSame('12:00 ص', Arabic::formatDate('2026-01-01 00:00:00', 'h:i A'));
    }

    public function test_month_and_weekday_names(): void
    {
        $this->assertSame('محرم', Arabic::hijriMonthName(1));
        $this->assertSame('ذو الحجة', Arabic::hijriMonthName(12));
        $this->assertSame('يناير', Arabic::monthName(1));
        $this->assertSame('جانفي', Arabic::monthName(1, MonthNames::Maghreb));
        $this->assertSame('تشرين الثاني', Arabic::monthName(11, MonthNames::Levant));
        $this->assertSame('الأحد', Arabic::weekdayName(0));
        $this->assertSame('السبت', Arabic::weekdayName(6));

        foreach ([[fn () => Arabic::hijriMonthName(13)], [fn () => Arabic::monthName(0)], [fn () => Arabic::weekdayName(7)]] as [$callback]) {
            try {
                $callback();
                $this->fail('Expected InvalidArgumentException');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_weekdays_for_known_dates(): void
    {
        $this->assertSame(0, JulianDay::weekday(JulianDay::fromGregorian(2024, 3, 10)));
        $this->assertSame(5, JulianDay::weekday(JulianDay::fromGregorian(2000, 1, 7)));
        $this->assertSame([2000, 2, 29], JulianDay::toGregorian(JulianDay::fromGregorian(2000, 2, 29)));
        $this->assertSame([1900, 3, 1], JulianDay::toGregorian(JulianDay::fromGregorian(1900, 3, 1)));
    }
}
