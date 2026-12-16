<?php

declare(strict_types=1);

namespace ArabicSupport\Tests\Unit;

use ArabicSupport\Arabic;
use ArabicSupport\Cleaning\TextCleaner;
use ArabicSupport\Cleaning\WhitespaceNormalizer;
use ArabicSupport\Enums\ArabicPolicy;
use PHPUnit\Framework\TestCase;

final class CleaningTest extends TestCase
{
    public function test_zero_survives_every_cleaning_path(): void
    {
        $this->assertSame('0', Arabic::stripDiacritics('0'));
        $this->assertSame('0', Arabic::stripTatweel('0'));
        $this->assertSame('0', Arabic::clean('0'));
        $this->assertSame('0', Arabic::sanitize('0'));
        $this->assertSame('0', Arabic::sanitizeForSearch('0'));
        $this->assertSame('0', Arabic::unicodeSlug('0'));
        $this->assertSame('0', Arabic::asciiSlug('0'));
        $this->assertSame('0', Arabic::normalize('0', ArabicPolicy::Search));
        $this->assertSame('0', Arabic::stripOrderedListPrefixes('0'));
        $this->assertSame('0', Arabic::removeInvisible('0'));
        $this->assertSame('0', Arabic::normalizeWhitespace('0'));
        $this->assertSame('0', Arabic::deepTrim(' 0 '));
        $this->assertSame('0', Arabic::fixPunctuation('0'));
    }

    public function test_invalid_utf8_does_not_wipe_the_whole_text(): void
    {
        $dirty = "مرحبا\xFF بالعالم";

        $this->assertSame('مرحبا بالعالم', Arabic::normalizeWhitespace($dirty));
        $this->assertSame('مرحبا', Arabic::stripDiacritics("مرحبَا\xFF"));
        $this->assertNotSame('', Arabic::unicodeSlug($dirty));
        $this->assertNotSame('', Arabic::sanitize($dirty));
    }

    public function test_escaped_markup_is_not_reintroduced_by_clean(): void
    {
        $result = Arabic::clean('&lt;script&gt;alert(1)&lt;/script&gt;<b>مرحبا</b>');

        $this->assertStringNotContainsString('<', $result);
        $this->assertStringNotContainsString('>', $result);
        $this->assertStringContainsString('مرحبا', $result);
    }

    public function test_double_encoded_entities_are_decoded_only_once(): void
    {
        $result = Arabic::clean('&amp;lt;script&amp;gt;');

        $this->assertSame('&lt;script&gt;', $result);
    }

    public function test_script_and_style_contents_are_dropped(): void
    {
        $html = '<style>body{color:red}</style><p>مرحبا</p><script>alert("x")</script><p>بالعالم</p>';

        $this->assertSame('مرحبا بالعالم', Arabic::clean($html));
    }

    public function test_nested_tag_tricks_do_not_survive(): void
    {
        $result = Arabic::stripHtml('<scr<b>ipt>alert(1)</scr</b>ipt>');

        $this->assertStringNotContainsString('<', $result);
    }

    public function test_block_tags_keep_words_apart(): void
    {
        $this->assertSame('الأول الثاني', Arabic::clean('<p>الأول</p><p>الثاني</p>'));
        $this->assertSame('سطر سطر', Arabic::clean('سطر<br>سطر'));
    }

    public function test_html_entities_are_decoded(): void
    {
        $this->assertSame('Tom & Jerry', Arabic::stripHtml('Tom &amp; Jerry'));
        $this->assertSame('a < b', Arabic::clean('a &lt; b'));
    }

    public function test_whitespace_normalizer_does_not_decode_entities(): void
    {
        $normalizer = new WhitespaceNormalizer;

        $this->assertSame('&lt;b&gt; نص', $normalizer->normalize('&lt;b&gt;   نص'));
        $this->assertSame('a b', $normalizer->normalize('a&nbsp;b'));
        $this->assertSame('a b', $normalizer->normalize('a&#160;b'));
        $this->assertSame('a b', $normalizer->normalize("a\u{00A0}b"));
    }

    public function test_display_normalization_keeps_zwnj_and_emoji_sequences(): void
    {
        $this->assertSame("می\u{200C}خواهم", Arabic::normalize("می\u{200C}خواهم"));
        $this->assertSame("👨\u{200D}👩\u{200D}👧", Arabic::normalize("👨\u{200D}👩\u{200D}👧"));
    }

    public function test_security_policy_removes_zero_width_characters(): void
    {
        $this->assertSame('میخواهم', Arabic::normalize("می\u{200C}خواهم", ArabicPolicy::Security));
        $this->assertSame('ab', Arabic::securityClean("a\u{200B}b\u{202E}"));
    }

    public function test_unassigned_code_points_are_not_treated_as_whitespace(): void
    {
        $this->assertSame("a\u{E000}b", Arabic::normalizeWhitespace("a\u{E000}b"));
    }

    public function test_whitespace_normalization_modes(): void
    {
        $this->assertSame('سطر واحد', Arabic::normalizeWhitespace("  سطر \n\t واحد  "));
        $this->assertSame("سطر\nواحد", Arabic::normalizeWhitespace("  سطر  \r\n  واحد  ", true));
        $this->assertSame("سطر\nواحد", (new WhitespaceNormalizer)->deepTrim("  سطر \n واحد ", true));
    }

    public function test_sanitize_presets(): void
    {
        $text = '<b>أَحْمَدُ، مَدْرَسَةٌ؟ iPhone X</b>';

        $this->assertSame('أَحْمَدُ، مَدْرَسَةٌ؟ iPhone X', Arabic::sanitize($text));
        $this->assertSame('احمد مدرسه iphone x', Arabic::sanitizeForSearch($text));
        $this->assertSame('أحمد، مدرسة؟ iPhone X', Arabic::sanitizePlain($text));
    }

    public function test_ordered_list_prefixes_are_stripped(): void
    {
        $result = Arabic::stripOrderedListPrefixes("1. إنشاء حساب\n٢- تأكيد البريد\n(۳) إكمال الملف");

        $this->assertSame("إنشاء حساب\nتأكيد البريد\nإكمال الملف", $result);
    }

    public function test_plain_leading_numbers_and_decimals_are_not_list_prefixes(): void
    {
        $this->assertSame('2026 تقرير', Arabic::stripOrderedListPrefixes('2026 تقرير'));
        $this->assertSame('3.14 قيمة', Arabic::stripOrderedListPrefixes('3.14 قيمة'));
        $this->assertSame('رابع', Arabic::stripOrderedListPrefixes('4) رابع'));
        $this->assertSame("\nخامس", Arabic::stripOrderedListPrefixes("\n5: خامس"));
    }

    public function test_text_cleaner_keeps_marks_in_custom_character_sets(): void
    {
        $this->assertSame('مُحَمَّد', (new TextCleaner)->keepTextCharacters('مُحَمَّد!!', '', false));
    }
}
