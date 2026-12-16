<?php

declare(strict_types=1);

namespace ArabicSupport\Laravel\Facades;

use ArabicSupport\ArabicManager;
use ArabicSupport\ArabicText;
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
use Illuminate\Support\Facades\Facade;

/**
 * Laravel facade for the PHP Arabic Support manager.
 *
 * The @method declarations intentionally mirror ArabicManager so IDEs and
 * static-analysis tools can autocomplete facade calls without relying on
 * Laravel's dynamic proxying.
 *
 * @method static string clean(string $text)
 * @method static string sanitize(string $text, ?ArabicPolicy $policy = null, bool $stripDiacritics = false, bool $stripTatweel = true, bool $lowercase = false, bool $keepPunctuation = true)
 * @method static string sanitizePlain(string $text, bool $keepPunctuation = true)
 * @method static string sanitizeForSearch(string $text)
 * @method static string normalize(string $text, ArabicPolicy $policy = ArabicPolicy::Display)
 * @method static string searchKey(string $text)
 * @method static string slug(string $text, SlugMode $mode = SlugMode::Unicode, string $separator = '-', int $maxWords = 8, int $maxLength = 180)
 * @method static string unicodeSlug(string $text, string $separator = '-', int $maxWords = 8, int $maxLength = 180)
 * @method static string asciiSlug(string $text, string $separator = '-', int $maxWords = 8, int $maxLength = 180)
 * @method static string toAscii(string $text, bool $normalize = true, TransliterationEngine $engine = TransliterationEngine::Builtin)
 * @method static string stripDiacritics(string $text, bool $includeQuranMarks = true)
 * @method static string stripTatweel(string $text)
 * @method static string stripeTatweel(string $text)
 * @method static string normalizeWhitespace(string $text, bool $preserveNewLines = false)
 * @method static string normalizeInlineWhitespace(string $text)
 * @method static string deepTrim(string $text)
 * @method static string stripHtml(string $text)
 * @method static string stripOrderedListPrefixes(string $text)
 * @method static string excerpt(string $text, int $limit = 200, string $end = ' ...')
 * @method static string name(string $name, int $maxWords = 8, bool $applyCorrections = true, bool $normalizeAlefMaqsura = false)
 * @method static string fixPunctuation(string $text)
 * @method static string normalizeConjunctionWaw(string $text)
 * @method static string safeFilename(string $filename, string $separator = '-')
 * @method static array{characters:int, words:int, arabic_ratio:float, has_arabic:bool, is_arabic:bool, has_diacritics:bool, has_tatweel:bool, has_html:bool, has_arabic_digits:bool, has_bidi_controls:bool, has_invisible_chars:bool, has_suspicious_unicode:bool, has_presentation_forms:bool} inspect(string $text)
 * @method static int length(string $text, LengthUnit $unit = LengthUnit::Grapheme)
 * @method static int graphemeLength(string $text)
 * @method static int unicodeLength(string $text)
 * @method static int byteLength(string $text)
 * @method static string substr(string $text, int $start, ?int $length = null, LengthUnit $unit = LengthUnit::Grapheme)
 * @method static string limit(string $text, int $limit, LengthUnit $unit = LengthUnit::Grapheme, string $end = '...')
 * @method static string digitsToLatin(string $text)
 * @method static string digitsToArabicIndic(string $text)
 * @method static string digitsToEasternArabic(string $text)
 * @method static string normalizeDigits(string $text, DigitSet $target = DigitSet::Latin)
 * @method static string removeInvisible(string $text)
 * @method static string removeBidiControls(string $text)
 * @method static string securityClean(string $text)
 * @method static bool containsArabic(string $text)
 * @method static bool isArabic(string $text)
 * @method static float arabicRatio(string $text)
 * @method static bool containsBadWords(string $text, array<array-key, mixed>|string|null $words = null)
 * @method static list<string> badWords(string $text, array<array-key, mixed>|string|null $words = null)
 * @method static string normalizePresentationForms(string $text)
 * @method static string fixKeyboardLayout(string $text, KeyboardDirection $direction = KeyboardDirection::Auto, bool $convertPunctuation = true, bool $shiftedKeys = false)
 * @method static string phoneticKey(string $text, int $maxLength = 0)
 * @method static bool soundsLike(string $first, string $second)
 * @method static string numberToWords(int|string $number, Gender $gender = Gender::Masculine, GrammaticalCase $case = GrammaticalCase::Nominative)
 * @method static string ordinal(int $number, Gender $gender = Gender::Masculine, GrammaticalCase $case = GrammaticalCase::Nominative)
 * @method static string currencyToWords(int|float|string $amount, Currency|string|null $currency = null, GrammaticalCase $case = GrammaticalCase::Nominative, ?string $suffix = null, bool $showZeroSubunits = false)
 * @method static string plural(int|float|string $count, array<string,string>|string $forms, DigitSet $digits = DigitSet::Latin)
 * @method static PluralCategory pluralCategory(int|float|string $count)
 * @method static HijriDate toHijri(DateTimeInterface|string $date, HijriCalendar $calendar = HijriCalendar::UmmAlQura, int $adjustDays = 0)
 * @method static DateTimeImmutable fromHijri(int $year, int $month, int $day, HijriCalendar $calendar = HijriCalendar::UmmAlQura)
 * @method static bool isHijriDate(string $value, HijriCalendar $calendar = HijriCalendar::UmmAlQura)
 * @method static string formatDate(DateTimeInterface|HijriDate|string $date, string $pattern = 'l j F Y', MonthNames $names = MonthNames::Standard, DigitSet $digits = DigitSet::Latin)
 * @method static string hijriMonthName(int $month)
 * @method static string monthName(int $month, MonthNames $names = MonthNames::Standard)
 * @method static string weekdayName(int $weekday)
 * @method static ArabicText text(string $text)
 *
 * @see ArabicManager
 */
final class Arabic extends Facade
{
    /**
     * Return the Laravel container binding name used by the service provider.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'php-arabic';
    }
}
