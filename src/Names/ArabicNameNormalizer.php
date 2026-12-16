<?php

declare(strict_types=1);

namespace ArabicSupport\Names;

use ArabicSupport\Cleaning\TextCleaner;
use ArabicSupport\Compat\StringSupport;
use ArabicSupport\Normalization\DiacriticsStripper;
use ArabicSupport\Normalization\TatweelStripper;

/**
 * Normalizes common Arabic name spelling for display-oriented use cases.
 *
 * The default behavior is conservative: it does not convert alef maqsura (ى)
 * to ya (ي), because that can change display names such as "عيسى".
 *
 * Word-level rules only apply at the start of a word, so letters inside a
 * longer word are never rewritten.
 */
final class ArabicNameNormalizer
{
    /** @var array<string,string> */
    private const DEFAULT_CORRECTIONS = [
        'احمد' => 'أحمد',
        'امين' => 'أمين',
        'اسامة' => 'أسامة',
        'جمعه' => 'جمعة',
        'امنة' => 'آمنة',
        'ابان' => 'أبان',
        'ابراهيم' => 'إبراهيم',
        'اسحاق' => 'إسحاق',
        'الياس' => 'إلياس',
        'اسلام' => 'إسلام',
        'اسماعيل' => 'إسماعيل',
        'اليسع' => 'إليسع',
    ];

    /** @var array<string,string> */
    private array $corrections;

    /**
     * @param  array<string,string>  $corrections  Optional spelling corrections keyed by normalized input.
     *                                             When provided, they replace the built-in list.
     */
    public function __construct(array $corrections = [])
    {
        $this->corrections = $corrections ?: self::DEFAULT_CORRECTIONS;
    }

    /**
     * Normalize a general Arabic display name.
     *
     * @param  int  $maxWords  Maximum number of words to keep. Use 0 to keep all words.
     * @param  bool  $applyCorrections  Apply configured display-name corrections such as احمد => أحمد.
     * @param  bool  $normalizeAlefMaqsura  Convert ى to ي. Disabled by default for display safety.
     */
    public function normalize(
        string $name,
        int $maxWords = 8,
        bool $applyCorrections = true,
        bool $normalizeAlefMaqsura = false,
    ): string {
        $cleaner = new TextCleaner;
        $name = $cleaner->keepTextCharacters($name, ' -', false, ' ');
        $name = (new TatweelStripper)->strip($name);
        $name = (new DiacriticsStripper)->strip($name, true);
        $name = $cleaner->normalizeInlineWhitespace($name);

        $words = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY);
        if (! is_array($words)) {
            return $name;
        }

        $words = $this->splitCompounds($words);

        if ($normalizeAlefMaqsura) {
            $words = array_map(static fn (string $word): string => str_replace('ى', 'ي', $word), $words);
        }

        $words = $this->normalizeSonOf($words);

        if ($maxWords > 0) {
            $words = array_slice($words, 0, $maxWords);
        }

        if ($applyCorrections) {
            foreach ($words as $index => $word) {
                $key = StringSupport::lower($word);

                if (isset($this->corrections[$key])) {
                    $words[$index] = $this->corrections[$key];
                }
            }
        }

        return implode(' ', $words);
    }

    /**
     * Split joined name prefixes into separate words: عبدالله => عبد الله, ابوالعلا => أبو العلا.
     *
     * @param  list<string>  $words
     * @return list<string>
     */
    private function splitCompounds(array $words): array
    {
        $result = [];

        foreach ($words as $word) {
            if (preg_match('/^(عبد|ابو|أبو)(ال.+)$/u', $word, $matches) === 1) {
                $prefix = $matches[1] === 'ابو' ? 'أبو' : $matches[1];
                $result[] = $prefix;
                $result[] = $matches[2];

                continue;
            }

            $result[] = $word;
        }

        return $result;
    }

    /**
     * Use "ابن" at the start of a name and "بن" between words.
     *
     * @param  list<string>  $words
     * @return list<string>
     */
    private function normalizeSonOf(array $words): array
    {
        foreach ($words as $index => $word) {
            if ($index === 0) {
                if ($word === 'بن' && count($words) > 1) {
                    $words[$index] = 'ابن';
                }

                continue;
            }

            if ($word === 'ابن') {
                $words[$index] = 'بن';
            }
        }

        return $words;
    }
}
