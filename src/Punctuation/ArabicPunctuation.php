<?php

declare(strict_types=1);

namespace ArabicSupport\Punctuation;

use ArabicSupport\Compat\Regex;
use ArabicSupport\Compat\StringSupport;

/**
 * Normalizes punctuation spacing in Arabic and mixed-language text.
 */
final class ArabicPunctuation
{
    /**
     * Normalize spacing inside quotation marks and add a single space after
     * Arabic/common punctuation when followed by text.
     *
     * Only horizontal whitespace directly inside matching quotation marks is
     * removed. Whitespace outside the quotation marks is preserved.
     */
    public function addSpaceAfterPunctuation(string $text): string
    {
        $text = Regex::replace(
            ['/"[ \t]*(.*?)[ \t]*"/u', '/«[ \t]*(.*?)[ \t]*»/u'],
            ['"$1"', '«$1»'],
            $text,
        );
        
        $text = Regex::replace('/([:;؟؛\?،])(?=\S)/u', '$1 ', $text);
        $text = Regex::replace('/(\.{2,}|…)(?=\S)/u', '$1 ', $text);

        return Regex::replace('/[ \t]{2,}/u', ' ', $text);
    }

    /**
     * Normalize Arabic punctuation, bracket, quote, ellipsis, horizontal spaces,
     * and Arabic conjunction waw spacing.
     *
     * This method is conservative:
     * - it does not remove leading punctuation,
     * - it does not collapse line breaks,
     * - it only collapses normal spaces/tabs inside each line.
     */
    public function normalize(string $text): string
    {
        if (StringSupport::trim($text) === '') {
            return '';
        }

        $patterns = [
            // Remove extra horizontal space before punctuation.
            '/[ \t]+([؟?!،,؛;:.])/u',

            // Normalize bracket spacing using horizontal spaces only.
            '/\([ \t]+/u',
            '/[ \t]+\)/u',
            '/\[[ \t]+/u',
            '/[ \t]+\]/u',
            '/\{[ \t]+/u',
            '/[ \t]+\}/u',

            // Normalize quote spacing using horizontal spaces only.
            '/"[ \t]*(.*?)[ \t]*"/u',
            '/«[ \t]*(.*?)[ \t]*»/u',

            // Arabic punctuation always gets one following space.
            // Newlines are preserved because the lookahead refuses whitespace.
            '/([؟،؛])[ \t]*(?=[^\s؟?!،,؛;:.])/u',

            // Latin punctuation only gets a space between letters, so times
            // (10:30), thousands separators (1,000), and URLs stay intact.
            '/(?<=[\p{L}\p{M}])([?!,;:])[ \t]*(?=\p{L})/u',

            // Add one space after a sentence-ending dot between Arabic words.
            '/(?<=[\p{Arabic}\p{M}])\.(?=\p{Arabic})/u',

            // Collapse horizontal spaces only.
            '/[ \t]+/u',
        ];

        $replacements = [
            '$1',
            '(',
            ')',
            '[',
            ']',
            '{',
            '}',
            '"$1"',
            '«$1»',
            '$1 ',
            '$1 ',
            '. ',
            ' ',
        ];

        $text = Regex::replace($patterns, $replacements, $text);

        $text = $this->normalizeConjunctionWaw($text);

        // Normalize Unicode ellipsis to three ASCII dots.
        $text = Regex::replace('/…+/u', '...', $text);

        // Normalize two or more dots into one ellipsis.
        // Also handles dots separated by horizontal spaces.
        $text = Regex::replace('/\.(?:[ \t]*\.)+/u', '...', $text);

        // Add one space after an ellipsis when immediately followed by a word or number.
        $text = Regex::replace(
            '/\.\.\.(?=[\p{L}\p{M}\p{N}])/u',
            '... ',
            $text,
        );

        return StringSupport::trim($text);
    }

    /**
     * Normalize Arabic conjunction waw spacing by attaching standalone waw to the following Arabic word.
     *
     * This removes the horizontal space after a standalone conjunction waw only when the waw appears:
     * - at the beginning of a line,
     * - after horizontal whitespace,
     * - or after punctuation plus optional horizontal spacing.
     *
     * It preserves the previous separator, so:
     * - "محمد و علي" becomes "محمد وعلي", not "محمدوعلي".
     * - ": وَ يُبَدِّلُ" becomes ": وَيُبَدِّلُ".
     * - "وَ دَمْعٍ" becomes "وَدَمْعٍ".
     *
     * Line breaks are preserved.
     */
    public function normalizeConjunctionWaw(string $text): string
    {
        $marks = '[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]*';

        return Regex::replace(
            '/(^|[ \t؟?!،,؛;:."«»()\[\]{}-]+)(و'.$marks.')[ \t]+(?=\p{Arabic})/um',
            '$1$2',
            $text
        );
    }

    /**
     * Remove leading punctuation at the beginning of each line.
     *
     * This is intentionally separate from normalize() because leading punctuation
     * can be meaningful in quotes, lists, dialogue, and imported content.
     */
    public function stripLeadingPunctuation(string $text): string
    {
        return Regex::replace('/^[ \t]*[؟?!،,؛;:.]+[ \t]*/um', '', $text);
    }
}
