<?php

declare(strict_types=1);

namespace ArabicSupport\Laravel\Rules;

use ArabicSupport\Enums\HijriCalendar;
use ArabicSupport\Validation\ArabicValidator;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Validates a Hijri date written as YYYY-MM-DD (Arabic digits are accepted).
 */
final class HijriDate implements ValidationRule
{
    public function __construct(
        private readonly HijriCalendar $calendar = HijriCalendar::UmmAlQura,
    ) {}

    /**
     * Validate the attribute.
     *
     * Empty values are ignored so this rule can be combined with "nullable".
     *
     * @param  Closure(string, string|null=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value) || ! (new ArabicValidator)->isHijriDate($value, $this->calendar)) {
            $fail('arabic-support::validation.hijri_date')->translate();
        }
    }
}
