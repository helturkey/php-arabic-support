<?php

declare(strict_types=1);

namespace ArabicSupport\Laravel\Rules;

use ArabicSupport\Validation\ArabicValidator;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Rejects stretched or spammy text such as "هههههههه" or "شكراااااااا".
 */
final class NoExcessiveRepetition implements ValidationRule
{
    /**
     * @param  int  $max  Maximum number of identical consecutive characters allowed.
     */
    public function __construct(
        private readonly int $max = 3,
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
        if ($value === null || $value === '' || ! is_string($value)) {
            return;
        }

        if ((new ArabicValidator)->hasExcessiveRepetition($value, $this->max)) {
            $fail('arabic-support::validation.no_excessive_repetition')->translate(['max' => $this->max]);
        }
    }
}
