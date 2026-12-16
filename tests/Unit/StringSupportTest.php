<?php

declare(strict_types=1);

namespace ArabicSupport\Tests\Unit;

use ArabicSupport\Compat\StringSupport;
use ArabicSupport\Enums\LengthUnit;
use PHPUnit\Framework\TestCase;

final class StringSupportTest extends TestCase
{
    public function test_lengths_use_the_selected_unit(): void
    {
        $this->assertSame(1, StringSupport::length('مُ', LengthUnit::Grapheme));
        $this->assertSame(2, StringSupport::length('مُ', LengthUnit::Unicode));
        $this->assertSame(4, StringSupport::length('مُ', LengthUnit::Byte));
        $this->assertSame(0, StringSupport::length(''));
    }

    public function test_substr_keeps_marks_with_their_letters(): void
    {
        $this->assertSame('مُحَ', StringSupport::substr('مُحَمَّد', 0, 2));
        $this->assertSame('مُحَمَّد', StringSupport::substr('مُحَمَّد', 0));
        $this->assertSame('مَّد', StringSupport::substr('مُحَمَّد', 2));
    }

    public function test_byte_substr_never_returns_broken_utf8(): void
    {
        foreach (range(1, 12) as $bytes) {
            $slice = StringSupport::substr('مرحبا بالعالم', 0, $bytes, LengthUnit::Byte);

            $this->assertSame(1, preg_match('//u', $slice), "Invalid UTF-8 for $bytes bytes");
            $this->assertLessThanOrEqual($bytes, strlen($slice));
        }
    }

    public function test_limit_includes_suffix_in_the_limit(): void
    {
        $this->assertSame('مُحَ...', StringSupport::limit('مُحَمَّد علي', 5, LengthUnit::Grapheme, '...'));
        $this->assertSame('قصير', StringSupport::limit('قصير', 10));
        $this->assertSame('', StringSupport::limit('نص', 0));
        $this->assertSame('..', StringSupport::limit('نص طويل جدا', 2, LengthUnit::Grapheme, '...'));
    }

    public function test_default_trim_removes_unicode_whitespace_on_every_php_version(): void
    {
        $this->assertSame('نص', StringSupport::trim("\u{00A0} نص \u{2003}\n"));
        $this->assertSame('نص ', StringSupport::ltrim("\u{00A0}  نص "));
        $this->assertSame(' نص', StringSupport::rtrim(" نص \u{2003}"));
    }

    public function test_custom_trim_characters_are_matched_as_code_points(): void
    {
        $this->assertSame('نص', StringSupport::trim('——نص——', '—'));
        $this->assertSame('نص', StringSupport::trim('--نص--', '-'));
        $this->assertSame("abc\n", StringSupport::trim("-abc\n", '-'));
        $this->assertSame('', StringSupport::trim('---', '-'));
    }

    public function test_trim_does_not_destroy_zero(): void
    {
        $this->assertSame('0', StringSupport::trim(' 0 '));
    }
}
