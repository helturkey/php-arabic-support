<?php

declare(strict_types=1);

namespace ArabicSupport\Enums;

/**
 * Direction for wrong-keyboard-layout correction.
 */
enum KeyboardDirection: string
{
    /** Detect the direction from the text: mostly Latin letters become Arabic, otherwise Latin. */
    case Auto = 'auto';

    /** Text typed on a Latin keyboard that should have been Arabic: "hgsghl" => "السلام". */
    case LatinToArabic = 'latin_to_arabic';

    /** Text typed on an Arabic keyboard that should have been Latin: "ؤخسثغ" => "coffe". */
    case ArabicToLatin = 'arabic_to_latin';
}
