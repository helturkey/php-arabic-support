<?php

declare(strict_types=1);

namespace ArabicSupport\Tests\Unit;

use ArabicSupport\Twig\ArabicExtension;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class TwigExtensionTest extends TestCase
{
    protected function setUp(): void
    {
        if (! class_exists(Environment::class)) {
            $this->markTestSkipped('twig/twig is not installed.');
        }
    }

    public function test_filters_render_in_a_template(): void
    {
        $twig = new Environment(new ArrayLoader([
            'slug' => '{{ title|arabic_slug }}',
            'words' => '{{ 25|arabic_words }}',
            'money' => '{{ 125.5|arabic_currency("EGP") }}',
            'digits' => '{{ 2026|arabic_digits }}',
            'hijri' => '{{ "2024-03-11"|hijri_date("j F Y") }}',
            'plural' => '{{ 3|arabic_plural("لا كتب|كتاب|كتابان|:count كتب|:count كتابًا|:count كتاب") }}',
        ]));
        $twig->addExtension(new ArabicExtension);

        $this->assertSame('دليل-المستخدم', $twig->render('slug', ['title' => 'دليل المستخدم']));
        $this->assertSame('خمسة وعشرون', $twig->render('words'));
        $this->assertSame('مائة وخمسة وعشرون جنيهًا مصريًا وخمسون قرشًا', $twig->render('money'));
        $this->assertSame('٢٠٢٦', $twig->render('digits'));
        $this->assertSame('1 رمضان 1445', $twig->render('hijri'));
        $this->assertSame('3 كتب', $twig->render('plural'));
    }
}
