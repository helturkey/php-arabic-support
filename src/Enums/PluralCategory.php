<?php

declare(strict_types=1);

namespace ArabicSupport\Enums;

/**
 * Arabic plural categories as defined by Unicode CLDR.
 *
 * Arabic has six categories: zero (0), one (1), two (2), few (3-10 and 103-110...),
 * many (11-99 and 111-199...), and other (100-102, 200-202... and decimals).
 */
enum PluralCategory: string
{
    case Zero = 'zero';
    case One = 'one';
    case Two = 'two';
    case Few = 'few';
    case Many = 'many';
    case Other = 'other';

    /**
     * Get the plural category for a whole number.
     */
    public static function forCount(int $count): self
    {
        $count = abs($count);
        $mod100 = $count % 100;

        return match (true) {
            $count === 0 => self::Zero,
            $count === 1 => self::One,
            $count === 2 => self::Two,
            $mod100 >= 3 && $mod100 <= 10 => self::Few,
            $mod100 >= 11 => self::Many,
            default => self::Other,
        };
    }
}
