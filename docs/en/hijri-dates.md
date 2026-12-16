# Hijri Dates

The package converts between Gregorian and Hijri dates and formats dates with Arabic month and weekday names. No extension is required.

## Calendars

| Calendar | Description |
| --- | --- |
| `HijriCalendar::UmmAlQura` (default) | The official Saudi calendar. Uses an embedded table for 1300–1600 AH (1882–2174 CE), generated from ICU data and checked day-by-day against ICU. |
| `HijriCalendar::Civil` | The tabular arithmetic calendar. Works for every year but may differ from observed dates by a day or two. |

Outside 1300–1600 AH the Umm al-Qura calendar falls back to the Civil calendar.

The Hijri day begins at sunset, which is not modeled. Pass `adjustDays` for moon-sighting differences.

## Converting

```php
use ArabicSupport\Arabic;

$hijri = Arabic::toHijri('2024-03-11');       // 1445-09-01
$hijri->format('l j F Y');                    // الاثنين 1 رمضان 1445
$hijri->monthName();                          // رمضان
$hijri->toGregorian();                        // DateTimeImmutable (2024-03-11)

Arabic::fromHijri(1447, 9, 1)->format('Y-m-d'); // 2026-02-18
Arabic::toHijri('2024-03-11', adjustDays: 1);   // 1445-09-02
```

## Parsing and validating

```php
use ArabicSupport\Date\HijriDate;

HijriDate::parse('١٤٤٥-٠٩-٠١');       // Arabic digits are accepted
Arabic::isHijriDate('1445-09-31');   // false
new HijriDate(1445, 2, 31);          // throws InvalidArgumentException
```

## Formatting

`Arabic::formatDate()` formats Gregorian and Hijri dates. Tokens:

| Token | Meaning | Token | Meaning |
| --- | --- | --- | --- |
| `d` / `j` | day (padded / plain) | `H` / `G` | 24-hour (padded / plain) |
| `m` / `n` | month number | `h` / `g` | 12-hour (padded / plain) |
| `F` / `M` | month name | `i` / `s` | minutes / seconds |
| `Y` / `y` | year (4 / 2 digits) | `A` / `a` | ص or م |
| `l` / `D` | weekday name | `\x` | literal character |

```php
use ArabicSupport\Enums\DigitSet;
use ArabicSupport\Enums\MonthNames;

Arabic::formatDate('2026-12-15', 'l j F Y');                          // الثلاثاء 15 ديسمبر 2026
Arabic::formatDate('2026-12-15', 'j F Y', MonthNames::Levant);        // 15 كانون الأول 2026
Arabic::formatDate('2026-12-15', 'd/m/Y', digits: DigitSet::ArabicIndic); // ١٥/١٢/٢٠٢٦
```

`MonthNames` sets: `Standard` (يناير), `Levant` (كانون الثاني), `Maghreb` (جانفي).

## Regenerating the data

```bash
composer generate:data   # requires ext-intl; rewrites the embedded tables
```
