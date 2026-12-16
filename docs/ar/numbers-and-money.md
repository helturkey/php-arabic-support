# الأرقام والمبالغ (التفقيط)

تُحوّل الدوال `Arabic::numberToWords()` و`Arabic::ordinal()` و`Arabic::currencyToWords()` الأرقام والمبالغ المالية إلى كلمات بالعربية الفصحى مع مراعاة قواعد النحو. النطاق المدعوم حتى 999,999,999,999,999.

## الأعداد الأصلية

```php
Arabic::numberToWords(125);        // مائة وخمسة وعشرون
Arabic::numberToWords(1234567);    // مليون ومائتان وأربعة وثلاثون ألفًا وخمسمائة وسبعة وستون
Arabic::numberToWords(-45);        // سالب خمسة وأربعون
Arabic::numberToWords('١٢٥');      // تُقبل الأرقام العربية داخل النصوص
```

الأرقام غير الصحيحة أو غير الرقمية أو خارج النطاق ترمي `ArabicSupport\Exceptions\InvalidNumberException` وهو يرث `InvalidArgumentException`.

### جنس المعدود

الأعداد من 3 إلى 10 تخالف المعدود في الجنس، ولكل من 1–2 و11–19 قواعده. مرّر جنس الاسم الذي تعدّه:

```php
use ArabicSupport\Enums\Gender;

Arabic::numberToWords(3);                          // ثلاثة   (3 كتب)
Arabic::numberToWords(3, Gender::Feminine);        // ثلاث    (3 سيارات)
Arabic::numberToWords(11, Gender::Feminine);       // إحدى عشرة
Arabic::numberToWords(22, Gender::Feminine);       // اثنتان وعشرون
```

الآلاف وما فوقها تستخدم دائمًا صيغة المذكر.

### الإعراب

استخدم `GrammaticalCase::Accusative` أو `Genitive` عندما لا يكون العدد مرفوعًا:

```php
use ArabicSupport\Enums\GrammaticalCase;

Arabic::numberToWords(2022, case: GrammaticalCase::Genitive); // ألفين واثنين وعشرين
Arabic::numberToWords(200000, case: GrammaticalCase::Accusative); // مائتي ألف
```

## الأعداد الترتيبية

```php
Arabic::ordinal(3);                       // الثالث
Arabic::ordinal(3, Gender::Feminine);     // الثالثة
Arabic::ordinal(21);                      // الحادي والعشرون
Arabic::ordinal(100);                     // المائة
```

الترتيبي مدعوم من 1 إلى 100.

## المبالغ المالية

```php
Arabic::currencyToWords(125.75, 'EGP');
// مائة وخمسة وعشرون جنيهًا مصريًا وخمسة وسبعون قرشًا

Arabic::currencyToWords(1.5, 'KWD', suffix: 'فقط لا غير');
// دينار كويتي واحد وخمسمائة فلس فقط لا غير
```

يتغير المعدود حسب الكمية: مفرد، مثنى، جمع للأعداد 3–10، مفرد منصوب للأعداد 11–99، ومفرد بعد المائة. تُقرَّب الكسور إلى أقرب وحدة فرعية للعملة (النصف لأعلى) بحساب نصي عشري، لذلك `0.1 + 0.2` تعطي نفس كلمات `0.3`.

الخيارات:

- `suffix` — عبارة ختامية مثل `فقط لا غير`.
- `showZeroSubunits` — إظهار `صفر قرش` للمبالغ الصحيحة.
- `case` — إعراب العبارة كلها.

### العملات المضمّنة

`EGP SAR AED KWD QAR BHD OMR JOD IQD LBP SYP LYD TND DZD MAD SDG YER USD EUR GBP`

### عملات مخصصة

```php
use ArabicSupport\Numbers\Currency;
use ArabicSupport\Numbers\CurrencyUnit;

Currency::register(new Currency(
    'TRY',
    CurrencyUnit::feminine('ليرة', 'ليرات', 'تركي'),
    CurrencyUnit::masculine('قرش', 'قروش'),
    subunitsPerUnit: 100,
));

Arabic::currencyToWords(3.5, 'TRY'); // ثلاث ليرات تركية وخمسون قرشًا
```

تشتق `CurrencyUnit::masculine()` و`CurrencyUnit::feminine()` المثنى والمنصوب ومطابقة الصفة تلقائيًا. استخدم الباني المباشر للأسماء الشاذة. يجب أن تكون `subunitsPerUnit` من قوى العشرة.

## Laravel وTwig

```php
Str::arabicNumberToWords(25);
Str::arabicCurrency(125.5, 'SAR');   // تُستخدم config('php-arabic-support.currency.default') عند الحذف
```

```twig
{{ 125.5|arabic_currency('EGP') }}
```
