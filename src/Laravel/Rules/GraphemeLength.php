<?php

declare(strict_types=1);

namespace ArabicSupport\Laravel\Rules;

use ArabicSupport\Enums\LengthUnit;
use ArabicSupport\Validation\ArabicValidator;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;
use InvalidArgumentException;

/**
 * Validates text length in user-visible characters (graphemes) by default.
 *
 * Laravel's built-in min/max rules count code points, so a name with diacritics
 * such as "مُحَمَّد" counts as 7 instead of 4. This rule counts what users see.
 */
final class GraphemeLength implements ValidationRule
{
    /**
     * @param  int|null  $min  Minimum length, or null for no minimum.
     * @param  int|null  $max  Maximum length, or null for no maximum.
     */
    public function __construct(
        private readonly ?int $min = null,
        private readonly ?int $max = null,
        private readonly LengthUnit $unit = LengthUnit::Grapheme,
    ) {
        if ($min === null && $max === null) {
            throw new InvalidArgumentException('GraphemeLength needs a minimum, a maximum, or both.');
        }

        if ($min !== null && $max !== null && $min > $max) {
            throw new InvalidArgumentException('The minimum length cannot be greater than the maximum length.');
        }
    }

    /**
     * Validate the attribute.
     *
     * Empty values are ignored so this rule can be combined with "nullable".
     * Use Laravel's "required" rule when the field must be present.
     *
     * @param  Closure(string, string|null=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $key = match (true) {
            $this->min !== null && $this->max !== null => 'length_between',
            $this->min !== null => 'length_min',
            default => 'length_max',
        };

        if (! is_string($value) || ! (new ArabicValidator)->hasLength($value, $this->min, $this->max, $this->unit)) {
            $fail('arabic-support::validation.'.$key)->translate(['min' => $this->min, 'max' => $this->max]);
        }
    }
}
