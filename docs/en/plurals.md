# Plurals

Arabic has six plural categories (Unicode CLDR):

| Category | Numbers | Example noun form |
| --- | --- | --- |
| `zero` | 0 | لا كتب |
| `one` | 1 | كتاب واحد |
| `two` | 2 | كتابان |
| `few` | 3–10, 103–110, 1003… | 3 كتب |
| `many` | 11–99, 111–199… | 11 كتابًا |
| `other` | 100–102, 200–202… and decimals | 100 كتاب |

```php
use ArabicSupport\Arabic;

$forms = 'لا كتب|كتاب واحد|كتابان|:count كتب|:count كتابًا|:count كتاب';

Arabic::plural(0, $forms);    // لا كتب
Arabic::plural(2, $forms);    // كتابان
Arabic::plural(5, $forms);    // 5 كتب
Arabic::plural(25, $forms);   // 25 كتابًا
Arabic::plural(100, $forms);  // 100 كتاب
```

The pipe order `zero|one|two|few|many|other` matches Laravel's `trans_choice()` order for Arabic. You can also pass an array keyed by category; missing categories fall back to `other`, `many`, `few`, then `one`:

```php
Arabic::plural(5, ['one' => 'سيارة', 'few' => ':count سيارات', 'other' => ':count سيارة']);
```

`:count` is replaced by the number. Choose its digits with the third argument: `Arabic::plural(3, $forms, DigitSet::ArabicIndic)` → `٣ كتب`.

`Arabic::pluralCategory(11)` returns `PluralCategory::Many`.
