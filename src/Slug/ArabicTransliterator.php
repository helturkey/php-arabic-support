<?php

declare(strict_types=1);

namespace ArabicSupport\Slug;

use ArabicSupport\Compat\Regex;
use ArabicSupport\Enums\ArabicPolicy;
use ArabicSupport\Enums\TransliterationEngine;
use ArabicSupport\Normalization\ArabicNormalizer;
use ArabicSupport\Normalization\DiacriticsStripper;
use ArabicSupport\Normalization\PresentationFormsNormalizer;
use ArabicSupport\Normalization\TatweelStripper;
use ArabicSupport\Numbers\ArabicDigits;
use Transliterator;

/**
 * Converts Arabic text to a Latin/ASCII approximation.
 *
 * The built-in engine is deterministic and does not depend on ext-intl, so the
 * same text always produces the same ASCII output on every server.
 */
final class ArabicTransliterator
{
    /** @var array<string,string> */
    private const MAP = [
        'ء' => '',
        'أ' => 'a', 'إ' => 'i', 'آ' => 'a', 'ٱ' => 'a', 'ا' => 'a',
        'ب' => 'b', 'ت' => 't', 'ث' => 'th', 'ج' => 'j',
        'ح' => 'h', 'خ' => 'kh', 'د' => 'd', 'ذ' => 'dh', 'ر' => 'r',
        'ز' => 'z', 'س' => 's', 'ش' => 'sh', 'ص' => 's', 'ض' => 'd',
        'ط' => 't', 'ظ' => 'z', 'ع' => 'a', 'غ' => 'gh', 'ف' => 'f',
        'ق' => 'q', 'ك' => 'k', 'ک' => 'k', 'ل' => 'l', 'م' => 'm',
        'ن' => 'n', 'ه' => 'h', 'ة' => 'a', 'و' => 'w', 'ؤ' => 'w',
        'ي' => 'y', 'ی' => 'y', 'ى' => 'a', 'ئ' => 'y',
        // Persian, Kurdish, and Urdu letters.
        'پ' => 'p', 'چ' => 'ch', 'ژ' => 'zh', 'گ' => 'g', 'ڤ' => 'v',
        'ھ' => 'h', 'ہ' => 'h', 'ے' => 'y', 'ٹ' => 't', 'ڈ' => 'd',
        'ڑ' => 'r', 'ں' => 'n',
        // Arabic punctuation and separators.
        '،' => ',', '؛' => ';', '؟' => '?', '٪' => '%', '٫' => '.', '٬' => ',',
        '«' => '"', '»' => '"', '–' => '-', '—' => '-', '‘' => "'", '’' => "'",
        '“' => '"', '”' => '"', '…' => '...',
    ];

    /**
     * Create an Arabic transliterator with injectable helpers.
     */
    public function __construct(
        private readonly ArabicNormalizer $normalizer = new ArabicNormalizer,
        private readonly TatweelStripper $tatweel = new TatweelStripper,
        private readonly DiacriticsStripper $diacritics = new DiacriticsStripper,
        private readonly ArabicDigits $digits = new ArabicDigits,
        private readonly TransliterationEngine $engine = TransliterationEngine::Builtin,
        private readonly PresentationFormsNormalizer $presentationForms = new PresentationFormsNormalizer,
    ) {}

    /**
     * Transliterate text to ASCII.
     *
     * When $normalize is true, slug-oriented normalization is applied before
     * transliteration. Set it to false when you want a closer transliteration of
     * the original spelling while still removing non-ASCII combining marks.
     *
     * The engine defaults to the one given to the constructor.
     */
    public function toAscii(string $text, bool $normalize = true, ?TransliterationEngine $engine = null): string
    {
        $engine ??= $this->engine;

        if ($normalize) {
            $text = $this->normalizer->normalize($text, ArabicPolicy::Slug);
        } else {
            $text = $this->presentationForms->normalize($text);
            $text = $this->tatweel->strip($text);
            $text = $this->diacritics->strip($text, true);
            $text = $this->digits->toLatin($text);
        }

        if ($engine === TransliterationEngine::Icu) {
            $icu = $this->icu($text);

            if ($icu !== null) {
                return $icu;
            }
        }

        return $this->finalize(strtr($text, self::MAP));
    }

    /**
     * Transliterate using ICU, or return null when it is unavailable.
     */
    private function icu(string $text): ?string
    {
        if (! class_exists(Transliterator::class)) {
            return null;
        }

        $transliterator = Transliterator::create('Any-Latin; Latin-ASCII; NFD; [:Nonspacing Mark:] Remove; NFC');

        if (! $transliterator instanceof Transliterator) {
            return null;
        }

        $result = $transliterator->transliterate($text);

        if (! is_string($result) || $result === '') {
            return null;
        }

        return $this->finalize($result);
    }

    /**
     * Convert remaining digits and drop every non-ASCII character.
     */
    private function finalize(string $text): string
    {
        return Regex::replace('/[^\x20-\x7E]/', '', $this->digits->toLatin($text));
    }
}
