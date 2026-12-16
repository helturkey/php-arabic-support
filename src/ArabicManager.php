<?php

declare(strict_types=1);

namespace ArabicSupport;

use ArabicSupport\Date\HijriDate;
use ArabicSupport\Enums\ArabicPolicy;
use ArabicSupport\Enums\DigitSet;
use ArabicSupport\Enums\Gender;
use ArabicSupport\Enums\GrammaticalCase;
use ArabicSupport\Enums\HijriCalendar;
use ArabicSupport\Enums\KeyboardDirection;
use ArabicSupport\Enums\LengthUnit;
use ArabicSupport\Enums\MonthNames;
use ArabicSupport\Enums\PluralCategory;
use ArabicSupport\Enums\SlugMode;
use ArabicSupport\Enums\TransliterationEngine;
use ArabicSupport\Numbers\Currency;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Instance API used by the Laravel service container and facade.
 *
 * The methods intentionally mirror Arabic::* so Laravel users get the same
 * behavior through dependency injection or the facade.
 */
final class ArabicManager
{
    /** Create a fluent ArabicText pipeline. */
    public function text(string $text): ArabicText
    {
        return Arabic::text($text);
    }

    /** Clean HTML, Unicode controls, and whitespace. */
    public function clean(string $text): string
    {
        return Arabic::clean($text);
    }

    /** Sanitize text while preserving spelling, case, diacritics, and punctuation by default. */
    public function sanitize(
        string $text,
        ?ArabicPolicy $policy = null,
        bool $stripDiacritics = false,
        bool $stripTatweel = true,
        bool $lowercase = false,
        bool $keepPunctuation = true,
    ): string {
        return Arabic::sanitize($text, $policy, $stripDiacritics, $stripTatweel, $lowercase, $keepPunctuation);
    }

    /** Sanitize readable text and remove diacritics/tatweel without search folding. */
    public function sanitizePlain(string $text, bool $keepPunctuation = true): string
    {
        return Arabic::sanitizePlain($text, $keepPunctuation);
    }

    /** Sanitize text and normalize it for search/comparison use cases. */
    public function sanitizeForSearch(string $text): string
    {
        return Arabic::sanitizeForSearch($text);
    }

    /** Normalize text using the selected policy. */
    public function normalize(string $text, ArabicPolicy $policy = ArabicPolicy::Display): string
    {
        return Arabic::normalize($text, $policy);
    }

    /** Create a normalized search key. */
    public function searchKey(string $text): string
    {
        return Arabic::searchKey($text);
    }

    /** Generate a slug using the selected mode. */
    public function slug(string $text, SlugMode $mode = SlugMode::Unicode, string $separator = '-', int $maxWords = 8, int $maxLength = 180): string
    {
        return Arabic::slug($text, $mode, $separator, $maxWords, $maxLength);
    }

    /** Generate a readable Unicode slug. */
    public function unicodeSlug(string $text, string $separator = '-', int $maxWords = 8, int $maxLength = 180): string
    {
        return Arabic::unicodeSlug($text, $separator, $maxWords, $maxLength);
    }

    /** Generate an ASCII-only slug. */
    public function asciiSlug(string $text, string $separator = '-', int $maxWords = 8, int $maxLength = 180): string
    {
        return Arabic::asciiSlug($text, $separator, $maxWords, $maxLength);
    }

    /** Convert Arabic text to a Latin/ASCII approximation. */
    public function toAscii(string $text, bool $normalize = true, TransliterationEngine $engine = TransliterationEngine::Builtin): string
    {
        return Arabic::toAscii($text, $normalize, $engine);
    }

    /** Convert Arabic-Indic and Eastern Arabic/Persian digits to Latin digits. */
    public function digitsToLatin(string $text): string
    {
        return Arabic::digitsToLatin($text);
    }

    /** Convert all digits to Arabic-Indic digits. */
    public function digitsToArabicIndic(string $text): string
    {
        return Arabic::digitsToArabicIndic($text);
    }

    /** Convert all digits to Eastern Arabic/Persian digits. */
    public function digitsToEasternArabic(string $text): string
    {
        return Arabic::digitsToEasternArabic($text);
    }

    /** Normalize all digits to the selected digit set. */
    public function normalizeDigits(string $text, DigitSet $target = DigitSet::Latin): string
    {
        return Arabic::normalizeDigits($text, $target);
    }

    /** Strip Arabic diacritics. */
    public function stripDiacritics(string $text, bool $includeQuranMarks = true): string
    {
        return Arabic::stripDiacritics($text, $includeQuranMarks);
    }

    /** Strip tatweel/kashida. */
    public function stripTatweel(string $text): string
    {
        return Arabic::stripTatweel($text);
    }

    /** Backward-compatible alias for the older misspelled method name. */
    public function stripeTatweel(string $text): string
    {
        return Arabic::stripeTatweel($text);
    }

    /** Normalize whitespace with optional line-break preservation. */
    public function normalizeWhitespace(string $text, bool $preserveNewLines = false): string
    {
        return Arabic::normalizeWhitespace($text, $preserveNewLines);
    }

    /** Normalize all whitespace into a single inline space. */
    public function normalizeInlineWhitespace(string $text): string
    {
        return Arabic::normalizeInlineWhitespace($text);
    }

    /** Trim regular and invisible Unicode whitespace from both ends. */
    public function deepTrim(string $text): string
    {
        return Arabic::deepTrim($text);
    }

    /** Strip HTML tags and decode HTML entities. */
    public function stripHtml(string $text): string
    {
        return Arabic::stripHtml($text);
    }

    /** Strip ordered-list prefixes from lines. */
    public function stripOrderedListPrefixes(string $text): string
    {
        return Arabic::stripOrderedListPrefixes($text);
    }

    /** Create a clean excerpt. */
    public function excerpt(string $text, int $limit = 200, string $end = ' ...'): string
    {
        return Arabic::excerpt($text, $limit, $end);
    }

    /** Normalize a general Arabic name. */
    public function name(string $name, int $maxWords = 8, bool $applyCorrections = true, bool $normalizeAlefMaqsura = false): string
    {
        return Arabic::name($name, $maxWords, $applyCorrections, $normalizeAlefMaqsura);
    }

    /** Normalize punctuation spacing. */
    public function fixPunctuation(string $text): string
    {
        return Arabic::fixPunctuation($text);
    }

    /** Normalize conjunction waw spacing. */
    public function normalizeConjunctionWaw(string $text): string
    {
        return Arabic::normalizeConjunctionWaw($text);
    }

    /** Create a filesystem-safe filename. */
    public function safeFilename(string $filename, string $separator = '-'): string
    {
        return Arabic::safeFilename($filename, $separator);
    }

    /** Remove zero-width and invisible Unicode characters. */
    public function removeInvisible(string $text): string
    {
        return Arabic::removeInvisible($text);
    }

    /** Remove bidirectional Unicode control characters. */
    public function removeBidiControls(string $text): string
    {
        return Arabic::removeBidiControls($text);
    }

    /** Remove both invisible characters and bidi controls. */
    public function securityClean(string $text): string
    {
        return Arabic::securityClean($text);
    }

    /** Determine whether the text contains Arabic script. */
    public function containsArabic(string $text): bool
    {
        return Arabic::containsArabic($text);
    }

    /** Determine whether all letters in the text are Arabic letters. */
    public function isArabic(string $text): bool
    {
        return Arabic::isArabic($text);
    }

    /** Return the Arabic-letter ratio among all letters. */
    public function arabicRatio(string $text): float
    {
        return Arabic::arabicRatio($text);
    }

    /**
     * Inspect text and return diagnostics.
     *
     * @return array{characters:int, words:int, arabic_ratio:float, has_arabic:bool, is_arabic:bool, has_diacritics:bool, has_tatweel:bool, has_html:bool, has_arabic_digits:bool, has_bidi_controls:bool, has_invisible_chars:bool, has_suspicious_unicode:bool}
     */
    public function inspect(string $text): array
    {
        return Arabic::inspect($text);
    }

    /**
     * Determine whether the text contains blocked words.
     *
     * When $words is null, the words and matching options from the
     * "php-arabic-support.profanity" Laravel config are used.
     *
     * @param  array<array-key, mixed>|string|null  $words  Words array, TXT path, JSON path, mixed source, or null.
     */
    public function containsBadWords(string $text, array|string|null $words = null): bool
    {
        return $this->badWords($text, $words) !== [];
    }

    /**
     * Return the blocked words found in the text.
     *
     * @param  array<array-key, mixed>|string|null  $words  Words array, TXT path, JSON path, mixed source, or null.
     * @return list<string>
     */
    public function badWords(string $text, array|string|null $words = null): array
    {
        $words ??= $this->configuredWords();

        return Arabic::badWords(
            $text,
            $words,
            (bool) $this->config('profanity.collapse_repeats', false),
            (bool) $this->config('profanity.ignore_separators', false),
        );
    }

    /** Return text length using the selected unit. */
    public function length(string $text, LengthUnit $unit = LengthUnit::Grapheme): int
    {
        return Arabic::length($text, $unit);
    }

    /** Return user-visible character length. */
    public function graphemeLength(string $text): int
    {
        return Arabic::graphemeLength($text);
    }

    /** Return Unicode code point length. */
    public function unicodeLength(string $text): int
    {
        return Arabic::unicodeLength($text);
    }

    /** Return raw UTF-8 byte length. */
    public function byteLength(string $text): int
    {
        return Arabic::byteLength($text);
    }

    /** Return a substring using the selected unit. */
    public function substr(string $text, int $start, ?int $length = null, LengthUnit $unit = LengthUnit::Grapheme): string
    {
        return Arabic::substr($text, $start, $length, $unit);
    }

    /** Limit text using the selected unit and append the suffix within the limit. */
    public function limit(string $text, int $limit, LengthUnit $unit = LengthUnit::Grapheme, string $end = '...'): string
    {
        return Arabic::limit($text, $limit, $unit, $end);
    }

    /** Convert Arabic Presentation Forms back to base Arabic letters. */
    public function normalizePresentationForms(string $text): string
    {
        return Arabic::normalizePresentationForms($text);
    }

    /** Fix text typed with the wrong keyboard layout: "hgsghl" => "السلام". */
    public function fixKeyboardLayout(
        string $text,
        KeyboardDirection $direction = KeyboardDirection::Auto,
        bool $convertPunctuation = true,
        bool $shiftedKeys = false,
    ): string {
        return Arabic::fixKeyboardLayout($text, $direction, $convertPunctuation, $shiftedKeys);
    }

    /** Build a phonetic key for fuzzy name matching: محمد / محمود => MHMD. */
    public function phoneticKey(string $text, int $maxLength = 0): string
    {
        return Arabic::phoneticKey($text, $maxLength);
    }

    /** Determine whether two names are phonetically equivalent. */
    public function soundsLike(string $first, string $second): bool
    {
        return Arabic::soundsLike($first, $second);
    }

    /** Spell a whole number in Arabic words: 125 => "مائة وخمسة وعشرون". */
    public function numberToWords(int|string $number, Gender $gender = Gender::Masculine, GrammaticalCase $case = GrammaticalCase::Nominative): string
    {
        return Arabic::numberToWords($number, $gender, $case);
    }

    /** Spell an ordinal number from 1 to 100: 3 => "الثالث". */
    public function ordinal(int $number, Gender $gender = Gender::Masculine, GrammaticalCase $case = GrammaticalCase::Nominative): string
    {
        return Arabic::ordinal($number, $gender, $case);
    }

    /**
     * Spell a money amount with currency names (تفقيط).
     *
     * When $currency or $suffix is null, the "php-arabic-support.currency" config values are used.
     */
    public function currencyToWords(
        int|float|string $amount,
        Currency|string|null $currency = null,
        GrammaticalCase $case = GrammaticalCase::Nominative,
        ?string $suffix = null,
        bool $showZeroSubunits = false,
    ): string {
        $currency ??= $this->configuredString('currency.default') ?? 'EGP';
        $suffix ??= $this->configuredString('currency.suffix');

        return Arabic::currencyToWords($amount, $currency, $case, $suffix, $showZeroSubunits);
    }

    /**
     * Choose the right Arabic noun form for a quantity.
     *
     * @param  array<string,string>|string  $forms
     */
    public function plural(int|float|string $count, array|string $forms, DigitSet $digits = DigitSet::Latin): string
    {
        return Arabic::plural($count, $forms, $digits);
    }

    /** Get the Arabic plural category (zero, one, two, few, many, other) of a number. */
    public function pluralCategory(int|float|string $count): PluralCategory
    {
        return Arabic::pluralCategory($count);
    }

    /** Convert a Gregorian date to a Hijri date. */
    public function toHijri(DateTimeInterface|string $date, HijriCalendar $calendar = HijriCalendar::UmmAlQura, int $adjustDays = 0): HijriDate
    {
        return Arabic::toHijri($date, $calendar, $adjustDays);
    }

    /** Convert a Hijri date to a Gregorian date. */
    public function fromHijri(int $year, int $month, int $day, HijriCalendar $calendar = HijriCalendar::UmmAlQura): DateTimeImmutable
    {
        return Arabic::fromHijri($year, $month, $day, $calendar);
    }

    /** Determine whether a string such as "1447-09-01" is a valid Hijri date. */
    public function isHijriDate(string $value, HijriCalendar $calendar = HijriCalendar::UmmAlQura): bool
    {
        return Arabic::isHijriDate($value, $calendar);
    }

    /** Format a Gregorian or Hijri date with Arabic month and weekday names. */
    public function formatDate(
        DateTimeInterface|HijriDate|string $date,
        string $pattern = 'l j F Y',
        MonthNames $names = MonthNames::Standard,
        DigitSet $digits = DigitSet::Latin,
    ): string {
        return Arabic::formatDate($date, $pattern, $names, $digits);
    }

    /** Get a Hijri month name (1 = محرم ... 12 = ذو الحجة). */
    public function hijriMonthName(int $month): string
    {
        return Arabic::hijriMonthName($month);
    }

    /** Get a Gregorian month name in Arabic. */
    public function monthName(int $month, MonthNames $names = MonthNames::Standard): string
    {
        return Arabic::monthName($month, $names);
    }

    /** Get an Arabic weekday name (0 = الأحد ... 6 = السبت). */
    public function weekdayName(int $weekday): string
    {
        return Arabic::weekdayName($weekday);
    }

    /**
     * Read a value from the Laravel config, or return the default outside Laravel.
     */
    private function config(string $key, mixed $default = null): mixed
    {
        if (! function_exists('config')) {
            return $default;
        }

        return \config('php-arabic-support.'.$key, $default);
    }

    /**
     * Read a string config value, or null when it is missing or empty.
     */
    private function configuredString(string $key): ?string
    {
        $value = $this->config($key);

        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    /**
     * Read the configured blocked words.
     *
     * @return array<array-key, mixed>|string
     */
    private function configuredWords(): array|string
    {
        $words = $this->config('profanity.words', []);

        return is_array($words) || is_string($words) ? $words : [];
    }
}
