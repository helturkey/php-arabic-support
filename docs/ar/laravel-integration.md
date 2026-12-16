# تكامل Laravel

التكامل اختياري ولا يؤثر في مستخدم PHP المباشر.

## Facade

```php
use ArabicSupport\Laravel\Facades\Arabic;

Arabic::unicodeSlug('دليل المستخدم');
Arabic::searchKey('إدارة المبيعات');
```

## Str macros

```php
use Illuminate\Support\Str;

Str::arabicSlug('دليل المستخدم');
Str::arabicSearchKey('إدارة المبيعات');
Str::stripArabicDiacritics('مُحَمَّد');
Str::arabicExcerpt('<p>وصف منتج طويل</p>', 100);
```

## HasArabicSlug

```php
use ArabicSupport\Enums\SlugMode;
use ArabicSupport\Laravel\Concerns\HasArabicSlug;
use Illuminate\Database\Eloquent\Model;

final class Product extends Model
{
    use HasArabicSlug;

    protected function arabicSlugSourceColumn(): string
    {
        return 'name';
    }

    protected function arabicSlugTargetColumn(): string
    {
        return 'slug';
    }

    protected function arabicSlugMode(): SlugMode
    {
        return SlugMode::Unicode;
    }
}
```

### تخصيص slug الفريد

يمكن تجاوز `makeUniqueArabicSlug()` أو إرجاع closure من `arabicSlugUniqueResolver()`. المثال التالي يضيف اسم الكاتب إلى الرابط أولًا، ثم يعود إلى الترقيم الافتراضي إذا كان الرابط المقترح مستخدمًا.

```php
use ArabicSupport\Arabic;
use Closure;
use Illuminate\Database\Eloquent\Model;

protected function arabicSlugUniqueResolver(): ?Closure
{
    return function (string $base, string $column, Model $model): ?string {
        $writer = $model->getAttribute('writer');

        if (! is_scalar($writer) || trim((string) $writer) === '') {
            return null;
        }

        $candidate = $base.'-'.Arabic::slug((string) $writer);

        return $this->arabicSlugExists($column, $candidate)
            ? $this->makeNumberedArabicSlug($base, $column)
            : $candidate;
    };
}
```

## HasArabicSearchKeys

```php
use ArabicSupport\Laravel\Concerns\HasArabicSearchKeys;

protected function arabicSearchableColumns(): array
{
    return [
        'name' => 'name_search',
        'company' => 'company_search',
    ];
}
```

## قواعد التحقق

```php
$request->validate([
    'title' => ['required', new ArabicText(minRatio: 0.6)],
    'name' => ['nullable', new ArabicName()],
    'slug' => ['nullable', new ArabicSlug()],
    'comment' => ['nullable', new NoBadWords()],
]);
```

### القواعد الجديدة

```php
$request->validate([
    'display_name' => ['required', new GraphemeLength(min: 2, max: 30), new NoExcessiveRepetition(3)],
    'age' => ['required', new ArabicNumeric()],
    'born_at' => ['nullable', new HijriDate()],
    'imported' => ['nullable', new NoPresentationForms()],
]);
```

- `GraphemeLength` تعدّ ما يراه المستخدم (`مُحَمَّد` أربعة لا سبعة). مرّر `unit: LengthUnit::Byte` لحدود التخزين.
- `NoExcessiveRepetition` ترفض `هههههههه` و`شكراااااا`؛ الحد الافتراضي 3 أحرف متطابقة متتالية.
- `ArabicNumeric` تقبل الأرقام اللاتينية والهندية والفارسية (`٢٠٢٦`). حوّلها بـ `Arabic::normalizeDigits()` قبل التخزين.
- `NoPresentationForms` ترفض `ﻻ` و`ﷲ`، أو حوّلها أولًا بـ `Arabic::normalizePresentationForms()`.
- `HijriDate` تتحقق من التاريخ الهجري بصيغة `YYYY-MM-DD`.

كل القواعد تتجاهل القيم الفارغة، فاجمعها مع `required` أو `nullable`. رسائل الخطأ مترجمة (العربية والإنجليزية مضمّنتان، والمفاتيح تحت `arabic-support::validation.*`). انشر ملفات اللغة لتخصيصها.

## الإعدادات

```bash
php artisan vendor:publish --tag=php-arabic-support-config   # config/php-arabic-support.php
php artisan vendor:publish --tag=php-arabic-support-lang     # lang/vendor/arabic-support
```

- `slug` — القيم الافتراضية لـ `HasArabicSlug`: `mode` و`separator` و`max_words` و`max_length`.
- `profanity` — `words` و`collapse_repeats` و`ignore_separators`: تستخدمها `NoBadWords` و`Arabic::containsBadWords($text)` عبر الـ Facade.
- `currency` — `default` و`suffix`: تستخدمها `Arabic::currencyToWords()` عبر الـ Facade و`Str::arabicCurrency()` عند عدم تمرير عملة.

تحل الـ Facade الصنف `ArabicSupport\ArabicManager` من الحاوية (`app('php-arabic')`) وهو الذي يطبّق قيم الإعدادات. أما الصنف الثابت `ArabicSupport\Arabic` فلا يقرأ الإعدادات أبدًا.

## أعمدة المطابقة الصوتية

```php
protected function arabicPhoneticColumns(): array
{
    return ['name' => 'name_phonetic'];
}
```

يحفظ `HasArabicSearchKeys` المفتاح `Arabic::phoneticKey()` في العمود الهدف، فيجد الاستعلام `WHERE name_phonetic = ?` الاسم `محمد` عند البحث عن `محمود`.

## الحذف الناعم

يشمل `HasArabicSlug` الصفوف المحذوفة حذفًا ناعمًا عند فحص تفرّد الـ slug لأنها ما زالت تشغل الفهرس الفريد.
