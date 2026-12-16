# التاريخ الهجري

تحوّل الحزمة بين التاريخين الميلادي والهجري وتنسّق التواريخ بأسماء الأشهر والأيام العربية دون الحاجة إلى أي امتداد.

## التقاويم

| التقويم | الوصف |
| --- | --- |
| `HijriCalendar::UmmAlQura` (الافتراضي) | التقويم الرسمي السعودي. يعتمد على جدول مضمّن للسنوات 1300–1600 هـ (1882–2174 م) مولَّد من بيانات ICU وتم التحقق منه يومًا بيوم. |
| `HijriCalendar::Civil` | التقويم الحسابي الجدولي. يعمل لكل السنوات وقد يختلف عن الرؤية بيوم أو يومين. |

خارج 1300–1600 هـ يعود أم القرى إلى التقويم المدني. يبدأ اليوم الهجري عند الغروب وهذا غير مُنمذَج؛ استخدم `adjustDays` لفروق رؤية الهلال.

## التحويل

```php
use ArabicSupport\Arabic;

$hijri = Arabic::toHijri('2024-03-11');       // 1445-09-01
$hijri->format('l j F Y');                    // الاثنين 1 رمضان 1445
$hijri->monthName();                          // رمضان
$hijri->toGregorian();                        // DateTimeImmutable (2024-03-11)

Arabic::fromHijri(1447, 9, 1)->format('Y-m-d'); // 2026-02-18
Arabic::toHijri('2024-03-11', adjustDays: 1);   // 1445-09-02
```

## التحليل والتحقق

```php
use ArabicSupport\Date\HijriDate;

HijriDate::parse('١٤٤٥-٠٩-٠١');       // تُقبل الأرقام العربية
Arabic::isHijriDate('1445-09-31');   // false
new HijriDate(1445, 2, 31);          // يرمي InvalidArgumentException
```

## التنسيق

تنسّق `Arabic::formatDate()` التواريخ الميلادية والهجرية. الرموز:

| الرمز | المعنى | الرمز | المعنى |
| --- | --- | --- | --- |
| `d` / `j` | اليوم (بصفر / بدونه) | `H` / `G` | ساعات 24 |
| `m` / `n` | رقم الشهر | `h` / `g` | ساعات 12 |
| `F` / `M` | اسم الشهر | `i` / `s` | دقائق / ثوانٍ |
| `Y` / `y` | السنة (4 / 2 رقم) | `A` / `a` | ص أو م |
| `l` / `D` | اسم اليوم | `\x` | حرف حرفي |

```php
use ArabicSupport\Enums\DigitSet;
use ArabicSupport\Enums\MonthNames;

Arabic::formatDate('2026-12-15', 'l j F Y');                          // الثلاثاء 15 ديسمبر 2026
Arabic::formatDate('2026-12-15', 'j F Y', MonthNames::Levant);        // 15 كانون الأول 2026
Arabic::formatDate('2026-12-15', 'd/m/Y', digits: DigitSet::ArabicIndic); // ١٥/١٢/٢٠٢٦
```

مجموعات `MonthNames`: `Standard` (يناير)، `Levant` (كانون الثاني)، `Maghreb` (جانفي).

## إعادة توليد البيانات

```bash
composer generate:data   # يتطلب ext-intl ويعيد كتابة الجداول المضمّنة
```
