<?php

declare(strict_types=1);

namespace ArabicSupport\Validation;

use ArabicSupport\Compat\StringSupport;
use ArabicSupport\Date\HijriDate;
use ArabicSupport\Enums\HijriCalendar;
use ArabicSupport\Enums\LengthUnit;
use ArabicSupport\Normalization\PresentationFormsNormalizer;
use ArabicSupport\Numbers\ArabicDigits;

/**
 * Framework-independent validation checks used by the Laravel rules.
 *
 * Every method is a pure function so the same checks can be used from any
 * framework, console command, or import script.
 */
final class ArabicValidator
{
    /**
     * Check that the text length is within the given bounds.
     */
    public function hasLength(string $text, ?int $min = null, ?int $max = null, LengthUnit $unit = LengthUnit::Grapheme): bool
    {
        $length = StringSupport::length($text, $unit);

        return ($min === null || $length >= $min) && ($max === null || $length <= $max);
    }

    /**
     * Check whether a letter, digit, or tatweel is repeated more than $max times in a row.
     *
     * "هههههههه" and "شكراااااا" are excessive; "الله" (two lām) is not.
     */
    public function hasExcessiveRepetition(string $text, int $max = 3): bool
    {
        $max = max(1, $max);

        return preg_match('/([\p{L}\p{N}\x{0640}])\1{'.$max.',}/u', $text) === 1;
    }

    /**
     * Check that the text is a number written with any supported digit set.
     *
     * Accepts Latin, Arabic-Indic and Eastern Arabic digits, the Arabic decimal
     * separator (٫), and the Arabic thousands separator (٬).
     */
    public function isNumeric(string $text, bool $allowDecimal = false, bool $allowSign = false): bool
    {
        $normalized = (new ArabicDigits)->toLatin(trim($text));
        $normalized = str_replace(['٫', '٬'], ['.', ''], $normalized);

        $pattern = '/^'.($allowSign ? '[+-]?' : '').'\d+'.($allowDecimal ? '(?:\.\d+)?' : '').'$/';

        return preg_match($pattern, $normalized) === 1;
    }

    /**
     * Check whether the text contains Arabic Presentation Forms characters.
     */
    public function hasPresentationForms(string $text): bool
    {
        return (new PresentationFormsNormalizer)->has($text);
    }

    /**
     * Check that the text is a valid Hijri date (YYYY-MM-DD).
     */
    public function isHijriDate(string $text, HijriCalendar $calendar = HijriCalendar::UmmAlQura): bool
    {
        return HijriDate::isValid($text, $calendar);
    }
}
