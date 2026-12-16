<?php

declare(strict_types=1);

namespace ArabicSupport\Tests\Unit;

use ArabicSupport\Arabic;
use ArabicSupport\Enums\KeyboardDirection;
use ArabicSupport\Normalization\PresentationFormsNormalizer;
use PHPUnit\Framework\TestCase;

final class InputAndMatchingTest extends TestCase
{
    public function test_latin_keys_are_converted_to_arabic(): void
    {
        $this->assertSame('السلام', Arabic::fixKeyboardLayout('hgsghl'));
        $this->assertSame('علي', Arabic::fixKeyboardLayout('ugd'));
        $this->assertSame('محمد', Arabic::fixKeyboardLayout('lpl]'));
        $this->assertSame('لا', Arabic::fixKeyboardLayout('b'));
        $this->assertSame('مرحبا 123', Arabic::fixKeyboardLayout('lvpfh 123'));
    }

    public function test_uppercase_letters_are_treated_like_lowercase_unless_shift_is_requested(): void
    {
        $this->assertSame('السلام', Arabic::fixKeyboardLayout('Hgsghl'));
        $this->assertSame('ألسلام', Arabic::fixKeyboardLayout('Hgsghl', shiftedKeys: true));
        $this->assertSame('إ', Arabic::fixKeyboardLayout('Y', KeyboardDirection::LatinToArabic, shiftedKeys: true));
    }

    public function test_arabic_keys_are_converted_back_to_latin(): void
    {
        $this->assertSame('hello', Arabic::fixKeyboardLayout('اثممخ'));
        $this->assertSame('hello', Arabic::fixKeyboardLayout('اثممخ', KeyboardDirection::ArabicToLatin));
        $this->assertSame('abc', Arabic::fixKeyboardLayout('شلاؤ'));
        // The lam-alef key is "b", so "لا" converts back to "b".
        $this->assertSame('b', Arabic::fixKeyboardLayout('لا'));
    }

    public function test_conversion_is_reversible_for_plain_letters(): void
    {
        foreach (['hello', 'password', 'ahmed', 'quickbrownfox'] as $word) {
            $arabic = Arabic::fixKeyboardLayout($word, KeyboardDirection::LatinToArabic);

            $this->assertSame($word, Arabic::fixKeyboardLayout($arabic, KeyboardDirection::ArabicToLatin));
        }
    }

    public function test_punctuation_conversion_can_be_disabled(): void
    {
        $this->assertSame('كط', Arabic::fixKeyboardLayout(";'", KeyboardDirection::LatinToArabic));
        $this->assertSame(";'", Arabic::fixKeyboardLayout(";'", KeyboardDirection::LatinToArabic, false));
        $this->assertSame(";'", Arabic::fixKeyboardLayout('كط', KeyboardDirection::ArabicToLatin));
        $this->assertSame('كط', Arabic::fixKeyboardLayout('كط', KeyboardDirection::ArabicToLatin, false));
        $this->assertSame('ش.', Arabic::fixKeyboardLayout('a.', KeyboardDirection::LatinToArabic, false));
    }

    public function test_direction_is_auto_detected(): void
    {
        $this->assertSame('مرحبا', Arabic::fixKeyboardLayout('lvpfh'));
        $this->assertSame('lvpfh', Arabic::fixKeyboardLayout('مرحبا'));
        $this->assertSame('123', Arabic::fixKeyboardLayout('123'));
        $this->assertSame('', Arabic::fixKeyboardLayout(''));
    }

    public function test_presentation_forms_are_converted(): void
    {
        $this->assertSame('لا', Arabic::normalizePresentationForms('ﻻ'));
        $this->assertSame('الله', Arabic::normalizePresentationForms('ﷲ'));
        $this->assertSame('سلام', Arabic::normalizePresentationForms('ﺳﻼم'));
        $this->assertSame('محمد', Arabic::normalizePresentationForms('ﻣﺤﻤﺪ'));
        $this->assertSame('مرحبا hello 123', Arabic::normalizePresentationForms('مرحبا hello 123'));
        $this->assertSame('', Arabic::normalizePresentationForms(''));
    }

    public function test_isolated_diacritics_do_not_gain_a_space(): void
    {
        $this->assertSame("\u{064B}", Arabic::normalizePresentationForms("\u{FE70}"));
    }

    public function test_presentation_forms_make_search_keys_match(): void
    {
        $this->assertSame(Arabic::searchKey('الله'), Arabic::searchKey('ﷲ'));
        $this->assertSame(Arabic::searchKey('محمد'), Arabic::searchKey('ﻣﺤﻤﺪ'));
        $this->assertSame(Arabic::unicodeSlug('سلام'), Arabic::unicodeSlug('ﺳﻼم'));
    }

    public function test_presentation_form_detection(): void
    {
        $normalizer = new PresentationFormsNormalizer;

        $this->assertTrue($normalizer->has('ﻻ'));
        $this->assertFalse($normalizer->has('لا'));
        $this->assertFalse($normalizer->has("invalid \xFF"));
    }

    public function test_the_mapping_table_only_contains_arabic_presentation_forms(): void
    {
        /** @var array<string,string> $map */
        $map = require __DIR__.'/../../src/Normalization/Data/PresentationForms.php';

        $this->assertGreaterThan(600, count($map));

        foreach ($map as $from => $to) {
            $code = mb_ord($from, 'UTF-8');

            $this->assertTrue(($code >= 0xFB50 && $code <= 0xFDFF) || ($code >= 0xFE70 && $code <= 0xFEFF));
            $this->assertNotSame('', $to);
            $this->assertSame(0, preg_match('/[\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u', $to), "Not fully expanded: $code");
        }
    }

    public function test_phonetic_keys_group_spelling_variants(): void
    {
        $groups = [
            ['محمد', 'مُحَمَّد', 'محمود'],
            ['احمد', 'أحمد', 'إحمد'],
            ['ابراهيم', 'إبراهيم', 'ابرهيم'],
            ['ثروت', 'سروت'],
            ['حسين', 'حسن'],
            ['عبد الله', 'عبدالله', 'عبد اللّه'],
            ['فاطمة', 'فاطمه', 'فاطم'],
            ['أبو بكر', 'ابوبكر'],
        ];

        foreach ($groups as $group) {
            $keys = array_unique(array_map(Arabic::phoneticKey(...), $group));

            $this->assertCount(1, $keys, implode(' / ', $group).' => '.implode(', ', $keys));
        }
    }

    public function test_phonetic_keys_keep_different_names_apart(): void
    {
        $this->assertNotSame(Arabic::phoneticKey('محمد'), Arabic::phoneticKey('احمد'));
        $this->assertNotSame(Arabic::phoneticKey('علي'), Arabic::phoneticKey('عمر'));
        $this->assertNotSame(Arabic::phoneticKey('سارة'), Arabic::phoneticKey('سلمى'));
    }

    public function test_phonetic_key_details(): void
    {
        $this->assertSame('MHMD', Arabic::phoneticKey('محمد'));
        $this->assertSame('MH', Arabic::phoneticKey('محمد', 2));
        $this->assertSame('', Arabic::phoneticKey(''));
        $this->assertSame('', Arabic::phoneticKey('!!!'));
        $this->assertSame('AHMD7', Arabic::phoneticKey('Ahmd7'));
        $this->assertTrue(Arabic::soundsLike('محمد', 'محمود'));
        $this->assertFalse(Arabic::soundsLike('محمد', 'علي'));
        $this->assertFalse(Arabic::soundsLike('', ''));
    }

    public function test_profanity_filter_exact_and_variant_matching(): void
    {
        $words = ['شرير', 'سيء'];

        $this->assertTrue(Arabic::containsBadWords('أنت شِرِّير جدا', $words));
        $this->assertSame(['شرير'], Arabic::badWords('أنت شرير جدا', $words));
        $this->assertFalse(Arabic::containsBadWords('هذا شريرة', $words));
        $this->assertFalse(Arabic::containsBadWords('نص عادي', $words));
        $this->assertFalse(Arabic::containsBadWords('أي نص', []));
        $this->assertFalse(Arabic::containsBadWords('أي نص', null));
    }

    public function test_profanity_filter_evasion_options_are_opt_in(): void
    {
        $words = ['شرير'];

        $this->assertFalse(Arabic::containsBadWords('انت شرررير', $words));
        $this->assertTrue(Arabic::containsBadWords('انت شرررير', $words, collapseRepeats: true));

        $this->assertFalse(Arabic::containsBadWords('انت ش.ر.ي.ر', $words));
        $this->assertTrue(Arabic::containsBadWords('انت ش.ر.ي.ر', $words, ignoreSeparators: true));
        $this->assertTrue(Arabic::containsBadWords('انت ش ر ي ر', $words, ignoreSeparators: true));
        $this->assertFalse(Arabic::containsBadWords('بشريرة', $words, true, true));
    }
}
