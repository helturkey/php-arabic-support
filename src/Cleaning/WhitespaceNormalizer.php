<?php

declare(strict_types=1);

namespace ArabicSupport\Cleaning;

use ArabicSupport\Compat\Regex;
use ArabicSupport\Compat\StringSupport;

/**
 * Normalizes Unicode whitespace, non-breaking spaces, and invisible separators.
 *
 * This class never decodes general HTML entities. Only non-breaking-space
 * entities are converted to a space, so normalizing text can never turn
 * escaped markup such as "&lt;script&gt;" back into real markup.
 *
 * The zero-width non-joiner (U+200C) and zero-width joiner (U+200D) are kept
 * because they are part of correct Arabic-script orthography and emoji
 * sequences. Use UnicodeSecurityCleaner or ArabicPolicy::Security to remove them.
 */
final class WhitespaceNormalizer
{
    /**
     * Format characters that carry meaning and must survive normalization:
     * ZWNJ/ZWJ, Arabic number signs and the end-of-ayah mark, and emoji tag characters.
     */
    private const KEEP = '\x{200C}\x{200D}\x{0600}-\x{0605}\x{06DD}\x{08E2}\x{E0000}-\x{E007F}';

    /** Whitespace-like characters (separators, controls, format characters, newlines). */
    private const SPACE_RUN = '/(?:(?!['.self::KEEP.'])[\p{Z}\p{Cc}\p{Cf}\s])+/u';

    /** Same as SPACE_RUN but keeps new lines untouched. */
    private const INLINE_SPACE_RUN = '/(?:(?![\n'.self::KEEP.'])[\p{Z}\p{Cc}\p{Cf}\s])+/u';

    /**
     * Normalize whitespace.
     *
     * By default this collapses all whitespace, including new lines, into a
     * single inline space. Set $preserveNewLines to true to clean each line while
     * keeping line breaks.
     */
    public function normalize(string $text, bool $preserveNewLines = false): string
    {
        $text = Regex::replace('/&(?:nbsp|#160|#x0*a0);|@nbsp;/i', ' ', $text);
        $text = str_replace("\xC2\xA0", ' ', $text);

        if (! $preserveNewLines) {
            return StringSupport::trim(Regex::replace(self::SPACE_RUN, ' ', $text));
        }

        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = explode("\n", $text);

        foreach ($lines as $index => $line) {
            $lines[$index] = StringSupport::trim(Regex::replace(self::INLINE_SPACE_RUN, ' ', $line));
        }

        return StringSupport::trim(implode("\n", $lines));
    }

    /** Collapse all whitespace into inline spaces. */
    public function normalizeInline(string $text): string
    {
        return $this->normalize($text, false);
    }

    /** Trim regular and invisible Unicode whitespace after normalization. */
    public function deepTrim(string $text, bool $preserveNewLines = false): string
    {
        $text = $this->normalize($text, $preserveNewLines);

        return StringSupport::trim(Regex::replace('/(?! )(?!\n)[\p{Z}\p{Cc}\p{Cf}]/u', '', $text));
    }
}
