<?php

declare(strict_types=1);

namespace ArabicSupport\Input;

use ArabicSupport\Enums\KeyboardDirection;

/**
 * Fixes text typed with the wrong keyboard layout (Arabic 101 vs QWERTY).
 *
 * A common support and search problem: a user types "hgsghl" with an English
 * keyboard while meaning "السلام". This converter maps the keys back using the
 * standard Windows Arabic (101) layout, which is also what macOS, Android, and
 * iOS Arabic keyboards follow for the letter rows.
 */
final class KeyboardLayoutConverter
{
    /** @var array<string,string> Unshifted letter keys. */
    private const LETTERS = [
        'q' => 'ض', 'w' => 'ص', 'e' => 'ث', 'r' => 'ق', 't' => 'ف', 'y' => 'غ', 'u' => 'ع', 'i' => 'ه', 'o' => 'خ', 'p' => 'ح',
        'a' => 'ش', 's' => 'س', 'd' => 'ي', 'f' => 'ب', 'g' => 'ل', 'h' => 'ا', 'j' => 'ت', 'k' => 'ن', 'l' => 'م',
        'z' => 'ئ', 'x' => 'ء', 'c' => 'ؤ', 'v' => 'ر', 'b' => 'لا', 'n' => 'ى', 'm' => 'ة',
    ];

    /** @var array<string,string> Unshifted punctuation keys that are letters on the Arabic layout. */
    private const PUNCTUATION = [
        '[' => 'ج', ']' => 'د', ';' => 'ك', "'" => 'ط', ',' => 'و', '.' => 'ز', '/' => 'ظ', '`' => 'ذ',
    ];

    /** @var array<string,string> Shifted keys (uppercase Latin letters). */
    private const SHIFTED = [
        'T' => 'لإ', 'Y' => 'إ', 'G' => 'لأ', 'H' => 'أ', 'B' => 'لآ', 'N' => 'آ',
        'Q' => "\u{064E}", 'W' => "\u{064B}", 'E' => "\u{064F}", 'R' => "\u{064C}",
        'A' => "\u{0650}", 'S' => "\u{064D}", 'X' => "\u{0652}",
    ];

    /**
     * Convert text typed with the wrong keyboard layout.
     *
     * @param  bool  $convertPunctuation  Also convert keys that are punctuation on QWERTY but letters on the
     *                                    Arabic layout (; ' , . / [ ] `). Disable it for sentences that
     *                                    contain real punctuation.
     * @param  bool  $shiftedKeys  When converting Latin to Arabic, treat uppercase letters as Shift key
     *                             presses (H => أ, Y => إ, N => آ, Q => fatha). By default uppercase letters
     *                             convert like lowercase ones, because a stray capital is more common.
     */
    public function convert(
        string $text,
        KeyboardDirection $direction = KeyboardDirection::Auto,
        bool $convertPunctuation = true,
        bool $shiftedKeys = false,
    ): string {
        if ($direction === KeyboardDirection::Auto) {
            $direction = $this->detect($text);
        }

        return $direction === KeyboardDirection::LatinToArabic
            ? $this->latinToArabic($text, $convertPunctuation, $shiftedKeys)
            : $this->arabicToLatin($text, $convertPunctuation);
    }

    /**
     * Detect which direction a text most likely needs.
     */
    public function detect(string $text): KeyboardDirection
    {
        $latin = preg_match_all('/[A-Za-z]/', $text);
        $arabic = preg_match_all('/\p{Arabic}/u', $text);

        return ($latin === false ? 0 : $latin) > ($arabic === false ? 0 : $arabic)
            ? KeyboardDirection::LatinToArabic
            : KeyboardDirection::ArabicToLatin;
    }

    /**
     * Convert Latin key presses to the Arabic letters they produce.
     */
    private function latinToArabic(string $text, bool $convertPunctuation, bool $shiftedKeys): string
    {
        $map = $shiftedKeys ? self::SHIFTED : [];

        foreach (self::LETTERS as $key => $letter) {
            $map[$key] ??= $letter;
            $map[strtoupper($key)] ??= $letter;
        }

        if ($convertPunctuation) {
            $map += self::PUNCTUATION;
        }

        return strtr($text, $map);
    }

    /**
     * Convert Arabic letters back to the Latin keys that produce them.
     */
    private function arabicToLatin(string $text, bool $convertPunctuation): string
    {
        $map = [];

        foreach (self::LETTERS as $key => $letter) {
            $map[$letter] = $key;
        }

        foreach (self::SHIFTED as $key => $letter) {
            $map[$letter] ??= $key;
        }

        if ($convertPunctuation) {
            foreach (self::PUNCTUATION as $key => $letter) {
                $map[$letter] = $key;
            }
        }

        return strtr($text, $map);
    }
}
