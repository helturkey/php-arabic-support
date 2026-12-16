<?php

declare(strict_types=1);

namespace ArabicSupport\Tests\Unit;

use ArabicSupport\Compat\Regex;
use PHPUnit\Framework\TestCase;

final class RegexTest extends TestCase
{
    public function test_zero_is_not_destroyed(): void
    {
        $this->assertSame('0', Regex::replace('/x/', '', '0'));
        $this->assertSame('0', Regex::replace('/\p{Mn}/u', '', '0'));
    }

    public function test_invalid_utf8_is_scrubbed_instead_of_wiped(): void
    {
        $result = Regex::replace('/\s+/u', ' ', "مرحبا \xFF\xFE بالعالم");

        $this->assertSame('مرحبا بالعالم', $result);
    }

    public function test_scrub_keeps_valid_text_untouched(): void
    {
        $this->assertSame('مُحَمَّد 😀', Regex::scrub('مُحَمَّد 😀'));
        $this->assertSame('', Regex::scrub(''));
    }

    public function test_scrub_removes_only_invalid_bytes(): void
    {
        $this->assertSame('ab', Regex::scrub("a\x80b"));
        $this->assertSame('عر', Regex::scrub("ع\xC3ر"));
    }

    public function test_pattern_arrays_are_supported(): void
    {
        $this->assertSame('b b', Regex::replace(['/a/', '/c/'], ['b', 'b'], 'a c'));
    }
}
