<?php

declare(strict_types=1);

namespace ArabicSupport\Normalization;

use ArabicSupport\Compat\Regex;

/**
 * Converts Arabic Presentation Forms back to their base letters.
 *
 * Text copied from PDFs, images, legacy systems, or shaping engines often
 * contains contextual glyph forms from the Unicode blocks Arabic Presentation
 * Forms-A (U+FB50-U+FDFF) and Arabic Presentation Forms-B (U+FE70-U+FEFF), such
 * as "ﻻ" or "ﷲ". They look identical to normal letters but compare as
 * different characters, which breaks search, matching, and slugs.
 *
 * The mapping table is generated from Unicode NFKC data and is embedded, so the
 * result is identical on every server and does not require ext-intl.
 *
 * Examples:
 *   "ﻻ"  => "لا"
 *   "ﷲ"  => "الله"
 *   "ﺳﻼم" => "سلام"
 */
final class PresentationFormsNormalizer
{
    /** Matches any Arabic Presentation Forms-A or -B code point. */
    private const PATTERN = '/[\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u';

    /** @var array<string,string>|null */
    private static ?array $map = null;

    /**
     * Replace presentation-form glyphs with their base Arabic letters.
     */
    public function normalize(string $text): string
    {
        if ($text === '' || ! $this->has($text)) {
            return $text;
        }

        return Regex::replace('/\x{FEFF}/u', '', strtr($text, self::map()));
    }

    /**
     * Determine whether the text contains Arabic Presentation Forms characters.
     */
    public function has(string $text): bool
    {
        return preg_match(self::PATTERN, $text) === 1;
    }

    /**
     * Get the presentation-form mapping table.
     *
     * @return array<string,string>
     */
    private static function map(): array
    {
        if (self::$map === null) {
            /** @var array<string,string> $map */
            $map = require __DIR__.'/Data/PresentationForms.php';
            self::$map = $map;
        }

        return self::$map;
    }
}
