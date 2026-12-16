# فلترة الكلمات المحظورة

لا تحتوي الحزمة على قائمة كلمات محظورة افتراضية، لأن هذه القوائم تختلف حسب المشروع واللهجة والسياق.

## مصدر array

```php
Arabic::containsBadWords($text, ['blocked_one', 'blocked_two']);
```

## مصدر TXT

```php
Arabic::containsBadWords($text, resource_path('profanity/blocked.txt'));
```

## مصدر JSON

```json
{
  "words": ["blocked_one"],
  "files": ["/absolute/path/to/more.txt"]
}
```

## Laravel rule

```php
'comment' => ['nullable', new NoBadWords()],
'comment' => ['nullable', new NoBadWords(['blocked_one'])],
'comment' => ['nullable', new NoBadWords(resource_path('profanity/blocked.txt'))],
```

## خيارات المطابقة

تُقارَن الكلمات والنص كمفاتيح بحث، فلا تمنع صيغ الألف أو التشكيل أو التطويل أو أنواع الأرقام المطابقة. وهناك خياران اختياريان لمواجهة التحايل الشائع. كلاهما يرفع الاسترجاع وقد يرفع الإيجابيات الكاذبة، لذلك هما معطّلان افتراضيًا.

```php
Arabic::containsBadWords('انت شرررير', ['شرير'], collapseRepeats: true);   // true
Arabic::containsBadWords('انت ش.ر.ي.ر', ['شرير'], ignoreSeparators: true); // true
Arabic::badWords('انت شرير', ['شرير', 'سيء']);                              // ['شرير']
```

في Laravel تقرأ `Arabic::containsBadWords($text)` والقاعدة `NoBadWords` هذه المفاتيح من `config/php-arabic-support.php`:

```php
'profanity' => [
    'words' => [resource_path('profanity/arabic.txt')],
    'collapse_repeats' => false,
    'ignore_separators' => false,
],
```
