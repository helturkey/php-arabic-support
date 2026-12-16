<?php

declare(strict_types=1);

namespace ArabicSupport\Date;

use ArabicSupport\Enums\MonthNames;
use InvalidArgumentException;

/**
 * Arabic names for Hijri months, Gregorian months, and weekdays.
 */
final class ArabicDateNames
{
    /** @var list<string> */
    private const HIJRI_MONTHS = [
        'محرم', 'صفر', 'ربيع الأول', 'ربيع الآخر', 'جمادى الأولى', 'جمادى الآخرة',
        'رجب', 'شعبان', 'رمضان', 'شوال', 'ذو القعدة', 'ذو الحجة',
    ];

    /** @var array<string,list<string>> */
    private const GREGORIAN_MONTHS = [
        'standard' => [
            'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو',
            'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر',
        ],
        'levant' => [
            'كانون الثاني', 'شباط', 'آذار', 'نيسان', 'أيار', 'حزيران',
            'تموز', 'آب', 'أيلول', 'تشرين الأول', 'تشرين الثاني', 'كانون الأول',
        ],
        'maghreb' => [
            'جانفي', 'فيفري', 'مارس', 'أفريل', 'ماي', 'جوان',
            'جويلية', 'أوت', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر',
        ],
    ];

    /** @var list<string> Sunday first. */
    private const WEEKDAYS = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

    /**
     * This class exposes static helpers only.
     */
    private function __construct() {}

    /**
     * Get a Hijri month name (1 = محرم ... 12 = ذو الحجة).
     */
    public static function hijriMonth(int $month): string
    {
        return self::HIJRI_MONTHS[self::index($month, 12, 'month')];
    }

    /**
     * Get a Gregorian month name (1 = January ... 12 = December).
     */
    public static function gregorianMonth(int $month, MonthNames $names = MonthNames::Standard): string
    {
        return self::GREGORIAN_MONTHS[$names->value][self::index($month, 12, 'month')];
    }

    /**
     * Get a weekday name (0 = Sunday ... 6 = Saturday).
     */
    public static function weekday(int $weekday): string
    {
        if ($weekday < 0 || $weekday > 6) {
            throw new InvalidArgumentException('The weekday must be between 0 (Sunday) and 6 (Saturday).');
        }

        return self::WEEKDAYS[$weekday];
    }

    /**
     * Validate a 1-based number and return its 0-based index.
     */
    private static function index(int $value, int $max, string $label): int
    {
        if ($value < 1 || $value > $max) {
            throw new InvalidArgumentException(sprintf('The %s must be between 1 and %d.', $label, $max));
        }

        return $value - 1;
    }
}
