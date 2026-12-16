<?php

declare(strict_types=1);

namespace ArabicSupport\Plural;

use ArabicSupport\Enums\DigitSet;
use ArabicSupport\Enums\PluralCategory;
use ArabicSupport\Numbers\ArabicDigits;
use InvalidArgumentException;

/**
 * Picks the correct Arabic noun form for a quantity.
 *
 * Arabic distinguishes six plural categories (CLDR): zero, one, two, few
 * (3-10), many (11-99), and other (100, 101, 102, 200...). Forms can be given
 * as an array keyed by category name, or as a pipe-separated string in the order
 * zero|one|two|few|many|other, which is the same order Laravel's trans_choice()
 * uses for Arabic.
 *
 * Example:
 *   plural(3, 'لا كتب|كتاب واحد|كتابان|:count كتب|:count كتابًا|:count كتاب')
 *   => "3 كتب"
 */
final class ArabicPluralizer
{
    /** @var list<string> */
    private const ORDER = ['zero', 'one', 'two', 'few', 'many', 'other'];

    /**
     * Get the plural category for a number.
     *
     * Whole numbers use the CLDR rules. Fractions always use the "other" category.
     */
    public function category(int|float|string $count): PluralCategory
    {
        $number = $this->toNumber($count);

        if (is_float($number)) {
            return PluralCategory::Other;
        }

        return PluralCategory::forCount($number);
    }

    /**
     * Choose the right form for a quantity and replace :count with the number.
     *
     * @param  array<string,string>|string  $forms  Forms keyed by category, or "zero|one|two|few|many|other".
     * @param  DigitSet  $digits  Digit set used when :count is replaced.
     */
    public function format(int|float|string $count, array|string $forms, DigitSet $digits = DigitSet::Latin): string
    {
        $number = $this->toNumber($count);
        $category = is_float($number) ? PluralCategory::Other : PluralCategory::forCount($number);
        $form = $this->pick($this->parseForms($forms), $category);

        $formatted = is_float($number)
            ? rtrim(rtrim(sprintf('%.10F', $number), '0'), '.')
            : (string) $number;

        return str_replace(':count', (new ArabicDigits)->normalize($formatted, $digits), $form);
    }

    /**
     * @param  array<string,string>|string  $forms
     * @return array<string,string>
     */
    private function parseForms(array|string $forms): array
    {
        if (is_string($forms)) {
            $segments = explode('|', $forms);

            if (count($segments) !== count(self::ORDER)) {
                throw new InvalidArgumentException('Arabic plural forms need exactly six segments: zero|one|two|few|many|other.');
            }

            return array_combine(self::ORDER, $segments);
        }

        $parsed = [];

        foreach ($forms as $key => $value) {
            if (! in_array($key, self::ORDER, true)) {
                throw new InvalidArgumentException(sprintf('Unknown plural category "%s".', $key));
            }

            $parsed[$key] = $value;
        }

        if ($parsed === []) {
            throw new InvalidArgumentException('At least one plural form is required.');
        }

        return $parsed;
    }

    /**
     * Choose a form, falling back to the nearest available category.
     *
     * @param  array<string,string>  $forms
     */
    private function pick(array $forms, PluralCategory $category): string
    {
        foreach ([$category->value, 'other', 'many', 'few', 'one'] as $key) {
            if (isset($forms[$key])) {
                return $forms[$key];
            }
        }

        return (string) reset($forms);
    }

    /**
     * Convert input to an int when it has no fractional part, otherwise to a float.
     */
    private function toNumber(int|float|string $count): int|float
    {
        if (is_string($count)) {
            $normalized = (new ArabicDigits)->toLatin(trim($count));

            if (! is_numeric($normalized)) {
                throw new InvalidArgumentException(sprintf('"%s" is not a number.', $count));
            }

            $count = $normalized + 0;
        }

        if (is_float($count)) {
            if (is_nan($count) || is_infinite($count)) {
                throw new InvalidArgumentException('The count must be a finite number.');
            }

            return floor($count) === $count && abs($count) < PHP_INT_MAX ? (int) $count : $count;
        }

        return $count;
    }
}
