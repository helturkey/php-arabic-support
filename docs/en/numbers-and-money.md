# Numbers and Money (تفقيط)

`Arabic::numberToWords()`, `Arabic::ordinal()` and `Arabic::currencyToWords()` spell numbers and money amounts in Modern Standard Arabic with correct grammar. The supported range is up to 999,999,999,999,999 (hundreds of trillions).

## Cardinals

```php
Arabic::numberToWords(125);        // مائة وخمسة وعشرون
Arabic::numberToWords(1234567);    // مليون ومائتان وأربعة وثلاثون ألفًا وخمسمائة وسبعة وستون
Arabic::numberToWords(-45);        // سالب خمسة وأربعون
Arabic::numberToWords('١٢٥');      // Arabic digits in strings are accepted
```

Numbers that are not whole, not numeric, or out of range throw `ArabicSupport\Exceptions\InvalidNumberException`, which extends `InvalidArgumentException`.

### Gender of the counted noun

Numerals 3–10 take the opposite gender of the counted noun, and 1–2 and 11–19 follow their own rules. Pass the gender of the noun you are counting:

```php
use ArabicSupport\Enums\Gender;

Arabic::numberToWords(3);                          // ثلاثة   (3 كتب)
Arabic::numberToWords(3, Gender::Feminine);        // ثلاث    (3 سيارات)
Arabic::numberToWords(11, Gender::Feminine);       // إحدى عشرة
Arabic::numberToWords(22, Gender::Feminine);       // اثنتان وعشرون
```

Thousands and larger scales always use the masculine counting forms.

### Grammatical case

Use `GrammaticalCase::Accusative` or `Genitive` when the number is not the subject:

```php
use ArabicSupport\Enums\GrammaticalCase;

Arabic::numberToWords(2022, case: GrammaticalCase::Genitive); // ألفين واثنين وعشرين
Arabic::numberToWords(200000, case: GrammaticalCase::Accusative); // مائتي ألف
```

## Ordinals

```php
Arabic::ordinal(3);                       // الثالث
Arabic::ordinal(3, Gender::Feminine);     // الثالثة
Arabic::ordinal(21);                      // الحادي والعشرون
Arabic::ordinal(100);                     // المائة
```

Ordinals are supported from 1 to 100.

## Money amounts

```php
Arabic::currencyToWords(125.75, 'EGP');
// مائة وخمسة وعشرون جنيهًا مصريًا وخمسة وسبعون قرشًا

Arabic::currencyToWords(1.5, 'KWD', suffix: 'فقط لا غير');
// دينار كويتي واحد وخمسمائة فلس فقط لا غير
```

The counted noun changes with the quantity (singular, dual, plural for 3–10, accusative singular for 11–99, singular after 100). Decimals are rounded half-up to the currency's subunit using decimal-string arithmetic, so `0.1 + 0.2` produces the same words as `0.3`.

Options:

- `suffix` — closing phrase such as `فقط لا غير`.
- `showZeroSubunits` — include `صفر قرش` for whole amounts.
- `case` — grammatical case of the whole phrase.

### Built-in currencies

`EGP SAR AED KWD QAR BHD OMR JOD IQD LBP SYP LYD TND DZD MAD SDG YER USD EUR GBP`

### Custom currencies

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

`CurrencyUnit::masculine()` and `CurrencyUnit::feminine()` derive the dual, accusative, and adjective agreement automatically. Use the constructor for irregular nouns.

`subunitsPerUnit` must be a power of ten.

## Laravel and Twig

```php
Str::arabicNumberToWords(25);
Str::arabicCurrency(125.5, 'SAR');   // uses config('php-arabic-support.currency.default') when omitted
```

```twig
{{ 125.5|arabic_currency('EGP') }}
```
