<?php

declare(strict_types=1);

namespace ArabicSupport\Enums;

/**
 * Grammatical gender of the counted noun.
 *
 * Arabic numerals 3-10 take the opposite gender of the counted noun, so the
 * number words depend on the gender of what is being counted.
 */
enum Gender: string
{
    /** Masculine counted noun, such as كتاب or دينار. */
    case Masculine = 'masculine';

    /** Feminine counted noun, such as سيارة or ليرة. */
    case Feminine = 'feminine';
}
