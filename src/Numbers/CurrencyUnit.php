<?php

declare(strict_types=1);

namespace ArabicSupport\Numbers;

use ArabicSupport\Enums\Gender;
use ArabicSupport\Enums\GrammaticalCase;
use ArabicSupport\Enums\PluralCategory;

/**
 * Arabic wording of one currency unit (for example "جنيه" or "قرش") in every number form.
 *
 * Arabic nouns after numerals change by quantity:
 *   1       => singular             جنيه مصري واحد
 *   2       => dual                 جنيهان مصريان / جنيهين مصريين
 *   3-10    => plural               ثلاثة جنيهات مصرية
 *   11-99   => accusative singular  خمسة عشر جنيهًا مصريًا
 *   100...  => singular             مائة جنيه مصري
 */
final class CurrencyUnit
{
    /**
     * @param  string  $one  Singular, also used after 100, 1000, and similar numbers.
     * @param  string  $two  Dual in the nominative case.
     * @param  string  $twoOblique  Dual in the accusative and genitive cases.
     * @param  string  $few  Plural used after 3-10.
     * @param  string  $many  Accusative singular used after 11-99.
     */
    public function __construct(
        public readonly Gender $gender,
        public readonly string $one,
        public readonly string $two,
        public readonly string $twoOblique,
        public readonly string $few,
        public readonly string $many,
    ) {}

    /**
     * Build a masculine unit and derive its dual and accusative forms.
     *
     * @param  string|null  $adjective  Masculine adjective such as "مصري". Agreement is added automatically.
     */
    public static function masculine(string $noun, string $plural, ?string $adjective = null, ?string $dual = null, ?string $accusative = null): self
    {
        $dual ??= $noun.'ان';
        $accusative ??= $noun.'ًا';
        $obliqueDual = self::toOblique($dual);

        if ($adjective === null) {
            return new self(Gender::Masculine, $noun, $dual, $obliqueDual, $plural, $accusative);
        }

        return new self(
            Gender::Masculine,
            $noun.' '.$adjective,
            $dual.' '.$adjective.'ان',
            $obliqueDual.' '.$adjective.'ين',
            $plural.' '.$adjective.'ة',
            $accusative.' '.$adjective.'ًا',
        );
    }

    /**
     * Build a feminine unit and derive its dual and accusative forms.
     *
     * @param  string|null  $adjective  Masculine adjective stem such as "لبناني". Agreement is added automatically.
     */
    public static function feminine(string $noun, string $plural, ?string $adjective = null): self
    {
        $stem = str_ends_with($noun, 'ة') ? substr($noun, 0, -strlen('ة')) : $noun;
        $dual = $stem.'تان';
        $obliqueDual = $stem.'تين';
        $accusative = $noun.'ً';

        if ($adjective === null) {
            return new self(Gender::Feminine, $noun, $dual, $obliqueDual, $plural, $accusative);
        }

        return new self(
            Gender::Feminine,
            $noun.' '.$adjective.'ة',
            $dual.' '.$adjective.'تان',
            $obliqueDual.' '.$adjective.'تين',
            $plural.' '.$adjective.'ة',
            $accusative.' '.$adjective.'ةً',
        );
    }

    /**
     * Get the noun phrase to place after the number words.
     */
    public function formFor(PluralCategory $category, GrammaticalCase $case = GrammaticalCase::Nominative): string
    {
        return match ($category) {
            PluralCategory::Two => $case->isOblique() ? $this->twoOblique : $this->two,
            PluralCategory::Few => $this->few,
            PluralCategory::Many => $this->many,
            default => $this->one,
        };
    }

    /** Convert a nominative dual ending (ان) into its oblique form (ين). */
    private static function toOblique(string $dual): string
    {
        if (str_ends_with($dual, 'ان')) {
            return substr($dual, 0, -strlen('ان')).'ين';
        }

        return $dual;
    }
}
