<?php

declare(strict_types=1);

namespace ArabicSupport\Laravel\Rules;

use ArabicSupport\Validation\ArabicValidator;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Rejects Arabic Presentation Forms (ﻻ, ﷲ, ﺳﻼم) that break search and matching.
 *
 * Alternatively, convert them with Arabic::normalizePresentationForms() before validating.
 */
final class NoPresentationForms implements ValidationRule
{
    /**
     * Validate the attribute.
     *
     * Empty values are ignored so this rule can be combined with "nullable".
     *
     * @param  Closure(string, string|null=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '' || ! is_string($value)) {
            return;
        }

        if ((new ArabicValidator)->hasPresentationForms($value)) {
            $fail('arabic-support::validation.no_presentation_forms')->translate();
        }
    }
}
