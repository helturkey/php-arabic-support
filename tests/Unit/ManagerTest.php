<?php

declare(strict_types=1);

namespace ArabicSupport\Tests\Unit;

use ArabicSupport\Arabic;
use ArabicSupport\ArabicManager;
use PHPUnit\Framework\TestCase;

final class ManagerTest extends TestCase
{
    public function test_manager_mirrors_the_static_api(): void
    {
        $manager = new ArabicManager;

        $this->assertSame(Arabic::searchKey('أحمد'), $manager->searchKey('أحمد'));
        $this->assertSame(Arabic::numberToWords(25), $manager->numberToWords(25));
        $this->assertSame('خمسة وعشرون جنيهًا مصريًا', $manager->currencyToWords(25));
        $this->assertSame('خمسة وعشرون ريالًا سعوديًا فقط', $manager->currencyToWords(25, 'SAR', suffix: 'فقط'));
        $this->assertSame('1445-09-01', (string) $manager->toHijri('2024-03-11'));
        $this->assertSame('السلام', $manager->fixKeyboardLayout('hgsghl'));
        $this->assertSame('MHMD', $manager->phoneticKey('محمد'));
        $this->assertTrue($manager->soundsLike('محمد', 'محمود'));
        $this->assertSame('3 كتب', $manager->plural(3, 'لا كتب|كتاب|كتابان|:count كتب|:count كتابًا|:count كتاب'));
        $this->assertSame('الثالث', $manager->ordinal(3));
        $this->assertSame('رمضان', $manager->hijriMonthName(9));
        $this->assertSame('سلام', $manager->normalizePresentationForms('ﺳﻼم'));
    }

    public function test_blocked_words_without_laravel_config_are_empty(): void
    {
        $manager = new ArabicManager;

        $this->assertFalse($manager->containsBadWords('أي نص'));
        $this->assertTrue($manager->containsBadWords('أنت شرير', ['شرير']));
        $this->assertSame(['شرير'], $manager->badWords('أنت شرير', ['شرير']));
    }
}
