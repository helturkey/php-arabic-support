<?php

declare(strict_types=1);

namespace ArabicSupport\Excerpt;

use ArabicSupport\Cleaning\TextCleaner;
use ArabicSupport\Compat\Regex;
use ArabicSupport\Compat\StringSupport;

/**
 * Builds clean excerpts from HTML or plain text without cutting words.
 */
final class TextExcerpt
{
    private readonly TextCleaner $cleaner;

    /**
     * Create an excerpt builder with an optional text cleaner.
     */
    public function __construct(?TextCleaner $cleaner = null)
    {
        $this->cleaner = $cleaner ?? new TextCleaner;
    }

    /**
     * Build an excerpt from HTML or plain text without cutting the last word.
     *
     * The limit applies to the visible text (in grapheme clusters); the $end
     * marker is appended after the cut and is not counted in the limit.
     */
    public function excerpt(string $htmlOrText, int $limit = 200, string $end = ' ...'): string
    {
        $text = $this->cleaner->stripHtml($htmlOrText, true);
        $text = $this->cleaner->normalizeWhitespace($text);

        if ($limit <= 0) {
            return '';
        }

        if (StringSupport::length($text) <= $limit) {
            return $text;
        }

        $cut = StringSupport::substr($text, 0, $limit);
        $next = StringSupport::substr($text, $limit, 1);

        // Only drop the trailing fragment when the cut landed inside a word.
        if ($next !== '' && preg_match('/^\s$/u', $next) !== 1) {
            $shorter = Regex::replace('/\s+\S*$/u', '', $cut);

            if ($shorter !== $cut && $shorter !== '') {
                $cut = $shorter;
            }
        }

        return StringSupport::trim($cut).$end;
    }
}
