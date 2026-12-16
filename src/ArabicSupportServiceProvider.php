<?php

declare(strict_types=1);

namespace ArabicSupport;

use ArabicSupport\Enums\DigitSet;
use ArabicSupport\Enums\Gender;
use ArabicSupport\Enums\SlugMode;
use ArabicSupport\Laravel\Facades\Arabic as ArabicFacade;
use ArabicSupport\Numbers\Currency;
use DateTimeInterface;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/**
 * Laravel service provider for optional framework integration.
 */
final class ArabicSupportServiceProvider extends ServiceProvider
{
    /** Register services in the Laravel container. */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/php-arabic-support.php', 'php-arabic-support');

        $this->app->singleton('php-arabic', static fn (): ArabicManager => new ArabicManager);
        $this->app->alias('php-arabic', ArabicManager::class);
    }

    /** Publish configuration and translations, and register Laravel macros. */
    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'arabic-support');

        if (function_exists('config_path')) {
            $this->publishes([
                __DIR__.'/../config/php-arabic-support.php' => \config_path('php-arabic-support.php'),
            ], 'php-arabic-support-config');
        }

        if (function_exists('lang_path')) {
            $this->publishes([
                __DIR__.'/../resources/lang' => \lang_path('vendor/arabic-support'),
            ], 'php-arabic-support-lang');
        }

        $this->registerMacros();
    }

    /**
     * Register Illuminate\Support\Str macros when Laravel is available.
     */
    private function registerMacros(): void
    {
        if (! class_exists(Str::class)) {
            return;
        }

        $macros = [
            'arabicSlug' => fn (string $text, SlugMode $mode = SlugMode::Unicode, string $separator = '-'): string => Arabic::slug($text, $mode, $separator),
            'arabicSearchKey' => fn (string $text): string => Arabic::searchKey($text),
            'stripArabicDiacritics' => fn (string $text): string => Arabic::stripDiacritics($text),
            'arabicExcerpt' => fn (string $text, int $limit = 200, string $end = ' ...'): string => Arabic::excerpt($text, $limit, $end),
            'arabicNumberToWords' => fn (int|string $number, Gender $gender = Gender::Masculine): string => Arabic::numberToWords($number, $gender),
            'arabicCurrency' => fn (int|float|string $amount, Currency|string|null $currency = null, ?string $suffix = null): string => ArabicFacade::currencyToWords($amount, $currency, suffix: $suffix),
            'arabicPlural' => fn (int|float|string $count, array|string $forms, DigitSet $digits = DigitSet::Latin): string => Arabic::plural($count, $forms, $digits),
            'arabicDate' => fn (DateTimeInterface|string $date, string $pattern = 'l j F Y'): string => Arabic::formatDate($date, $pattern),
            'hijriDate' => fn (DateTimeInterface|string $date, string $pattern = 'l j F Y'): string => Arabic::toHijri($date)->format($pattern),
            'fixArabicKeyboard' => fn (string $text): string => Arabic::fixKeyboardLayout($text),
            'arabicPhoneticKey' => fn (string $text): string => Arabic::phoneticKey($text),
        ];

        foreach ($macros as $name => $macro) {
            if (! Str::hasMacro($name)) {
                Str::macro($name, $macro);
            }
        }
    }
}
