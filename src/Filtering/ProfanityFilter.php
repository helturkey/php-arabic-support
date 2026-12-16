<?php

declare(strict_types=1);

namespace ArabicSupport\Filtering;

use ArabicSupport\Compat\Regex;
use ArabicSupport\Normalization\ArabicNormalizer;

/**
 * Small configurable profanity detector for Arabic text.
 *
 * Words and text are compared as search keys, so spelling variants (alef forms,
 * diacritics, tatweel, Arabic/Persian digits) always match. Two optional
 * options catch common evasion tricks:
 *
 *  - $collapseRepeats: "شرررير" matches "شرير" by collapsing repeated letters.
 *  - $ignoreSeparators: "ش.ر.ي.ر" or "ش ر ي ر" match "شرير".
 *
 * Both options increase recall and can increase false positives, so they are
 * disabled by default.
 */
final class ProfanityFilter
{
    /** @var list<string> */
    private readonly array $words;

    private readonly ArabicNormalizer $normalizer;

    /** @var list<array{word:string,pattern:string}>|null */
    private ?array $compiled = null;

    /**
     * @param  list<string>  $words
     */
    public function __construct(
        array $words = [],
        private readonly bool $collapseRepeats = false,
        private readonly bool $ignoreSeparators = false,
        ?ArabicNormalizer $normalizer = null,
    ) {
        $this->words = $words;
        $this->normalizer = $normalizer ?? new ArabicNormalizer;
    }

    /**
     * Determine whether the text contains one of the configured words.
     */
    public function contains(string $text): bool
    {
        return $this->matches($text) !== [];
    }

    /**
     * Return the configured words that appear in the text.
     *
     * @return list<string>
     */
    public function matches(string $text): array
    {
        $patterns = $this->patterns();

        if ($patterns === []) {
            return [];
        }

        $subject = $this->prepare($text);
        $found = [];

        foreach ($patterns as $entry) {
            if (preg_match($entry['pattern'], $subject) === 1) {
                $found[] = $entry['word'];
            }
        }

        return $found;
    }

    /**
     * Compile each configured word once.
     *
     * @return list<array{word:string,pattern:string}>
     */
    private function patterns(): array
    {
        if ($this->compiled !== null) {
            return $this->compiled;
        }

        $compiled = [];

        foreach ($this->words as $word) {
            $prepared = $this->prepare($word);

            if ($prepared === '') {
                continue;
            }

            $compiled[] = [
                'word' => $word,
                'pattern' => '/(?<![\p{L}\p{N}])'.$this->wordPattern($prepared).'(?![\p{L}\p{N}])/u',
            ];
        }

        return $this->compiled = $compiled;
    }

    /**
     * Build the regex body for a prepared word.
     */
    private function wordPattern(string $word): string
    {
        if (! $this->ignoreSeparators) {
            return preg_quote($word, '/');
        }

        $characters = preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY);

        if ($characters === false) {
            return preg_quote($word, '/');
        }

        return implode('[^\p{L}\p{N}]{0,2}', array_map(static fn (string $c): string => preg_quote($c, '/'), $characters));
    }

    /**
     * Convert text or a word into its comparable form.
     */
    private function prepare(string $text): string
    {
        $key = $this->normalizer->searchKey($text);

        if ($this->collapseRepeats) {
            $key = Regex::replace('/(\p{L})\1+/u', '$1', $key);
        }

        return $key;
    }
}
