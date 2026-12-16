<?php

declare(strict_types=1);

namespace ArabicSupport\Tests\Unit;

use ArabicSupport\Arabic;
use ArabicSupport\Enums\Gender;
use ArabicSupport\Enums\GrammaticalCase;
use ArabicSupport\Exceptions\InvalidNumberException;
use ArabicSupport\Numbers\Currency;
use ArabicSupport\Numbers\CurrencyUnit;
use PHPUnit\Framework\TestCase;

final class NumberToWordsTest extends TestCase
{
    protected function tearDown(): void
    {
        Currency::reset();
    }

    public function test_cardinals_below_one_hundred(): void
    {
        $expected = [
            0 => 'صفر', 1 => 'واحد', 2 => 'اثنان', 3 => 'ثلاثة', 10 => 'عشرة',
            11 => 'أحد عشر', 12 => 'اثنا عشر', 13 => 'ثلاثة عشر', 19 => 'تسعة عشر',
            20 => 'عشرون', 21 => 'واحد وعشرون', 22 => 'اثنان وعشرون', 35 => 'خمسة وثلاثون',
            58 => 'ثمانية وخمسون', 99 => 'تسعة وتسعون',
        ];

        foreach ($expected as $number => $words) {
            $this->assertSame($words, Arabic::numberToWords($number), (string) $number);
        }
    }

    public function test_hundreds_thousands_and_millions(): void
    {
        $expected = [
            100 => 'مائة', 101 => 'مائة وواحد', 123 => 'مائة وثلاثة وعشرون', 200 => 'مائتان',
            215 => 'مائتان وخمسة عشر', 300 => 'ثلاثمائة', 999 => 'تسعمائة وتسعة وتسعون',
            1000 => 'ألف', 1001 => 'ألف وواحد', 1100 => 'ألف ومائة', 2000 => 'ألفان',
            2025 => 'ألفان وخمسة وعشرون', 3000 => 'ثلاثة آلاف', 10000 => 'عشرة آلاف',
            11000 => 'أحد عشر ألفًا', 12000 => 'اثنا عشر ألفًا', 21000 => 'واحد وعشرون ألفًا',
            100000 => 'مائة ألف', 200000 => 'مائتا ألف',
            1000000 => 'مليون', 2000000 => 'مليونان', 3000005 => 'ثلاثة ملايين وخمسة',
            1234567 => 'مليون ومائتان وأربعة وثلاثون ألفًا وخمسمائة وسبعة وستون',
            15000000000 => 'خمسة عشر مليارًا',
        ];

        foreach ($expected as $number => $words) {
            $this->assertSame($words, Arabic::numberToWords($number), (string) $number);
        }
    }

    public function test_maximum_and_negative_numbers(): void
    {
        $this->assertStringStartsWith('تسعمائة وتسعة وتسعون تريليونًا', Arabic::numberToWords(999_999_999_999_999));
        $this->assertSame('سالب خمسة وأربعون', Arabic::numberToWords(-45));
        $this->assertSame('صفر', Arabic::numberToWords('-0'));
    }

    public function test_numeric_strings_with_arabic_digits(): void
    {
        $this->assertSame('مائة وخمسة وعشرون', Arabic::numberToWords('١٢٥'));
        $this->assertSame('مائة وخمسة وعشرون', Arabic::numberToWords('۱۲۵'));
        $this->assertSame('ثلاثة', Arabic::numberToWords(' 3 '));
    }

    public function test_invalid_numbers_throw(): void
    {
        foreach (['abc', '1.5', '', '1e3', '1000000000000000'] as $input) {
            try {
                Arabic::numberToWords($input);
                $this->fail("Expected an exception for \"$input\"");
            } catch (InvalidNumberException $e) {
                $this->assertInstanceOf(\InvalidArgumentException::class, $e);
            }
        }

        $this->expectException(InvalidNumberException::class);
        Arabic::numberToWords(1_000_000_000_000_000);
    }

    public function test_feminine_counted_nouns(): void
    {
        $this->assertSame('ثلاث', Arabic::numberToWords(3, Gender::Feminine));
        $this->assertSame('إحدى عشرة', Arabic::numberToWords(11, Gender::Feminine));
        $this->assertSame('اثنتا عشرة', Arabic::numberToWords(12, Gender::Feminine));
        $this->assertSame('ثماني عشرة', Arabic::numberToWords(18, Gender::Feminine));
        $this->assertSame('إحدى وعشرون', Arabic::numberToWords(21, Gender::Feminine));
        $this->assertSame('اثنتان وعشرون', Arabic::numberToWords(22, Gender::Feminine));
        $this->assertSame('ألف وخمس', Arabic::numberToWords(1005, Gender::Feminine));
        $this->assertSame('ثلاثة آلاف وثلاث', Arabic::numberToWords(3003, Gender::Feminine));
    }

    public function test_oblique_cases(): void
    {
        $accusative = GrammaticalCase::Accusative;

        $this->assertSame('اثنين', Arabic::numberToWords(2, case: $accusative));
        $this->assertSame('اثني عشر', Arabic::numberToWords(12, case: $accusative));
        $this->assertSame('عشرين', Arabic::numberToWords(20, case: $accusative));
        $this->assertSame('مائتين', Arabic::numberToWords(200, case: $accusative));
        $this->assertSame('مائتي ألف', Arabic::numberToWords(200000, case: $accusative));
        $this->assertSame('ألفين واثنين وعشرين', Arabic::numberToWords(2022, case: GrammaticalCase::Genitive));
        $this->assertSame('مليونين', Arabic::numberToWords(2000000, case: $accusative));
    }

    public function test_ordinals(): void
    {
        $this->assertSame('الأول', Arabic::ordinal(1));
        $this->assertSame('الأولى', Arabic::ordinal(1, Gender::Feminine));
        $this->assertSame('الثالث', Arabic::ordinal(3));
        $this->assertSame('العاشرة', Arabic::ordinal(10, Gender::Feminine));
        $this->assertSame('الحادي عشر', Arabic::ordinal(11));
        $this->assertSame('الحادية عشرة', Arabic::ordinal(11, Gender::Feminine));
        $this->assertSame('التاسع عشر', Arabic::ordinal(19));
        $this->assertSame('العشرون', Arabic::ordinal(20));
        $this->assertSame('العشرين', Arabic::ordinal(20, case: GrammaticalCase::Genitive));
        $this->assertSame('الحادي والعشرون', Arabic::ordinal(21));
        $this->assertSame('الخامسة والأربعون', Arabic::ordinal(45, Gender::Feminine));
        $this->assertSame('المائة', Arabic::ordinal(100));
    }

    public function test_ordinals_outside_the_supported_range_throw(): void
    {
        $this->expectException(InvalidNumberException::class);
        Arabic::ordinal(101);
    }

    public function test_currency_nouns_follow_arabic_number_agreement(): void
    {
        $expected = [
            0 => 'صفر جنيه مصري',
            1 => 'جنيه مصري واحد',
            2 => 'جنيهان مصريان',
            3 => 'ثلاثة جنيهات مصرية',
            10 => 'عشرة جنيهات مصرية',
            11 => 'أحد عشر جنيهًا مصريًا',
            25 => 'خمسة وعشرون جنيهًا مصريًا',
            100 => 'مائة جنيه مصري',
            103 => 'مائة وثلاثة جنيهات مصرية',
            1000 => 'ألف جنيه مصري',
            1005 => 'ألف وخمسة جنيهات مصرية',
        ];

        foreach ($expected as $amount => $words) {
            $this->assertSame($words, Arabic::currencyToWords($amount, 'EGP'), (string) $amount);
        }
    }

    public function test_currency_with_subunits_and_suffix(): void
    {
        $this->assertSame(
            'مائة وخمسة وعشرون جنيهًا مصريًا وخمسة وسبعون قرشًا فقط لا غير',
            Arabic::currencyToWords(125.75, 'EGP', suffix: 'فقط لا غير'),
        );
        $this->assertSame('خمسون قرشًا', Arabic::currencyToWords(0.5, 'EGP'));
        $this->assertSame('جنيه مصري واحد وقرش واحد', Arabic::currencyToWords('1.01', 'EGP'));
        $this->assertSame('جنيهان مصريان وقرشان', Arabic::currencyToWords('2.02', 'EGP'));
        $this->assertSame('ثلاثة جنيهات مصرية وخمسة وعشرون قرشًا', Arabic::currencyToWords('٣٫٢٥', 'EGP'));
        $this->assertSame('عشرة جنيهات مصرية وصفر قرش', Arabic::currencyToWords(10, 'EGP', showZeroSubunits: true));
    }

    public function test_currency_rounding_is_half_up_and_carries(): void
    {
        $this->assertSame('دولاران أمريكيان', Arabic::currencyToWords(1.999, 'USD'));
        $this->assertSame('ريالان سعوديان وهللة واحدة', Arabic::currencyToWords(2.005, 'SAR'));
        $this->assertSame('جنيه مصري واحد', Arabic::currencyToWords('1.004', 'EGP'));
        $this->assertSame('جنيه مصري واحد وقرش واحد', Arabic::currencyToWords('1.005', 'EGP'));
        $this->assertSame('جنيه مصري واحد وقرشان', Arabic::currencyToWords(1.015, 'EGP'));
    }

    public function test_floating_point_noise_does_not_change_money(): void
    {
        $this->assertSame(Arabic::currencyToWords('0.3', 'EGP'), Arabic::currencyToWords(0.1 + 0.2, 'EGP'));
        $this->assertSame(Arabic::currencyToWords('19.99', 'EGP'), Arabic::currencyToWords(19.99, 'EGP'));
    }

    public function test_three_decimal_currencies_and_feminine_units(): void
    {
        $this->assertSame('دينار كويتي واحد وخمسمائة فلس', Arabic::currencyToWords(1.5, 'KWD'));
        $this->assertSame('ثلاث ليرات لبنانية وثلاثة قروش', Arabic::currencyToWords(3.03, 'LBP'));
        $this->assertSame('إحدى وعشرون ليرةً لبنانيةً', Arabic::currencyToWords(21, 'LBP'));
        $this->assertSame('ريالان عمانيان وعشرون بيسةً', Arabic::currencyToWords(2.02, 'OMR'));
    }

    public function test_oblique_case_in_currency(): void
    {
        $this->assertSame('جنيهين مصريين', Arabic::currencyToWords(2, 'EGP', GrammaticalCase::Genitive));
        $this->assertSame('عشرين جنيهًا مصريًا', Arabic::currencyToWords(20, 'EGP', GrammaticalCase::Accusative));
    }

    public function test_negative_amounts(): void
    {
        $this->assertSame('سالب خمسة جنيهات مصرية', Arabic::currencyToWords(-5, 'EGP'));
        $this->assertSame('صفر جنيه مصري', Arabic::currencyToWords('-0.001', 'EGP'));
    }

    public function test_invalid_amounts_throw(): void
    {
        foreach (['abc', '1.2.3', '', NAN, INF] as $amount) {
            try {
                Arabic::currencyToWords($amount, 'EGP');
                $this->fail('Expected an exception for '.var_export($amount, true));
            } catch (InvalidNumberException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_unknown_currency_throws_and_custom_currencies_can_be_registered(): void
    {
        try {
            Arabic::currencyToWords(5, 'XXX');
            $this->fail('Expected an exception');
        } catch (InvalidNumberException) {
            $this->addToAssertionCount(1);
        }

        Currency::register(new Currency(
            'TST',
            CurrencyUnit::masculine('ثمن', 'أثمان'),
            CurrencyUnit::masculine('جزء', 'أجزاء'),
            10,
        ));

        $this->assertContains('TST', Currency::codes());
        $this->assertSame('ثلاثة أثمان وخمسة أجزاء', Arabic::currencyToWords('3.5', 'tst'));
    }

    public function test_currency_requires_a_power_of_ten_subunit(): void
    {
        $this->expectException(InvalidNumberException::class);

        new Currency('BAD', CurrencyUnit::masculine('أ', 'أأ'), CurrencyUnit::masculine('ب', 'بب'), 50);
    }

    public function test_every_builtin_currency_spells_a_sample_amount(): void
    {
        foreach (Currency::codes() as $code) {
            $text = Arabic::currencyToWords('12345.67', $code);

            $this->assertNotSame('', $text, $code);
            $this->assertStringContainsString('ألفًا', $text, $code);
            $this->assertSame(1, preg_match('//u', $text), $code);
        }
    }
}
