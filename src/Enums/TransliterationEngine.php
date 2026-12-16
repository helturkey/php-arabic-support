<?php

declare(strict_types=1);

namespace ArabicSupport\Enums;

/**
 * Engine used to transliterate Arabic text to ASCII.
 */
enum TransliterationEngine: string
{
    /**
     * Built-in transliteration table.
     *
     * Produces identical output on every server, whether or not ext-intl is
     * installed. This is the default so generated slugs and URLs stay stable.
     */
    case Builtin = 'builtin';

    /**
     * ICU transliteration through ext-intl (Any-Latin; Latin-ASCII).
     *
     * Output depends on the installed ICU version and may differ between servers.
     * Falls back to the built-in table when ext-intl is not available.
     */
    case Icu = 'icu';
}
