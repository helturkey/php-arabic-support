<?php

declare(strict_types=1);

namespace ArabicSupport\Laravel\Rules;

use ArabicSupport\Validation\ArabicValidator;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Validates numbers written with Latin, Arabic-Indic, or Eastern Arabic digits.
 *
 * Laravel's "numeric" rule rejects "٢٠٢٦"; this rule accepts it. Normalize the
 * value with Arabic::normalizeDigits() before storing it.
 */
final class ArabicNumeric implements ValidationRule
{
    public function __construct(
        private readonly bool $allowDecimal = false,
        private readonly bool $allowSign = false,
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

        if (is_int($value) || is_float($value)) {
            $value = (string) $value;
        }

        if (! is_string($value) || ! (new ArabicValidator)->isNumeric($value, $this->allowDecimal, $this->allowSign)) {
            $fail('arabic-support::validation.arabic_numeric')->translate();
        }
    }
}
