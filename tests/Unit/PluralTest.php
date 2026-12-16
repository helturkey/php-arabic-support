<?php

declare(strict_types=1);

namespace ArabicSupport\Tests\Unit;

use ArabicSupport\Arabic;
use ArabicSupport\Enums\DigitSet;
use ArabicSupport\Enums\PluralCategory;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PluralTest extends TestCase
{
    private const BOOKS = 'لا كتب|كتاب واحد|كتابان|:count كتب|:count كتابًا|:count كتاب';

    public function test_categories_follow_cldr(): void
    {
        $expected = [
            0 => PluralCategory::Zero, 1 => PluralCategory::One, 2 => PluralCategory::Two,
            3 => PluralCategory::Few, 10 => PluralCategory::Few, 11 => PluralCategory::Many,
            99 => PluralCategory::Many, 100 => PluralCategory::Other, 101 => PluralCategory::Other,
            102 => PluralCategory::Other, 103 => PluralCategory::Few, 110 => PluralCategory::Few,
            111 => PluralCategory::Many, 199 => PluralCategory::Many, 200 => PluralCategory::Other,
            1003 => PluralCategory::Few, 1011 => PluralCategory::Many,
        ];

        foreach ($expected as $count => $category) {
            $this->assertSame($category, Arabic::pluralCategory($count), (string) $count);
        }

        $this->assertSame(PluralCategory::Other, Arabic::pluralCategory(2.5));
        $this->assertSame(PluralCategory::Few, Arabic::pluralCategory('٣'));
        $this->assertSame(PluralCategory::Few, Arabic::pluralCategory(3.0));
        $this->assertSame(PluralCategory::Few, Arabic::pluralCategory(-3));
    }

    public function test_pipe_forms_pick_the_right_noun(): void
    {
        $expected = [
            0 => 'لا كتب', 1 => 'كتاب واحد', 2 => 'كتابان', 3 => '3 كتب',
            11 => '11 كتابًا', 100 => '100 كتاب', 103 => '103 كتب', 200 => '200 كتاب', 250 => '250 كتابًا',
        ];

        foreach ($expected as $count => $text) {
            $this->assertSame($text, Arabic::plural($count, self::BOOKS), (string) $count);
        }
    }

    public function test_digit_sets_are_applied_to_the_count(): void
    {
        $this->assertSame('٣ كتب', Arabic::plural(3, self::BOOKS, DigitSet::ArabicIndic));
        $this->assertSame('۱۱ كتابًا', Arabic::plural(11, self::BOOKS, DigitSet::EasternArabic));
    }

    public function test_array_forms_fall_back_to_the_nearest_category(): void
    {
        $forms = ['one' => 'سيارة', 'few' => ':count سيارات', 'other' => ':count سيارة'];

        $this->assertSame('سيارة', Arabic::plural(1, $forms));
        $this->assertSame('5 سيارات', Arabic::plural(5, $forms));
        $this->assertSame('15 سيارة', Arabic::plural(15, $forms));
        $this->assertSame('0 سيارة', Arabic::plural(0, $forms));
        $this->assertSame('2 سيارة', Arabic::plural(2, $forms));
    }

    public function test_decimals_use_the_other_form(): void
    {
        $this->assertSame('2.5 كتاب', Arabic::plural(2.5, self::BOOKS));
        $this->assertSame('0.1 كتاب', Arabic::plural('0.1', self::BOOKS));
    }

    public function test_invalid_forms_and_counts_throw(): void
    {
        foreach ([
            static fn () => Arabic::plural(1, 'a|b'),
            static fn () => Arabic::plural(1, []),
            static fn () => Arabic::plural(1, ['bogus' => 'x']),
            static fn () => Arabic::plural('abc', self::BOOKS),
            static fn () => Arabic::plural(NAN, self::BOOKS),
        ] as $callback) {
            try {
                $callback();
                $this->fail('Expected InvalidArgumentException');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
