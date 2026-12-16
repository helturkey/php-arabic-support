# صيغ الجمع والعدد

للعربية ست فئات جمع حسب معايير Unicode CLDR:

| الفئة | الأعداد | مثال |
| --- | --- | --- |
| `zero` | 0 | لا كتب |
| `one` | 1 | كتاب واحد |
| `two` | 2 | كتابان |
| `few` | 3–10 و103–110 و1003… | 3 كتب |
| `many` | 11–99 و111–199… | 11 كتابًا |
| `other` | 100–102 و200–202… والكسور | 100 كتاب |

```php
use ArabicSupport\Arabic;

$forms = 'لا كتب|كتاب واحد|كتابان|:count كتب|:count كتابًا|:count كتاب';

Arabic::plural(0, $forms);    // لا كتب
Arabic::plural(2, $forms);    // كتابان
Arabic::plural(5, $forms);    // 5 كتب
Arabic::plural(25, $forms);   // 25 كتابًا
Arabic::plural(100, $forms);  // 100 كتاب
```

ترتيب الأجزاء `zero|one|two|few|many|other` هو نفس ترتيب `trans_choice()` في Laravel للعربية. يمكنك تمرير مصفوفة مفاتيحها أسماء الفئات؛ الفئات المفقودة تعود إلى `other` ثم `many` ثم `few` ثم `one`:

```php
Arabic::plural(5, ['one' => 'سيارة', 'few' => ':count سيارات', 'other' => ':count سيارة']);
```

يُستبدل `:count` بالعدد، ويمكن اختيار نوع الأرقام بالوسيط الثالث: `Arabic::plural(3, $forms, DigitSet::ArabicIndic)` ينتج `٣ كتب`. وتُرجع `Arabic::pluralCategory(11)` القيمة `PluralCategory::Many`.
