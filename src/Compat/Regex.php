<?php

declare(strict_types=1);

namespace ArabicSupport\Compat;

/**
 * Safe PCRE helpers that never silently destroy text.
 *
 * Calling preg_replace() with the /u modifier returns null for invalid UTF-8.
 * Using "?: ''" on that result also turns a legitimate "0" into an empty string.
 * These helpers avoid both problems: invalid UTF-8 bytes are scrubbed and the
 * operation is retried, and the original text is returned when PCRE still fails.
 */
final class Regex
{
    /**
     * Matches exactly one valid UTF-8 encoded character (no /u modifier needed).
     */
    private const UTF8_CHARACTER = '/[\x00-\x7F]|[\xC2-\xDF][\x80-\xBF]|\xE0[\xA0-\xBF][\x80-\xBF]|[\xE1-\xEC\xEE\xEF][\x80-\xBF]{2}|\xED[\x80-\x9F][\x80-\xBF]|\xF0[\x90-\xBF][\x80-\xBF]{2}|[\xF1-\xF3][\x80-\xBF]{3}|\xF4[\x80-\x8F][\x80-\xBF]{2}/s';

    /**
     * This class exposes static helpers only.
     */
    private function __construct() {}

    /**
     * Replace using one or more patterns and always return a string.
     *
     * @param  string|list<string>  $pattern
     * @param  string|list<string>  $replacement
     */
    public static function replace(string|array $pattern, string|array $replacement, string $subject): string
    {
        $result = preg_replace($pattern, $replacement, $subject);

        if (is_string($result)) {
            return $result;
        }

        $scrubbed = self::scrub($subject);

        if ($scrubbed !== $subject) {
            $result = preg_replace($pattern, $replacement, $scrubbed);

            if (is_string($result)) {
                return $result;
            }
        }

        return $scrubbed;
    }

    /**
     * Remove invalid UTF-8 byte sequences from the text.
     */
    public static function scrub(string $text): string
    {
        if ($text === '' || preg_match('//u', $text) === 1) {
            return $text;
        }

        if (preg_match_all(self::UTF8_CHARACTER, $text, $matches) === false) {
            return '';
        }

        return implode('', $matches[0]);
    }
}
