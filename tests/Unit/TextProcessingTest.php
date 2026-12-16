<?php

declare(strict_types=1);

namespace ArabicSupport\Tests\Unit;

use ArabicSupport\Arabic;
use ArabicSupport\Enums\ArabicPolicy;
use ArabicSupport\Enums\HamzaPolicy;
use ArabicSupport\Enums\SlugMode;
use ArabicSupport\Enums\TaMarbutaPolicy;
use ArabicSupport\Enums\TransliterationEngine;
use ArabicSupport\Names\ArabicNameNormalizer;
use ArabicSupport\Slug\ArabicSlugger;
use ArabicSupport\Slug\UniqueSlugger;
use PHPUnit\Framework\TestCase;

final class TextProcessingTest extends TestCase
{
    private const SAMPLE = 'قائِمةٌ تَجْرِيبيّة على مَنْصّةِ الإدارة';

    public function test_policies_match_the_documented_behavior(): void
    {
        $this->assertSame(self::SAMPLE, Arabic::normalize(self::SAMPLE, ArabicPolicy::Display));
        $this->assertSame('قائمه تجريبيه علي منصه الاداره', Arabic::normalize(self::SAMPLE, ArabicPolicy::Search));
        $this->assertSame('قائمة تجريبية على منصة الإدارة', Arabic::normalize(self::SAMPLE, ArabicPolicy::Slug));
        $this->assertSame(self::SAMPLE, Arabic::normalize(self::SAMPLE, ArabicPolicy::Strict));
    }

    public function test_strict_policy_only_applies_unicode_normalization(): void
    {
        $this->assertSame('نص   ـــ', Arabic::normalize('نص   ـــ', ArabicPolicy::Strict));
    }

    public function test_search_key_is_stable_and_idempotent(): void
    {
        $key = Arabic::searchKey('إِدَارَةُ الْمَبِيعَاتِ ٢٠٢٦');

        $this->assertSame('اداره المبيعات 2026', $key);
        $this->assertSame($key, Arabic::searchKey($key));
    }

    public function test_decomposed_hamza_is_composed_before_matching(): void
    {
        $decomposed = "\u{0627}\u{0654}حمد";

        $this->assertSame(Arabic::searchKey('أحمد'), Arabic::searchKey($decomposed));
    }

    public function test_letter_normalization_options(): void
    {
        $this->assertSame('رييس', Arabic::normalizeLetters('رئيس', hamza: HamzaPolicy::FoldAll));
        $this->assertSame('رئيس', Arabic::normalizeLetters('رئيس'));
        $this->assertSame('مدرسه', Arabic::normalizeLetters('مدرسة', taMarbuta: TaMarbutaPolicy::Haa));
        $this->assertSame('كي', Arabic::normalizeLetters('کی'));
    }

    public function test_unicode_slugs(): void
    {
        $this->assertSame('دليل-المستخدم-العربي-2026', Arabic::unicodeSlug('دليل المستخدم العربي 2026'));
        $this->assertSame('دليل-المستخدم', Arabic::slug('دليل   المستخدم!!!', SlugMode::Unicode));
        $this->assertSame('hello-world', Arabic::unicodeSlug('Hello, World!'));
    }

    public function test_slug_limits(): void
    {
        $this->assertSame('كلمة-واحدة', Arabic::unicodeSlug('كلمة واحدة اثنتان ثلاث', '-', 2));
        $this->assertSame('كلمة-واحدة', Arabic::unicodeSlug('كلمة واحدة اثنتان ثلاث', '-', 0, 12));
        $this->assertSame('كلمةطويلةجدا', Arabic::unicodeSlug('كلمةطويلةجدا', '-', 0, 12));
    }

    public function test_multi_character_separators_collapse_correctly(): void
    {
        $this->assertSame('أ--ب', Arabic::unicodeSlug('أ ب', '--'));
        $this->assertSame('a--b', Arabic::unicodeSlug('a    b', '--'));
    }

    public function test_ascii_slug_is_deterministic_without_intl(): void
    {
        $this->assertSame('dlyl-almstkhdm-alarby-2026', Arabic::asciiSlug('دليل المستخدم العربي 2026'));
        $this->assertSame('mdrsa', Arabic::toAscii('مدرسة'));
        $this->assertSame('pythwn', Arabic::toAscii('پیتھون'));
    }

    public function test_ascii_output_is_pure_ascii_for_every_engine(): void
    {
        foreach ([TransliterationEngine::Builtin, TransliterationEngine::Icu] as $engine) {
            $ascii = Arabic::toAscii('مرحبا بالعالم ٢٠٢٦ ﻻ', true, $engine);

            $this->assertSame(1, preg_match('/^[\x20-\x7E]*$/', $ascii), $engine->value);
            $this->assertStringContainsString('2026', $ascii);
        }
    }

    public function test_presentation_forms_transliterate_like_normal_letters(): void
    {
        $this->assertSame(Arabic::toAscii('سلام'), Arabic::toAscii('ﺳﻼم'));
        $this->assertSame(Arabic::toAscii('سلام'), Arabic::toAscii('ﺳﻼم', false));
    }

    public function test_slugger_ascii_mode(): void
    {
        $slugger = new ArabicSlugger;

        $this->assertSame('slam', $slugger->ascii('سلام'));
        $this->assertSame('slam-alykm', $slugger->slug('سلام عليكم', SlugMode::Ascii, '-', 8, 180));
    }

    public function test_unique_slugger_numbers_collisions(): void
    {
        $taken = ['مقال-جديد' => true, 'مقال-جديد-2' => true];
        $slug = (new UniqueSlugger)->unique('مقال جديد', static fn (string $s): bool => isset($taken[$s]));

        $this->assertSame('مقال-جديد-3', $slug);
    }

    public function test_unique_slugger_cannot_loop_forever(): void
    {
        $slug = (new UniqueSlugger)->unique('مقال', static fn (): bool => true, SlugMode::Unicode, '-', 5);

        $this->assertMatchesRegularExpression('/^مقال-[0-9a-f]{8}$/u', $slug);
    }

    public function test_safe_filename(): void
    {
        $this->assertSame('تقرير-المبيعات-العام.pdf', Arabic::safeFilename('تقرير: المبيعات/العام؟.pdf'));
        $this->assertSame('shell-php.jpg', Arabic::safeFilename('shell.php.jpg'));
        $this->assertSame('file', Arabic::safeFilename('???'));
        $this->assertSame('htaccess', Arabic::safeFilename('.htaccess'));
        $this->assertSame('con-file.txt', Arabic::safeFilename('CON.txt'));
        $this->assertSame('نص', Arabic::safeFilename('نص.'));
    }

    public function test_safe_filename_never_exceeds_filesystem_limit(): void
    {
        $name = Arabic::safeFilename(str_repeat('مستند طويل جدا ', 60).'.pdf');

        $this->assertLessThanOrEqual(255, strlen($name));
        $this->assertStringEndsWith('.pdf', $name);
        $this->assertSame(1, preg_match('//u', $name));
    }

    public function test_excerpt_does_not_cut_words(): void
    {
        $this->assertSame('كلمة واحدة ...', Arabic::excerpt('كلمة واحدة اثنتان ثلاث', 11));
        $this->assertSame('كلمة واحدة ...', Arabic::excerpt('كلمة واحدة اثنتان ثلاث', 10));
        $this->assertSame('قصير', Arabic::excerpt('<p>قصير</p>', 100));
        $this->assertSame('', Arabic::excerpt('نص', 0));
    }

    public function test_excerpt_keeps_the_last_word_when_the_cut_lands_on_a_boundary(): void
    {
        $this->assertSame('كلمة واحدة ...', Arabic::excerpt('كلمة واحدة اثنتان', 10));
        $this->assertSame('أول ثاني ...', Arabic::excerpt('أول ثاني ثالث', 8));
    }

    public function test_excerpt_does_not_reintroduce_markup_from_entities(): void
    {
        $result = Arabic::excerpt('&amp;lt;script&amp;gt;alert(1)&amp;lt;/script&amp;gt; نص', 200);

        $this->assertStringNotContainsString('<script>', $result);
    }

    public function test_excerpt_handles_a_single_long_word(): void
    {
        $this->assertSame('كلمةطويل ...', Arabic::excerpt('كلمةطويلةجدا', 8));
    }

    public function test_punctuation_spacing(): void
    {
        $this->assertSame('مرحبا، كيف حالك؟ بخير.', Arabic::fixPunctuation('مرحبا،كيف حالك ؟بخير .'));
        $this->assertSame('قال: نعم', Arabic::fixPunctuation('قال:نعم'));
    }

    public function test_punctuation_does_not_break_times_numbers_and_urls(): void
    {
        $this->assertSame('الساعة 10:30', Arabic::fixPunctuation('الساعة 10:30'));
        $this->assertSame('السعر 1,000 جنيه', Arabic::fixPunctuation('السعر 1,000 جنيه'));
        $this->assertSame('زر https://example.com/ar', Arabic::fixPunctuation('زر https://example.com/ar'));
        $this->assertSame('example.com', Arabic::fixPunctuation('example.com'));
        $this->assertSame('3.14', Arabic::fixPunctuation('3.14'));
        $this->assertSame('انتهى. بدأ', Arabic::fixPunctuation('انتهى.بدأ'));
    }

    public function test_conjunction_waw_spacing(): void
    {
        $this->assertSame('محمد وعلي', Arabic::normalizeConjunctionWaw('محمد و علي'));
        $this->assertSame('وأحمد', Arabic::normalizeConjunctionWaw('و أحمد'));
    }

    public function test_names(): void
    {
        $this->assertSame('أحمد محمد', Arabic::name('احمد   محمد'));
        $this->assertSame('عبد الله بن أحمد', Arabic::name('عبدالله بن احمد'));
        $this->assertSame('ابن إبراهيم أبو العلا', Arabic::name('بن ابراهيم ابوالعلا'));
        $this->assertSame('عيسى', Arabic::name('عيسى'));
        $this->assertSame('عيسي', Arabic::name('عيسى', normalizeAlefMaqsura: true));
        $this->assertSame('أ ب ج', Arabic::name('أ ب ج د ه', maxWords: 3));
        $this->assertSame('احمد', Arabic::name('احمد', applyCorrections: false));
    }

    public function test_name_rules_only_apply_at_the_start_of_a_word(): void
    {
        $this->assertSame('معبدالله', Arabic::name('معبدالله'));
        $this->assertSame('محمد بن بن', Arabic::name('محمد ابن ابن'));
    }

    public function test_custom_name_corrections(): void
    {
        $normalizer = new ArabicNameNormalizer(['سعيد' => 'سعيد']);

        $this->assertSame('احمد', $normalizer->normalize('احمد'));
    }

    public function test_digits(): void
    {
        $this->assertSame('0123456789', Arabic::digitsToLatin('٠١٢٣٤٥٦٧٨٩'));
        $this->assertSame('0123456789', Arabic::digitsToLatin('۰۱۲۳۴۵۶۷۸۹'));
        $this->assertSame('٠١٢٣٤٥٦٧٨٩', Arabic::digitsToArabicIndic('0123456789'));
        $this->assertSame('۰۱۲۳۴۵۶۷۸۹', Arabic::digitsToEasternArabic('٠١٢٣٤٥٦٧٨٩'));
        $this->assertSame('رقم 12', Arabic::normalizeDigits('رقم ١٢'));
    }

    public function test_inspection(): void
    {
        $info = Arabic::inspect("<b>مُحَمَّد</b> ٢٠٢٦ ـ \u{200B} ﻻ");

        $this->assertTrue($info['has_arabic']);
        $this->assertTrue($info['has_diacritics']);
        $this->assertTrue($info['has_tatweel']);
        $this->assertTrue($info['has_html']);
        $this->assertTrue($info['has_arabic_digits']);
        $this->assertTrue($info['has_invisible_chars']);
        $this->assertTrue($info['has_presentation_forms']);
        $this->assertFalse($info['has_bidi_controls']);
    }

    public function test_inspection_ratios(): void
    {
        $this->assertSame(1.0, Arabic::arabicRatio('مرحبا'));
        $this->assertSame(0.0, Arabic::arabicRatio('hello'));
        $this->assertSame(0.0, Arabic::arabicRatio('123'));
        $this->assertSame(0.5, Arabic::arabicRatio('عع aa'));
        $this->assertTrue(Arabic::isArabic('مرحبا 123'));
        $this->assertFalse(Arabic::isArabic('مرحبا hello'));
        $this->assertFalse(Arabic::containsArabic('hello'));
    }

    public function test_inspection_survives_invalid_utf8(): void
    {
        $info = Arabic::inspect("مرحبا\xFF");

        $this->assertTrue($info['has_arabic']);
        $this->assertSame(5, $info['characters']);
    }
}
