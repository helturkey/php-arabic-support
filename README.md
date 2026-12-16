# PHP Arabic Support

**Modern Arabic text support for PHP and Laravel.**

PHP Arabic Support is a PHP-first package for Arabic-safe text operations: readable Unicode slugs, deterministic ASCII slugs, normalization policies, search keys, Arabic digits, text cleaning, safe filenames, excerpts, number-to-words and money amounts (تفقيط), Hijri dates, Arabic plural forms, wrong-keyboard-layout fixing, phonetic name matching, validation rules, Laravel macros, Twig filters, and Eloquent helper traits.

## Why this package is useful

Arabic text needs explicit handling. Generic string helpers often treat text as bytes or simple Unicode code points, while Arabic applications often need separate behavior for display, search, URLs, storage limits, and security.

A single visible Arabic character can be composed of a base letter plus one or more marks:

```php
use ArabicSupport\Arabic;
use ArabicSupport\Enums\LengthUnit;

Arabic::length('مُ', LengthUnit::Grapheme); // 1 visible character
Arabic::length('مُ', LengthUnit::Unicode);  // 2 Unicode code points
Arabic::length('مُ', LengthUnit::Byte);     // UTF-8 byte length
```

Use `LengthUnit::Grapheme` for UI and display-safe limits, `LengthUnit::Unicode` for Unicode code-point limits, and `LengthUnit::Byte` for byte-limited protocols or storage.

The package also separates intent:

```php
use ArabicSupport\Arabic;
use ArabicSupport\Enums\ArabicPolicy;

Arabic::normalize('قائِمةٌ تَجْرِيبيّة على مَنْصّةِ الإدارة', ArabicPolicy::Display);
// قائِمةٌ تَجْرِيبيّة على مَنْصّةِ الإدارة

Arabic::normalize('قائِمةٌ تَجْرِيبيّة على مَنْصّةِ الإدارة', ArabicPolicy::Search);
// قائمه تجريبيه علي منصه الاداره

Arabic::normalize('قائِمةٌ تَجْرِيبيّة على مَنْصّةِ الإدارة', ArabicPolicy::Slug);
// قائمة تجريبية على منصة الإدارة
```

`Search` is aggressive and should not be displayed to users. `Slug` keeps readable Arabic spelling while removing marks that are poor for URLs.

## Requirements

```bash
php >= 8.2
```

Recommended extensions:

```bash
ext-mbstring
ext-intl
```

The package includes fallbacks and produces identical results with or without `ext-intl` for slugs, Hijri dates, and presentation-form conversion. The extensions improve Unicode lowercase, NFC normalization, grapheme-aware length, and substring behavior.

## Installation

```bash
composer require helturkey/php-arabic-support
```

## Quick examples

```php
use ArabicSupport\Arabic;
use ArabicSupport\Enums\LengthUnit;
use ArabicSupport\Enums\SlugMode;

Arabic::unicodeSlug('دليل المستخدم العربي 2026');
// دليل-المستخدم-العربي-2026

Arabic::asciiSlug('دليل المستخدم العربي 2026');
// dlyl-almstkhdm-alarby-2026

Arabic::slug('دليل المستخدم العربي 2026', SlugMode::Unicode);
// دليل-المستخدم-العربي-2026

Arabic::sanitize('<b>أَحْمَدُ، مَدْرَسَةٌ؟ iPhone X</b>');
// أَحْمَدُ، مَدْرَسَةٌ؟ iPhone X

Arabic::sanitizeForSearch('<b>أَحْمَدُ، مَدْرَسَةٌ؟ iPhone X</b>');
// احمد مدرسه iphone x

Arabic::safeFilename('تقرير: المبيعات/العام؟.pdf');
// تقرير-المبيعات-العام.pdf

Arabic::limit('مُحَمَّد علي', 5, LengthUnit::Grapheme, '...');
// مُحَ...
```

## Numbers, money, dates, and plurals

```php
use ArabicSupport\Arabic;
use ArabicSupport\Enums\Gender;

Arabic::numberToWords(125);                     // مائة وخمسة وعشرون
Arabic::numberToWords(3, Gender::Feminine);     // ثلاث
Arabic::ordinal(21);                            // الحادي والعشرون

Arabic::currencyToWords(125.5, 'EGP', suffix: 'فقط لا غير');
// مائة وخمسة وعشرون جنيهًا مصريًا وخمسون قرشًا فقط لا غير

Arabic::toHijri('2024-03-11')->format('l j F Y');   // الاثنين 1 رمضان 1445
Arabic::fromHijri(1447, 9, 1)->format('Y-m-d');     // 2026-02-18
Arabic::formatDate('2026-12-15', 'l j F Y');         // الثلاثاء 15 ديسمبر 2026

Arabic::plural(3, 'لا كتب|كتاب واحد|كتابان|:count كتب|:count كتابًا|:count كتاب');
// 3 كتب
```

## Input fixing and fuzzy matching

```php
Arabic::fixKeyboardLayout('hgsghl');            // السلام
Arabic::normalizePresentationForms('ﺳﻼم ﷲ');      // سلام الله
Arabic::phoneticKey('محمد') === Arabic::phoneticKey('محمود'); // true
Arabic::soundsLike('ثروت', 'سروت');             // true
```

## Laravel

Laravel integration is optional. Plain PHP users do not install Laravel runtime dependencies.

```php
use Illuminate\Support\Str;

Str::arabicSlug('دليل المستخدم');
Str::arabicSearchKey('إدارة المبيعات');
Str::stripArabicDiacritics('مُحَمَّد');
Str::arabicExcerpt('<p>وصف منتج طويل</p>', 100);
Str::arabicCurrency(125.5, 'SAR');
Str::hijriDate('2024-03-11');
```

Validation rules ship with Arabic and English messages: `GraphemeLength`, `NoExcessiveRepetition`, `ArabicNumeric`, `NoPresentationForms`, `HijriDate`, and the existing text, name, slug, and security rules.

## Twig

```php
$twig->addExtension(new \ArabicSupport\Twig\ArabicExtension());
// {{ 125.5|arabic_currency('EGP') }}  {{ date|hijri_date }}
```

## Related packages

Stemming, tokenization, and morphology are intentionally not part of this package. Use [`helturkey/dujana-arabic-nlp`](https://packagist.org/packages/helturkey/dujana-arabic-nlp) for advanced search and [`helturkey/bidi`](https://packagist.org/packages/helturkey/bidi) for bidi reordering and letter shaping in PDF and image output.

## Documentation

English documentation:

- [Getting Started](docs/en/getting-started.md)
- [API Reference](docs/en/api-reference.md)
- [Normalization Policies](docs/en/normalization-policies.md)
- [Length Units](docs/en/length-units.md)
- [Laravel Integration](docs/en/laravel-integration.md)
- [Direct Classes](docs/en/direct-classes.md)
- [Security and Patterns](docs/en/security-and-patterns.md)
- [Profanity Filtering](docs/en/profanity-filtering.md)
- [Numbers and Money (تفقيط)](docs/en/numbers-and-money.md)
- [Hijri Dates](docs/en/hijri-dates.md)
- [Plurals](docs/en/plurals.md)
- [Input Fixing and Matching](docs/en/input-and-matching.md)
- [Examples](docs/en/examples.md)
- [Upgrade Guide](UPGRADE.md)
- [Changelog](CHANGELOG.md)

Arabic documentation:

- [البدء السريع](docs/ar/getting-started.md)
- [مرجع الواجهة](docs/ar/api-reference.md)
- [سياسات التطبيع](docs/ar/normalization-policies.md)
- [وحدات الطول](docs/ar/length-units.md)
- [تكامل Laravel](docs/ar/laravel-integration.md)
- [استخدام الأصناف مباشرة](docs/ar/direct-classes.md)
- [الأمان والأنماط](docs/ar/security-and-patterns.md)
- [فلترة الكلمات المحظورة](docs/ar/profanity-filtering.md)
- [الأرقام والمبالغ (تفقيط)](docs/ar/numbers-and-money.md)
- [التاريخ الهجري](docs/ar/hijri-dates.md)
- [صيغ الجمع والعدد](docs/ar/plurals.md)
- [تصحيح الإدخال والمطابقة](docs/ar/input-and-matching.md)
- [أمثلة](docs/ar/examples.md)

## License

MIT
