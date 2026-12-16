# Upgrade Guide

## From 0.1.x to 0.2.0

### 1. ASCII slugs may change (only if you used `ext-intl`)

Earlier versions used ICU transliteration whenever `ext-intl` was installed and a built-in table otherwise, so the same text produced different slugs on different servers. Version 0.2.0 always uses the built-in table:

| Text | 0.1.x with intl | 0.2.0 |
| --- | --- | --- |
| `دليل المستخدم العربي` | `dlyl-almstkhdm-alrby` (ICU 74; differs by ICU version) | `dlyl-almstkhdm-alarby` |

If you stored ASCII slugs generated with ICU and must keep them, opt back in explicitly:

```php
use ArabicSupport\Enums\TransliterationEngine;

Arabic::toAscii($text, true, TransliterationEngine::Icu);
```

Unicode slugs (`SlugMode::Unicode`, the default) are unaffected.

### 2. `clean()`, `stripHtml()` and excerpts

HTML entities are decoded before tags are removed. Text such as `&lt;b&gt;x&lt;/b&gt;` now becomes `x` instead of `<b>x</b>`. The result is still plain text and must be escaped on output.

### 3. Whitespace normalization

`WhitespaceNormalizer` no longer decodes general HTML entities (only `&nbsp;` variants) and keeps ZWNJ/ZWJ. Use `ArabicPolicy::Security` to remove them.

### 4. Punctuation and list prefixes

`fixPunctuation()` no longer inserts spaces inside times, numbers, URLs and domains. `stripOrderedListPrefixes()` only strips real list markers (`1.`, `1)`, `(1)`, `1-`, `1:`).

### 5. Config

The `normalization` and `security` keys were never read and were removed. Republish the config if you want the new `profanity.collapse_repeats`, `profanity.ignore_separators` and `currency.*` keys (missing keys fall back to defaults, so republishing is optional).

### 6. Facade

`Arabic::containsBadWords($text)` through the Laravel Facade now reads `php-arabic-support.profanity.words` as documented.

### 7. Validation messages

Rule messages are now translation keys (`arabic-support::validation.*`) with English and Arabic files. Apps that relied on the old English strings get the same English text when the locale is `en`.
