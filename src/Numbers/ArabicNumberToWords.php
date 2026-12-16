<?php

declare(strict_types=1);

namespace ArabicSupport\Numbers;

use ArabicSupport\Enums\Gender;
use ArabicSupport\Enums\GrammaticalCase;
use ArabicSupport\Enums\PluralCategory;
use ArabicSupport\Exceptions\InvalidNumberException;

/**
 * Spells numbers and money amounts in Modern Standard Arabic (التفقيط).
 *
 * Supported range: -999,999,999,999,999 to 999,999,999,999,999 (up to trillions).
 *
 * Grammar rules implemented:
 *  - Numerals 3-10 take the opposite gender of the counted noun (ثلاثة كتب / ثلاث سيارات).
 *  - 11-19 agree in the unit and the "عشر" part follows the noun's gender.
 *  - Tens, hundreds, thousands, and 2/12/200 change with the grammatical case.
 *  - Thousands and larger scales use singular, dual, plural, or accusative forms
 *    depending on the quantity (ألف، ألفان، ثلاثة آلاف، أحد عشر ألفًا).
 */
final class ArabicNumberToWords
{
    private const MAX = 999_999_999_999_999;

    private const ZERO = 'صفر';

    private const AND = ' و';

    /** @var array<int,string> */
    private const UNITS_MASCULINE = [
        1 => 'واحد', 2 => 'اثنان', 3 => 'ثلاثة', 4 => 'أربعة', 5 => 'خمسة',
        6 => 'ستة', 7 => 'سبعة', 8 => 'ثمانية', 9 => 'تسعة', 10 => 'عشرة',
    ];

    /** @var array<int,string> */
    private const UNITS_FEMININE = [
        1 => 'واحدة', 2 => 'اثنتان', 3 => 'ثلاث', 4 => 'أربع', 5 => 'خمس',
        6 => 'ست', 7 => 'سبع', 8 => 'ثمان', 9 => 'تسع', 10 => 'عشر',
    ];

    /** @var array<int,string> */
    private const TEENS_MASCULINE = [
        11 => 'أحد عشر', 12 => 'اثنا عشر', 13 => 'ثلاثة عشر', 14 => 'أربعة عشر', 15 => 'خمسة عشر',
        16 => 'ستة عشر', 17 => 'سبعة عشر', 18 => 'ثمانية عشر', 19 => 'تسعة عشر',
    ];

    /** @var array<int,string> */
    private const TEENS_FEMININE = [
        11 => 'إحدى عشرة', 12 => 'اثنتا عشرة', 13 => 'ثلاث عشرة', 14 => 'أربع عشرة', 15 => 'خمس عشرة',
        16 => 'ست عشرة', 17 => 'سبع عشرة', 18 => 'ثماني عشرة', 19 => 'تسع عشرة',
    ];

    /** @var array<int,string> Nominative tens stems; "ون" becomes "ين" in oblique cases. */
    private const TENS = [
        2 => 'عشر', 3 => 'ثلاث', 4 => 'أربع', 5 => 'خمس',
        6 => 'ست', 7 => 'سبع', 8 => 'ثمان', 9 => 'تسع',
    ];

    /** @var array<int,string> */
    private const HUNDREDS = [
        1 => 'مائة', 3 => 'ثلاثمائة', 4 => 'أربعمائة', 5 => 'خمسمائة',
        6 => 'ستمائة', 7 => 'سبعمائة', 8 => 'ثمانمائة', 9 => 'تسعمائة',
    ];

    /**
     * Scale names: [singular stem, plural, accusative singular].
     *
     * @var array<int,array{string,string,string}>
     */
    private const SCALES = [
        1 => ['ألف', 'آلاف', 'ألفًا'],
        2 => ['مليون', 'ملايين', 'مليونًا'],
        3 => ['مليار', 'مليارات', 'مليارًا'],
        4 => ['تريليون', 'تريليونات', 'تريليونًا'],
    ];

    /** @var array<int,array{string,string}> Ordinals 1-10: [masculine, feminine]. */
    private const ORDINAL_UNITS = [
        1 => ['الأول', 'الأولى'], 2 => ['الثاني', 'الثانية'], 3 => ['الثالث', 'الثالثة'],
        4 => ['الرابع', 'الرابعة'], 5 => ['الخامس', 'الخامسة'], 6 => ['السادس', 'السادسة'],
        7 => ['السابع', 'السابعة'], 8 => ['الثامن', 'الثامنة'], 9 => ['التاسع', 'التاسعة'],
        10 => ['العاشر', 'العاشرة'],
    ];

    /** @var array<int,string> Ordinal "ten" words, nominative. */
    private const ORDINAL_TENS = [
        2 => 'العشرون', 3 => 'الثلاثون', 4 => 'الأربعون', 5 => 'الخمسون',
        6 => 'الستون', 7 => 'السبعون', 8 => 'الثمانون', 9 => 'التسعون',
    ];

    /**
     * Spell a whole number as Arabic words.
     *
     * @param  int|string  $number  A whole number; Arabic-Indic and Eastern Arabic digits are accepted in strings.
     * @param  Gender  $gender  Gender of the counted noun (affects units, not thousands and above).
     * @param  GrammaticalCase  $case  Grammatical case for dual and tens endings.
     */
    public function cardinal(int|string $number, Gender $gender = Gender::Masculine, GrammaticalCase $case = GrammaticalCase::Nominative): string
    {
        [$negative, $value] = $this->parseWholeNumber($number);

        $words = $value === 0 ? self::ZERO : $this->spell($value, $gender, $case);

        return $negative && $value !== 0 ? 'سالب '.$words : $words;
    }

    /**
     * Spell an ordinal number from 1 to 100 (الأول، الثانية، الحادي عشر، الحادية والعشرون).
     */
    public function ordinal(int $number, Gender $gender = Gender::Masculine, GrammaticalCase $case = GrammaticalCase::Nominative): string
    {
        if ($number < 1 || $number > 100) {
            throw new InvalidNumberException('Ordinals are supported from 1 to 100.');
        }

        $feminine = $gender === Gender::Feminine;
        $index = $feminine ? 1 : 0;

        if ($number === 100) {
            return 'المائة';
        }

        if ($number <= 10) {
            return self::ORDINAL_UNITS[$number][$index];
        }

        if ($number <= 19) {
            $unit = $number - 10;
            $first = $unit === 1
                ? ($feminine ? 'الحادية' : 'الحادي')
                : self::ORDINAL_UNITS[$unit][$index];

            return $first.' '.($feminine ? 'عشرة' : 'عشر');
        }

        $tens = intdiv($number, 10);
        $unit = $number % 10;
        $tensWord = $this->obliqueTens(self::ORDINAL_TENS[$tens], $case);

        if ($unit === 0) {
            return $tensWord;
        }

        $first = $unit === 1
            ? ($feminine ? 'الحادية' : 'الحادي')
            : self::ORDINAL_UNITS[$unit][$index];

        return $first.' و'.$tensWord;
    }

    /**
     * Spell a money amount with currency names (تفقيط المبالغ).
     *
     * @param  int|float|string  $amount  Amount in major units; decimals are rounded half-up to the currency's subunit.
     * @param  string|null  $suffix  Optional closing phrase such as "فقط لا غير".
     * @param  bool  $showZeroSubunits  Include "صفر" subunits when the amount is a whole number.
     */
    public function currency(
        int|float|string $amount,
        Currency|string $currency = 'EGP',
        GrammaticalCase $case = GrammaticalCase::Nominative,
        ?string $suffix = null,
        bool $showZeroSubunits = false,
    ): string {
        $currency = is_string($currency) ? Currency::get($currency) : $currency;

        [$negative, $major, $minor] = $this->splitAmount($amount, $currency->decimals(), $currency->subunitsPerUnit);

        $parts = [];

        if ($major > 0 || $minor === 0) {
            $parts[] = $this->quantity($major, $currency->major, $case);
        }

        if ($minor > 0 || ($showZeroSubunits && $major > 0)) {
            $parts[] = $this->quantity($minor, $currency->minor, $case);
        }

        $text = implode(self::AND, $parts);

        if ($negative && ($major > 0 || $minor > 0)) {
            $text = 'سالب '.$text;
        }

        if ($suffix !== null && trim($suffix) !== '') {
            $text .= ' '.trim($suffix);
        }

        return $text;
    }

    /**
     * Spell a quantity followed by its counted noun: "ثلاثة جنيهات مصرية".
     */
    private function quantity(int $count, CurrencyUnit $unit, GrammaticalCase $case): string
    {
        if ($count === 0) {
            return self::ZERO.' '.$unit->one;
        }

        if ($count === 1) {
            return $unit->one.' '.($unit->gender === Gender::Feminine ? 'واحدة' : 'واحد');
        }

        if ($count === 2) {
            return $unit->formFor(PluralCategory::Two, $case);
        }

        $category = PluralCategory::forCount($count);

        return $this->spell($count, $unit->gender, $case).' '.$unit->formFor($category, $case);
    }

    /**
     * Spell a positive integer.
     */
    private function spell(int $value, Gender $gender, GrammaticalCase $case): string
    {
        $groups = [];
        $scale = 0;

        while ($value > 0) {
            $groups[$scale] = $value % 1000;
            $value = intdiv($value, 1000);
            $scale++;
        }

        $words = [];

        for ($scale = count($groups) - 1; $scale >= 0; $scale--) {
            $group = $groups[$scale];

            if ($group === 0) {
                continue;
            }

            $words[] = $scale === 0
                ? $this->belowThousand($group, $gender, $case)
                : $this->scaledGroup($group, $scale, $case);
        }

        return implode(self::AND, $words);
    }

    /**
     * Spell a group of 1-999 followed by a scale word (ألف، مليون...).
     */
    private function scaledGroup(int $group, int $scale, GrammaticalCase $case): string
    {
        [$singular, $plural, $accusative] = self::SCALES[$scale];

        if ($group === 1) {
            return $singular;
        }

        if ($group === 2) {
            return $singular.($case->isOblique() ? 'ين' : 'ان');
        }

        $last = $group % 100;
        $number = $this->belowThousand($group, Gender::Masculine, $case);

        if ($group === 200) {
            // Construct state: مائتا ألف / مائتي ألف.
            $number = $case->isOblique() ? 'مائتي' : 'مائتا';
        }

        $noun = match (true) {
            $last >= 3 && $last <= 10 => $plural,
            $last >= 11 => $accusative,
            default => $singular,
        };

        return $number.' '.$noun;
    }

    /**
     * Spell 1-999 for the given counted-noun gender.
     */
    private function belowThousand(int $number, Gender $gender, GrammaticalCase $case): string
    {
        $parts = [];
        $hundreds = intdiv($number, 100);
        $rest = $number % 100;

        if ($hundreds > 0) {
            $parts[] = $hundreds === 2
                ? ($case->isOblique() ? 'مائتين' : 'مائتان')
                : self::HUNDREDS[$hundreds];
        }

        if ($rest > 0) {
            $parts[] = $this->belowHundred($rest, $gender, $case);
        }

        return implode(self::AND, $parts);
    }

    /**
     * Spell 1-99.
     */
    private function belowHundred(int $number, Gender $gender, GrammaticalCase $case): string
    {
        $feminine = $gender === Gender::Feminine;

        if ($number <= 10) {
            return $this->unit($number, $feminine, $case);
        }

        if ($number <= 19) {
            $word = $feminine ? self::TEENS_FEMININE[$number] : self::TEENS_MASCULINE[$number];

            if ($number === 12 && $case->isOblique()) {
                return $feminine ? 'اثنتي عشرة' : 'اثني عشر';
            }

            return $word;
        }

        $tens = intdiv($number, 10);
        $unit = $number % 10;
        $tensWord = self::TENS[$tens].($case->isOblique() ? 'ين' : 'ون');

        if ($unit === 0) {
            return $tensWord;
        }

        // Feminine "one" inside a compound number is إحدى (إحدى وعشرون), not واحدة.
        $unitWord = $unit === 1 && $feminine ? 'إحدى' : $this->unit($unit, $feminine, $case);

        return $unitWord.self::AND.$tensWord;
    }

    /**
     * Spell a unit from 1 to 10.
     */
    private function unit(int $number, bool $feminine, GrammaticalCase $case): string
    {
        if ($number === 2) {
            if ($feminine) {
                return $case->isOblique() ? 'اثنتين' : 'اثنتان';
            }

            return $case->isOblique() ? 'اثنين' : 'اثنان';
        }

        return $feminine ? self::UNITS_FEMININE[$number] : self::UNITS_MASCULINE[$number];
    }

    /**
     * Convert a nominative ordinal tens word (العشرون) to the oblique form (العشرين).
     */
    private function obliqueTens(string $word, GrammaticalCase $case): string
    {
        if ($case->isOblique() && str_ends_with($word, 'ون')) {
            return substr($word, 0, -strlen('ون')).'ين';
        }

        return $word;
    }

    /**
     * Parse an integer or digit string into [negative, absolute value].
     *
     * @return array{bool,int}
     */
    private function parseWholeNumber(int|string $number): array
    {
        if (is_int($number)) {
            $negative = $number < 0;
            $value = $negative ? -$number : $number;

            if ($number === PHP_INT_MIN || $value > self::MAX) {
                throw new InvalidNumberException('The number is outside the supported range.');
            }

            return [$negative, $value];
        }

        $normalized = (new ArabicDigits)->toLatin(trim($number));

        if (preg_match('/^([+-]?)0*(\d{1,15})$/', $normalized, $matches) !== 1) {
            throw new InvalidNumberException(sprintf('"%s" is not a whole number within the supported range.', $number));
        }

        return [$matches[1] === '-', (int) $matches[2]];
    }

    /**
     * Split an amount into [negative, major units, subunits] with half-up rounding.
     *
     * @return array{bool,int,int}
     */
    private function splitAmount(int|float|string $amount, int $decimals, int $subunitsPerUnit): array
    {
        if (is_float($amount)) {
            if (is_nan($amount) || is_infinite($amount)) {
                throw new InvalidNumberException('The amount must be a finite number.');
            }

            $amount = sprintf('%.'.($decimals + 6).'F', $amount);
        }

        $normalized = (new ArabicDigits)->toLatin(trim((string) $amount));
        $normalized = str_replace(['٫', ','], ['.', ''], $normalized);

        if (preg_match('/^([+-]?)(\d+)(?:\.(\d+))?$/', $normalized, $matches) !== 1) {
            throw new InvalidNumberException(sprintf('"%s" is not a valid amount.', (string) $amount));
        }

        $negative = $matches[1] === '-';
        $whole = ltrim($matches[2], '0');
        $fraction = $matches[3] ?? '';

        $minorDigits = str_pad(substr($fraction, 0, $decimals), $decimals, '0');
        $minor = $decimals > 0 ? (int) $minorDigits : 0;
        $roundDigit = substr($fraction, $decimals, 1);
        $roundUp = $roundDigit !== '' && (int) $roundDigit >= 5;

        $major = $whole === '' ? 0 : $this->toInt($whole);

        if ($roundUp) {
            $minor++;

            if ($minor >= $subunitsPerUnit) {
                $minor = 0;
                $major++;
            }
        }

        if ($major > self::MAX) {
            throw new InvalidNumberException('The amount is outside the supported range.');
        }

        return [$negative, $major, $minor];
    }

    /**
     * Convert a digit string to an integer, rejecting values beyond the supported range.
     */
    private function toInt(string $digits): int
    {
        if (strlen($digits) > 15) {
            throw new InvalidNumberException('The amount is outside the supported range.');
        }

        return (int) $digits;
    }
}
