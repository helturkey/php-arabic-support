<?php

declare(strict_types=1);

namespace ArabicSupport\Enums;

/**
 * Grammatical case (الإعراب) used for number words.
 *
 * The case changes the endings of dual forms and tens: عشرون / عشرين,
 * اثنان / اثنين, مائتان / مائتين, ألفان / ألفين.
 */
enum GrammaticalCase: string
{
    /** Nominative (مرفوع): used for subjects and the default for invoices. */
    case Nominative = 'nominative';

    /** Accusative (منصوب). Shares its number endings with the genitive. */
    case Accusative = 'accusative';

    /** Genitive (مجرور). Shares its number endings with the accusative. */
    case Genitive = 'genitive';

    /** Determine whether the case uses the oblique endings (ين). */
    public function isOblique(): bool
    {
        return $this !== self::Nominative;
    }
}
