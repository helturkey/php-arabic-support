<?php

declare(strict_types=1);

namespace ArabicSupport\Twig;

use ArabicSupport\Arabic;
use ArabicSupport\Date\HijriDate;
use ArabicSupport\Enums\DigitSet;
use ArabicSupport\Enums\Gender;
use ArabicSupport\Enums\SlugMode;
use DateTimeInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Twig extension exposing Arabic helpers to templates (Symfony, Slim, Craft, and others).
 *
 * Register it with: $twig->addExtension(new \ArabicSupport\Twig\ArabicExtension());
 * Requires twig/twig (not installed by this package).
 *
 * Filters: arabic_slug, arabic_search_key, arabic_strip_diacritics, arabic_excerpt,
 *          arabic_digits, arabic_words, arabic_currency, arabic_plural, arabic_date, hijri_date.
 */
final class ArabicExtension extends AbstractExtension
{
    /**
     * @return list<TwigFilter>
     */
    public function getFilters(): array
    {
        return [
            new TwigFilter('arabic_slug', static fn (string $text, string $mode = 'unicode'): string => Arabic::slug($text, SlugMode::tryFrom($mode) ?? SlugMode::Unicode)),
            new TwigFilter('arabic_search_key', static fn (string $text): string => Arabic::searchKey($text)),
            new TwigFilter('arabic_strip_diacritics', static fn (string $text): string => Arabic::stripDiacritics($text)),
            new TwigFilter('arabic_excerpt', static fn (string $text, int $limit = 200): string => Arabic::excerpt($text, $limit)),
            new TwigFilter('arabic_digits', static fn (string|int|float $text, string $set = 'arabic_indic'): string => Arabic::normalizeDigits((string) $text, DigitSet::tryFrom($set) ?? DigitSet::ArabicIndic)),
            new TwigFilter('arabic_words', static fn (int|string $number, string $gender = 'masculine'): string => Arabic::numberToWords($number, Gender::tryFrom($gender) ?? Gender::Masculine)),
            new TwigFilter('arabic_currency', static fn (int|float|string $amount, string $currency = 'EGP', ?string $suffix = null): string => Arabic::currencyToWords($amount, $currency, suffix: $suffix)),
            new TwigFilter('arabic_plural', static fn (int|float|string $count, array|string $forms): string => Arabic::plural($count, $forms)),
            new TwigFilter('arabic_date', static fn (DateTimeInterface|string $date, string $pattern = 'l j F Y'): string => Arabic::formatDate($date, $pattern)),
            new TwigFilter('hijri_date', static fn (DateTimeInterface|string $date, string $pattern = 'l j F Y'): string => Arabic::toHijri($date)->format($pattern)),
        ];
    }

    /**
     * @return list<TwigFunction>
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hijri_today', static fn (string $pattern = 'l j F Y'): string => HijriDate::fromGregorian(new \DateTimeImmutable('today'))->format($pattern)),
        ];
    }
}
