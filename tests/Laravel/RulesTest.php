<?php

declare(strict_types=1);

namespace ArabicSupport\Tests\Laravel;

use ArabicSupport\Enums\HijriCalendar;
use ArabicSupport\Enums\LengthUnit;
use ArabicSupport\Laravel\Rules\ArabicNumeric;
use ArabicSupport\Laravel\Rules\ContainsArabic;
use ArabicSupport\Laravel\Rules\GraphemeLength;
use ArabicSupport\Laravel\Rules\HijriDate;
use ArabicSupport\Laravel\Rules\NoBadWords;
use ArabicSupport\Laravel\Rules\NoBidiControls;
use ArabicSupport\Laravel\Rules\NoExcessiveRepetition;
use ArabicSupport\Laravel\Rules\NoInvisibleCharacters;
use ArabicSupport\Laravel\Rules\NoPresentationForms;
use ArabicSupport\Tests\Support\CollectsFailures;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RulesTest extends TestCase
{
    use CollectsFailures;

    public function test_grapheme_length_counts_visible_characters(): void
    {
        $rule = new GraphemeLength(min: 2, max: 4);

        $this->assertSame([], $this->failuresFor($rule, 'مُحَمَّد'));
        $this->assertSame([], $this->failuresFor($rule, 'علي'));
        $this->assertSame(['arabic-support::validation.length_between'], $this->failuresFor($rule, 'ع'));
        $this->assertSame(['arabic-support::validation.length_between'], $this->failuresFor($rule, 'مرحبا'));
        $this->assertSame(['arabic-support::validation.length_between'], $this->failuresFor($rule, ['array']));
    }

    public function test_grapheme_length_single_bound_messages(): void
    {
        $this->assertSame(['arabic-support::validation.length_min'], $this->failuresFor(new GraphemeLength(min: 3), 'عم'));
        $this->assertSame(['arabic-support::validation.length_max'], $this->failuresFor(new GraphemeLength(max: 3), 'علي علي'));
        $this->assertSame([], $this->failuresFor(new GraphemeLength(max: 3, unit: LengthUnit::Byte), 'a'));
        $this->assertSame(['arabic-support::validation.length_max'], $this->failuresFor(new GraphemeLength(max: 3, unit: LengthUnit::Byte), 'عع'));
    }

    public function test_grapheme_length_ignores_empty_values_and_validates_arguments(): void
    {
        $rule = new GraphemeLength(min: 5);

        $this->assertSame([], $this->failuresFor($rule, null));
        $this->assertSame([], $this->failuresFor($rule, ''));

        foreach ([static fn () => new GraphemeLength, static fn () => new GraphemeLength(min: 5, max: 2)] as $factory) {
            try {
                $factory();
                $this->fail('Expected InvalidArgumentException');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_no_excessive_repetition(): void
    {
        $rule = new NoExcessiveRepetition(3);

        $this->assertSame([], $this->failuresFor($rule, 'الله أكبر'));
        $this->assertSame([], $this->failuresFor($rule, 'ههه'));
        $this->assertSame(['arabic-support::validation.no_excessive_repetition'], $this->failuresFor($rule, 'هههههههه'));
        $this->assertSame(['arabic-support::validation.no_excessive_repetition'], $this->failuresFor($rule, 'شكراااااا'));
        $this->assertSame(['arabic-support::validation.no_excessive_repetition'], $this->failuresFor($rule, 'مرحبا ــــــ'));
        $this->assertSame(['arabic-support::validation.no_excessive_repetition'], $this->failuresFor($rule, '1111'));
        $this->assertSame([], $this->failuresFor($rule, null));
    }

    public function test_arabic_numeric(): void
    {
        $this->assertSame([], $this->failuresFor(new ArabicNumeric, '٢٠٢٦'));
        $this->assertSame([], $this->failuresFor(new ArabicNumeric, '۲۰۲۶'));
        $this->assertSame([], $this->failuresFor(new ArabicNumeric, '2026'));
        $this->assertSame([], $this->failuresFor(new ArabicNumeric, 2026));
        $this->assertSame(['arabic-support::validation.arabic_numeric'], $this->failuresFor(new ArabicNumeric, '٢٠٢٦أ'));
        $this->assertSame(['arabic-support::validation.arabic_numeric'], $this->failuresFor(new ArabicNumeric, '١٫٥'));
        $this->assertSame([], $this->failuresFor(new ArabicNumeric(allowDecimal: true), '١٫٥'));
        $this->assertSame([], $this->failuresFor(new ArabicNumeric(allowDecimal: true), '1.5'));
        $this->assertSame(['arabic-support::validation.arabic_numeric'], $this->failuresFor(new ArabicNumeric, '-5'));
        $this->assertSame([], $this->failuresFor(new ArabicNumeric(allowSign: true), '-٥'));
        $this->assertSame([], $this->failuresFor(new ArabicNumeric, null));
    }

    public function test_no_presentation_forms(): void
    {
        $rule = new NoPresentationForms;

        $this->assertSame([], $this->failuresFor($rule, 'سلام'));
        $this->assertSame(['arabic-support::validation.no_presentation_forms'], $this->failuresFor($rule, 'ﺳﻼم'));
        $this->assertSame([], $this->failuresFor($rule, null));
    }

    public function test_hijri_date(): void
    {
        $this->assertSame([], $this->failuresFor(new HijriDate, '1447-09-01'));
        $this->assertSame([], $this->failuresFor(new HijriDate, '١٤٤٧-٠٩-٠١'));
        $this->assertSame(['arabic-support::validation.hijri_date'], $this->failuresFor(new HijriDate, '1447-13-01'));
        $this->assertSame(['arabic-support::validation.hijri_date'], $this->failuresFor(new HijriDate, '1447-09-31'));
        $this->assertSame(['arabic-support::validation.hijri_date'], $this->failuresFor(new HijriDate(HijriCalendar::Civil), 'abc'));
        $this->assertSame(['arabic-support::validation.hijri_date'], $this->failuresFor(new HijriDate, 12345));
        $this->assertSame([], $this->failuresFor(new HijriDate, ''));
    }

    public function test_existing_rules_use_translation_keys(): void
    {
        $this->assertSame(['arabic-support::validation.contains_arabic'], $this->failuresFor(new ContainsArabic, 'hello'));
        $this->assertSame([], $this->failuresFor(new ContainsArabic, 'مرحبا'));
        $this->assertSame(['arabic-support::validation.no_bidi_controls'], $this->failuresFor(new NoBidiControls, "abc\u{202E}def"));
        $this->assertSame(['arabic-support::validation.no_invisible_characters'], $this->failuresFor(new NoInvisibleCharacters, "abc\u{200B}def"));
    }

    public function test_no_bad_words_uses_the_given_words(): void
    {
        $rule = new NoBadWords(['شرير']);

        $this->assertSame(['arabic-support::validation.no_bad_words'], $this->failuresFor($rule, 'أنت شرير'));
        $this->assertSame([], $this->failuresFor($rule, 'أنت طيب'));
    }

    public function test_translation_files_define_every_key_in_both_languages(): void
    {
        $en = require __DIR__.'/../../resources/lang/en/validation.php';
        $ar = require __DIR__.'/../../resources/lang/ar/validation.php';

        $this->assertSame(array_keys($en), array_keys($ar));

        $source = '';
        foreach (glob(__DIR__.'/../../src/Laravel/Rules/*.php') ?: [] as $file) {
            $source .= (string) file_get_contents($file);
        }

        preg_match_all('/arabic-support::validation\.([a-z_]+)/', $source, $matches);

        foreach (array_unique($matches[1]) as $key) {
            $key = (string) $key;

            if ($key === '') {
                continue;
            }

            $this->assertArrayHasKey($key, $en, $key);
        }

        foreach ($ar as $message) {
            $this->assertStringContainsString(':attribute', $message);
        }
    }
}
