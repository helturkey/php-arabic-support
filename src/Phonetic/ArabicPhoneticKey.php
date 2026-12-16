<?php

declare(strict_types=1);

namespace ArabicSupport\Phonetic;

use ArabicSupport\Compat\StringSupport;
use ArabicSupport\Normalization\ArabicNormalizer;

/**
 * Builds a phonetic key for fuzzy matching of Arabic names (an Arabic Soundex).
 *
 * Names are often spelled differently for the same person: محمد / محمود,
 * ثروت / سروت, حسين / حسن, عبدالله / عبد الله. Two names with the same key
 * are likely the same name.
 *
 * Rules:
 *  - Text is normalized for search (diacritics, alef/hamza folding, ى/ي, ة/ه).
 *  - Spaces and hyphens are removed, and a leading "ال" is removed from each word.
 *  - Letters that are commonly confused across dialects share a code:
 *      ت ط => T   ث س ص => S   ز ذ ظ => Z   د ض => D   ك ق => K   ح ه => H
 *  - ع is kept as E; the long vowels و ي ا are dropped except at the start.
 *  - Repeated codes collapse and a trailing H (from ة/ه) is dropped.
 *
 * The key is intentionally lossy. Use it to find candidates, not to prove identity.
 */
final class ArabicPhoneticKey
{
    /** @var array<string,string> */
    private const CODES = [
        'ب' => 'B', 'ت' => 'T', 'ط' => 'T', 'ث' => 'S', 'س' => 'S', 'ص' => 'S',
        'ج' => 'J', 'ح' => 'H', 'ه' => 'H', 'خ' => 'X', 'د' => 'D', 'ض' => 'D',
        'ذ' => 'Z', 'ز' => 'Z', 'ظ' => 'Z', 'ر' => 'R', 'ش' => 'C', 'غ' => 'G',
        'ف' => 'F', 'ق' => 'K', 'ك' => 'K', 'ل' => 'L', 'م' => 'M', 'ن' => 'N',
        'ع' => 'E',
    ];

    /** @var array<string,string> Vowel-like letters and the code they get when they start the name. */
    private const VOWELS = [
        'ا' => 'A', 'ء' => 'A', 'ئ' => 'A', 'و' => 'W', 'ي' => 'Y', 'ى' => 'Y',
    ];

    /**
     * Create a phonetic key builder.
     */
    public function __construct(
        private readonly ArabicNormalizer $normalizer = new ArabicNormalizer,
    ) {}

    /**
     * Build the phonetic key for a name or short phrase.
     *
     * @param  int  $maxLength  Truncate the key to this many characters. Use 0 for no limit.
     */
    public function key(string $text, int $maxLength = 0): string
    {
        $normalized = $this->normalizer->searchKey($text);
        $words = preg_split('/[\s\-_]+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY);

        if ($words === false || $words === []) {
            return '';
        }

        $joined = '';

        foreach ($words as $word) {
            if (StringSupport::length($word) > 3 && str_starts_with($word, 'ال')) {
                $word = substr($word, strlen('ال'));
            }

            $joined .= $word;
        }

        $characters = preg_split('//u', $joined, -1, PREG_SPLIT_NO_EMPTY);

        if ($characters === false) {
            return '';
        }

        $key = '';
        $previous = '';

        foreach ($characters as $index => $character) {
            if (isset(self::CODES[$character])) {
                $code = self::CODES[$character];
            } elseif (isset(self::VOWELS[$character])) {
                if ($index !== 0) {
                    continue;
                }

                $code = self::VOWELS[$character];
            } elseif (preg_match('/^[A-Za-z0-9]$/', $character) === 1) {
                $code = strtoupper($character);
            } else {
                continue;
            }

            if ($code !== $previous) {
                $key .= $code;
                $previous = $code;
            }
        }

        if (strlen($key) > 2 && str_ends_with($key, 'H')) {
            $key = substr($key, 0, -1);
        }

        return $maxLength > 0 ? substr($key, 0, $maxLength) : $key;
    }

    /**
     * Determine whether two names are phonetically equivalent.
     */
    public function matches(string $first, string $second): bool
    {
        $a = $this->key($first);

        return $a !== '' && $a === $this->key($second);
    }
}
